<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheckoutAccount;
use App\Models\Order;
use App\Models\RestaurantObject;
use App\Services\TableCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SplitPreAccountController extends Controller
{
    private function accounts(int $tableId, TableCheckoutService $service)
    {
        return CheckoutAccount::where('table_id', $tableId)->where('status', 'open')
            ->where('name', 'like', 'Cuenta separada #%')
            ->with('orders.items.modifiers')->orderBy('id')->get()
            ->map(function ($account) use ($tableId, $service) {
                $checkout = $service->formatCheckout($tableId, $account->orders);
                foreach (['subtotal', 'discount', 'tax', 'total'] as $field) {
                    $checkout[$field] = (float) $account->$field;
                }
                return ['id' => $account->id, 'name' => $account->name, 'checkout' => $checkout];
            })->values();
    }

    public function show(int $tableId, TableCheckoutService $service)
    {
        $blocked = CheckoutAccount::where('table_id', $tableId)->where('status', 'open')
            ->where('name', 'not like', 'Cuenta separada #%')->exists();
        return response()->json([
            'accounts' => $this->accounts($tableId, $service),
            'checkout' => $service->getCheckout($tableId),
            'blocked' => $blocked,
        ]);
    }

    public function store(Request $request, int $tableId, TableCheckoutService $service)
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'groups' => ['required', 'array', 'min:1', 'max:50'],
            'groups.*' => ['required', 'array', 'min:1'],
            'groups.*.*.order_item_id' => ['required', 'integer'],
            'groups.*.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);
        DB::transaction(function () use ($data, $tableId, $request, $service) {
            RestaurantObject::whereKey($tableId)->lockForUpdate()->firstOrFail();
            $previous = DB::table('table_bill_splits')->where('request_id', $data['request_id'])->first();
            if ($previous) {
                if ((int) $previous->table_id !== $tableId) {
                    throw ValidationException::withMessages(['groups' => 'Solicitud de otra mesa.']);
                }
                return;
            }
            if (CheckoutAccount::where('table_id', $tableId)->where('status', 'open')->exists()) {
                throw ValidationException::withMessages(['groups' => 'La mesa ya tiene una cuenta abierta. Gestiona esa cuenta antes de dividir.']);
            }
            $orders = Order::where('table_id', $tableId)->whereIn('status', ['open', 'sent', 'received'])
                ->whereDoesntHave('checkoutAccounts')->orderBy('id')->lockForUpdate()->get();
            $items = $orders->flatMap(fn ($order) => $order->items()->lockForUpdate()->get())->keyBy('id');
            $quantities = [];
            foreach ($data['groups'] as $group) {
                $seen = [];
                foreach ($group as $row) {
                    $id = (int) $row['order_item_id'];
                    if (isset($seen[$id]) || !$items->has($id)) {
                        throw ValidationException::withMessages(['groups' => 'Hay productos repetidos o que ya no están disponibles.']);
                    }
                    $seen[$id] = true;
                    $quantities[$id] = ($quantities[$id] ?? 0) + (int) round((float) $row['quantity'] * 100);
                }
            }
            foreach ($items as $id => $item) {
                if (($quantities[$id] ?? 0) !== (int) round((float) $item->quantity * 100)) {
                    throw ValidationException::withMessages(['groups' => 'Debes repartir todas las cantidades disponibles antes de guardar.']);
                }
            }
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['groups' => 'No hay productos disponibles.']);
            }

            // Keep original item IDs usable while the existing split service
            // moves full lines and leaves the remainder of partial lines.
            $ids = [];
            foreach ($data['groups'] as $index => $group) {
                $account = $service->createAccountFromSelectedItems($tableId, $group, $request->user()->id);
                $account->update(['name' => 'Cuenta separada #' . ($index + 1)]);
                $ids[] = $account->id;
            }
            DB::table('table_bill_splits')->insert([
                'request_id' => $data['request_id'], 'table_id' => $tableId,
                'account_ids' => json_encode($ids, JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        return response()->json(['accounts' => $this->accounts($tableId, $service)], 201);
    }
}
