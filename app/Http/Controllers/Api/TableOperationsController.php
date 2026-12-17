<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantObject;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TableOperationsController extends Controller
{
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['table' => $message]);
    }

    private function logOperation(string $operation, int $actor, int $source, ?int $destination, array $details): void
    {
        DB::table('table_operation_logs')->insert([
            'operation' => $operation,
            'actor_id' => $actor,
            'source_table_id' => $source,
            'destination_table_id' => $destination,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    private function lockTables(array $ids): void
    {
        $ids = array_values(array_unique($ids));
        $tables = RestaurantObject::query()->whereIn('id', $ids)
            ->where('type', 'table')->orderBy('id')->lockForUpdate()->get();
        if ($tables->count() !== count($ids)) $this->fail('Una de las mesas no existe.');
    }

    private function activeOrders(int $id)
    {
        return Order::query()->where('table_id', $id)
            ->whereIn('status', ['open', 'sent', 'received'])
            ->whereDoesntHave('checkoutAccounts', fn ($q) => $q->where('status', 'paid'))
            ->orderBy('id')->lockForUpdate()->get();
    }

    public function release(Request $request, int $tableId)
    {
        DB::transaction(function () use ($request, $tableId) {
            $this->lockTables([$tableId]);
            $orders = $this->activeOrders($tableId);
            if ($orders->isEmpty()) $this->fail('La mesa no tiene órdenes activas.');
            $this->logOperation('release', $request->user()->id, $tableId, null,
                ['previous_owners' => $orders->pluck('user_id', 'id')->all()]);
            Order::whereKey($orders->pluck('id'))->update(['user_id' => null]);
        });
        return response()->json(['message' => 'Mesa desbloqueada.']);
    }

    public function claim(Request $request, int $tableId)
    {
        DB::transaction(function () use ($request, $tableId) {
            $this->lockTables([$tableId]);
            $orders = $this->activeOrders($tableId);
            if ($orders->isEmpty()) $this->fail('La mesa no tiene órdenes activas.');
            if ($orders->contains(fn ($order) => $order->user_id !== null)) {
                $this->fail('La mesa ya está asignada. Actualiza el plano.');
            }
            Order::whereKey($orders->pluck('id'))->update(['user_id' => $request->user()->id]);
            $this->logOperation('claim', $request->user()->id, $tableId, null,
                ['order_ids' => $orders->pluck('id')->all()]);
        });
        return response()->json(['message' => 'Mesa asignada a tu usuario.']);
    }

    private function movableOrders(int $tableId)
    {
        $orders = $this->activeOrders($tableId);
        foreach ($orders as $order) {
            if ($order->checkoutAccounts()->exists() || $order->payments()->exists() || (float) $order->discount !== 0.0) {
                $this->fail('La mesa tiene una cuenta, pago o descuento de orden asociado. Resuélvelo antes de mover productos.');
            }
        }
        return $orders;
    }

    public function items(int $tableId)
    {
        $items = DB::transaction(function () use ($tableId) {
            $this->lockTables([$tableId]);
            $orders = $this->movableOrders($tableId);
            return OrderItem::whereIn('order_id', $orders->pluck('id'))
                ->orderBy('id')->get(['id', 'product_name', 'variant_name', 'quantity', 'total']);
        });
        return response()->json(['data' => $items]);
    }

    public function transfer(Request $request, int $tableId, OrderService $service)
    {
        $data = $request->validate([
            'destination_id' => ['required', 'integer'],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['required', 'integer', 'distinct'],
        ]);
        $destination = (int) $data['destination_id'];
        if ($destination === $tableId) $this->fail('Selecciona otra mesa.');
        $count = DB::transaction(function () use ($request, $tableId, $destination, $data, $service) {
            $this->lockTables([$tableId, $destination]);
            $sourceOrders = $this->movableOrders($tableId);
            $destinationOrders = $this->movableOrders($destination);
            $owners = $destinationOrders->pluck('user_id')->filter(fn ($id) => $id !== null)->unique();
            if ($destinationOrders->isNotEmpty() && ($owners->count() !== 1 ||
                $destinationOrders->contains(fn ($order) => $order->user_id === null))) {
                $this->fail('La mesa destino está desbloqueada o tiene una asignación inconsistente. Tómala primero.');
            }
            $owner = $owners->first() ?? $request->user()->id;
            $items = OrderItem::whereIn('order_id', $sourceOrders->pluck('id'))
                ->whereIn('id', $data['item_ids'])->lockForUpdate()->get();
            if ($items->count() !== count($data['item_ids'])) {
                $this->fail('Algunos productos ya no están disponibles en la mesa origen.');
            }
            foreach ($items->groupBy('order_id') as $sourceId => $group) {
                $source = $sourceOrders->firstWhere('id', $sourceId);
                $target = Order::create([
                    'table_id' => $destination, 'user_id' => $owner,
                    'status' => $source->status, 'subtotal' => 0, 'discount' => 0,
                    'tax' => 0, 'total' => 0, 'notes' => $source->notes,
                ]);
                OrderItem::whereKey($group->pluck('id'))->update(['order_id' => $target->id]);
                $service->recalculateOrder($target);
                if (!$source->items()->exists()) {
                    $source->update(['status' => 'cancelled', 'subtotal' => 0, 'tax' => 0, 'total' => 0]);
                } else {
                    $service->recalculateOrder($source);
                }
            }
            $this->logOperation('transfer', $request->user()->id, $tableId, $destination,
                ['item_ids' => $items->pluck('id')->all(), 'destination_owner_id' => $owner]);
            return $items->count();
        });
        return response()->json(['message' => 'Productos trasladados.', 'moved' => $count]);
    }
}
