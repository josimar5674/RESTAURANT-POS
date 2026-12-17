<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use Illuminate\Support\Collection;
use App\Models\CheckoutAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TableCheckoutService
{
   public function getCheckout(int $tableId): array
{
    $orders = Order::query()
        ->where('table_id', $tableId)
        ->whereIn('status', ['open', 'sent', 'received'])
        ->whereDoesntHave('checkoutAccounts')
        ->with(['items.modifiers'])
        ->orderBy('id')
        ->get();

    return $this->formatCheckout($tableId, $orders);
}

public function getPreAccountCheckout(int $tableId): array
{
    $orders = Order::query()
        ->where('table_id', $tableId)
        ->whereIn('status', ['open', 'sent', 'received'])
        ->whereDoesntHave('checkoutAccounts', function ($query) {
            $query->where('checkout_accounts.status', '!=', 'open');
        })
        ->with(['items.modifiers'])
        ->orderBy('id')
        ->get();

    return $this->formatCheckout($tableId, $orders);
}

public function formatCheckout(int $tableId, Collection $orders): array
{
    $itemIds = $orders->flatMap(fn (Order $order) => $order->items->pluck('id'));
    $allocatedDiscounts = \App\Models\CheckoutAccountDiscountItem::query()
        ->whereIn('order_item_id', $itemIds)
        ->get(['order_item_id', 'discount_amount'])
        ->groupBy('order_item_id')
        ->map(fn ($rows) => $rows->sum('discount_amount'));

    $items = $orders->flatMap(function (Order $order) use ($allocatedDiscounts) {
        return $order->items->map(function ($item) use ($order, $allocatedDiscounts) {
            return [
                'id' => $item->id,
                'order_id' => $order->id,
                'product_name' => $item->product_name,
                'variant_name' => $item->variant_name,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'tax_rate' => (float) $item->tax_rate,
                'dish_amount' => round((float) $item->unit_price * (float) $item->quantity * (1 + (float) $item->tax_rate / 100), 2),
                'subtotal' => (float) $item->subtotal,
                'discount' => (float) $item->discount,
                'line_discount' => round((float) $item->discount + (float) ($allocatedDiscounts[$item->id] ?? 0), 2),
                'tax_amount' => (float) $item->tax_amount,
                'total' => (float) $item->total,
                'modifiers' => $item->modifiers,
            ];
        });
    })->values();

    return [
        'table_id' => $tableId,
        'orders' => $orders,
        'items' => $items,
        'subtotal' => round(
            $orders->sum(fn ($order) => (float) $order->subtotal),
            2
        ),
        'discount' => round(
            $orders->sum(fn ($order) => (float) $order->discount),
            2
        ),
        'tax' => round(
            $orders->sum(fn ($order) => (float) $order->tax),
            2
        ),
        'total' => round(
            $orders->sum(fn ($order) => (float) $order->total),
            2
        ),
    ];
}

public function createAccount(int $tableId, ?int $userId = null, ?int $clientId = null): CheckoutAccount
{
    return DB::transaction(function () use ($tableId, $userId, $clientId) {

        // Bloquear las órdenes disponibles para evitar procesarlas simultáneamente.
        $orders = Order::query()
            ->where('table_id', $tableId)
            ->whereIn('status', ['open', 'sent', 'received'])
            ->whereDoesntHave('checkoutAccounts')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($orders->isEmpty()) {
            throw ValidationException::withMessages([
                'table' => 'La mesa no tiene órdenes pendientes de cobro.',
            ]);
        }

        // Crear una cuenta consolidada.
        $account = CheckoutAccount::create([
            'table_id' => $tableId,
            'user_id' => $userId,
            'client_id' => $clientId,
            'name' => 'Cuenta de mesa',
            'status' => 'open',
            'subtotal' => round(
                $orders->sum(fn ($order) => (float) $order->subtotal),
                2
            ),
            'discount' => round(
                $orders->sum(fn ($order) => (float) $order->discount),
                2
            ),
            'tax' => round(
                $orders->sum(fn ($order) => (float) $order->tax),
                2
            ),
            'total' => round(
                $orders->sum(fn ($order) => (float) $order->total),
                2
            ),
        ]);

        // Asociar todas las órdenes a la cuenta.
        $account->orders()->attach($orders->modelKeys());

        return $account->load('orders');
    });
}

public function getOpenAccountForTable(int $tableId): ?CheckoutAccount
{
    return CheckoutAccount::query()
        ->where('table_id', $tableId)
        ->where('status', 'open')
        ->with([
            'orders.items.modifiers',
            'payments',
            'client',
            'discounts.items',
            'invoice',
        ])
        ->latest('id')
        ->first();
}

public function clearEmptyTableAccounts(int $tableId): int
{
    return DB::transaction(function () use ($tableId) {
        $accounts = CheckoutAccount::query()
            ->where('table_id', $tableId)
            ->where('status', 'open')
            ->where('name', 'Cuenta de mesa')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($accounts->contains(fn (CheckoutAccount $account) => $account->payments()->exists())) {
            throw ValidationException::withMessages([
                'account' => 'Esta cuenta ya tiene pagos registrados. Continúa el cobro pendiente antes de cambiar la modalidad.',
            ]);
        }

        $discountedAccounts = $accounts->filter(
            fn (CheckoutAccount $account) =>
                $account->discounts()->exists() || $account->invoice()->exists()
        );
        if ($discountedAccounts->count() > 1) {
            throw ValidationException::withMessages([
                'account' => 'Hay más de una cuenta con historial pendiente. Revisa la mesa antes de continuar.',
            ]);
        }

        $preservedAccount = $discountedAccounts->first();
        if ($preservedAccount) {
            $newOrders = Order::query()
                ->where('table_id', $tableId)
                ->whereIn('status', ['open', 'sent', 'received'])
                ->whereDoesntHave('checkoutAccounts')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($newOrders->isNotEmpty()) {
                $preservedAccount->orders()->attach($newOrders->modelKeys());
            }

            $linkedOrders = Order::query()
                ->whereHas('checkoutAccounts', fn ($query) => $query->whereKey($preservedAccount->id))
                ->with('items')
                ->get();
            $subtotal = round($linkedOrders->sum(fn ($order) => (float) $order->subtotal), 2);
            $discount = round($linkedOrders->sum(fn ($order) => (float) $order->discount), 2);
            $tax = round($linkedOrders->sum(fn ($order) => (float) $order->tax), 2);
            $preservedAccount->update([
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => round($subtotal - $discount + $tax, 2),
            ]);
        }

        foreach ($accounts as $account) {
            if ($preservedAccount && (int) $account->id === (int) $preservedAccount->id) {
                continue;
            }
            $account->orders()->detach();
            $account->delete();
        }

        return $accounts->count() - ($preservedAccount ? 1 : 0);
    });
}

public function createAccountFromSelectedItems(
    int $tableId,
    array $selections,
    ?int $userId = null,
    ?int $clientId = null
): CheckoutAccount {
    return DB::transaction(function () use ($tableId, $selections, $userId, $clientId) {
        $requestedQuantities = collect($selections)->mapWithKeys(
            fn ($selection) => [
                (int) $selection['order_item_id'] => round(
                    (float) $selection['quantity'],
                    2
                ),
            ]
        );

        $selectedRows = OrderItem::query()
            ->whereIn('id', $requestedQuantities->keys())
            ->get(['id', 'order_id']);

        if ($selectedRows->count() !== $requestedQuantities->count()) {
            throw ValidationException::withMessages([
                'items' => 'Uno o más productos ya no están disponibles.',
            ]);
        }

        $orderIds = $selectedRows->pluck('order_id')->unique()->sort()->values();
        $orders = Order::query()
            ->whereIn('id', $orderIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($orders as $order) {
            if ((int) $order->table_id !== $tableId) {
                throw ValidationException::withMessages([
                    'items' => 'Todos los productos deben pertenecer a esta mesa.',
                ]);
            }

            if (!in_array($order->status, ['open', 'sent', 'received'], true)) {
                throw ValidationException::withMessages([
                    'items' => 'Una de las órdenes ya no está disponible para dividir.',
                ]);
            }

            if ($order->checkoutAccounts()->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'Una de las órdenes ya pertenece a otra cuenta.',
                ]);
            }
        }

        $allItems = OrderItem::query()
            ->whereIn('order_id', $orderIds)
            ->with('modifiers')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->groupBy('order_id');

        $accountOrderIds = [];
        $orderService = app(OrderService::class);

        foreach ($orders as $orderId => $sourceOrder) {
            $sourceItems = $allItems->get($orderId, collect());
            $selectedItems = $sourceItems->filter(
                fn (OrderItem $item) => $requestedQuantities->has($item->id)
            );

            if ($selectedItems->isEmpty()) {
                continue;
            }

            foreach ($selectedItems as $item) {
                $selectedQuantity = $requestedQuantities->get($item->id);
                if (
                    $selectedQuantity <= 0 ||
                    $selectedQuantity > (float) $item->quantity + 0.001
                ) {
                    throw ValidationException::withMessages([
                        'items' => "La cantidad seleccionada para {$item->product_name} ya no está disponible.",
                    ]);
                }
            }

            $wholeOrderSelected = $sourceItems->every(function (OrderItem $item) use ($requestedQuantities) {
                return $requestedQuantities->has($item->id)
                    && $requestedQuantities->get($item->id) >= (float) $item->quantity - 0.001;
            });

            if ($wholeOrderSelected) {
                $accountOrderIds[] = $sourceOrder->id;
                continue;
            }

            $originalSubtotal = (float) $sourceOrder->subtotal;
            $selectedSubtotal = $selectedItems->sum(function (OrderItem $item) use ($requestedQuantities) {
                return $this->proportionalAmount(
                    (float) $item->subtotal,
                    (float) $requestedQuantities->get($item->id),
                    (float) $item->quantity
                );
            });

            $selectedOrderDiscount = $originalSubtotal > 0
                ? round(
                    (float) $sourceOrder->discount * $selectedSubtotal / $originalSubtotal,
                    2
                )
                : 0;

            $splitOrder = Order::create([
                'table_id' => $sourceOrder->table_id,
                'user_id' => $sourceOrder->user_id,
                'status' => $sourceOrder->status,
                'subtotal' => 0,
                'discount' => $selectedOrderDiscount,
                'tax' => 0,
                'total' => 0,
                'notes' => $sourceOrder->notes,
            ]);

            foreach ($selectedItems as $item) {
                $originalQuantity = (float) $item->quantity;
                $selectedQuantity = (float) $requestedQuantities->get($item->id);
                $remainingQuantity = round($originalQuantity - $selectedQuantity, 2);
                if ($remainingQuantity <= 0.001) {
                    $item->update(['order_id' => $splitOrder->id]);
                    continue;
                }

                $selectedSubtotal = $this->proportionalAmount(
                    (float) $item->subtotal,
                    $selectedQuantity,
                    $originalQuantity
                );
                $selectedDiscount = $this->proportionalAmount(
                    (float) $item->discount,
                    $selectedQuantity,
                    $originalQuantity
                );
                $selectedTax = $this->proportionalAmount(
                    (float) $item->tax_amount,
                    $selectedQuantity,
                    $originalQuantity
                );

                $splitItem = OrderItem::create([
                    'order_id' => $splitOrder->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'product_name' => $item->product_name,
                    'variant_name' => $item->variant_name,
                    'quantity' => $selectedQuantity,
                    'unit_price' => $item->unit_price,
                    'tax_rate' => $item->tax_rate,
                    'tax_amount' => $selectedTax,
                    'discount' => $selectedDiscount,
                    'subtotal' => $selectedSubtotal,
                    'total' => round($selectedSubtotal + $selectedTax - $selectedDiscount, 2),
                    'notes' => $item->notes,
                    'sent_to_kitchen_at' => $item->sent_to_kitchen_at,
                    'received_at' => $item->received_at,
                ]);

                foreach ($item->modifiers as $modifier) {
                    OrderItemModifier::create([
                        'order_item_id' => $splitItem->id,
                        'modifier_option_id' => $modifier->modifier_option_id,
                        'modifier_name' => $modifier->modifier_name,
                        'price_adjustment' => $modifier->price_adjustment,
                        'tax_rate' => $modifier->tax_rate,
                        'tax_amount' => $modifier->tax_amount,
                        'quantity' => $modifier->quantity,
                        'total' => $modifier->total,
                    ]);
                }

                if ($remainingQuantity <= 0.001) {
                    $item->delete();
                    continue;
                }

                $item->update([
                    'quantity' => $remainingQuantity,
                    'subtotal' => round((float) $item->subtotal - $selectedSubtotal, 2),
                    'discount' => round((float) $item->discount - $selectedDiscount, 2),
                    'tax_amount' => round((float) $item->tax_amount - $selectedTax, 2),
                    'total' => round(
                        (float) $item->total - $selectedSubtotal - $selectedTax + $selectedDiscount,
                        2
                    ),
                ]);
            }

            $sourceOrder->update([
                'discount' => round(
                    (float) $sourceOrder->discount - $selectedOrderDiscount,
                    2
                ),
            ]);

            $orderService->recalculateOrder($sourceOrder);
            $orderService->recalculateOrder($splitOrder);
            $accountOrderIds[] = $splitOrder->id;
        }

        if (empty($accountOrderIds)) {
            throw ValidationException::withMessages([
                'items' => 'Selecciona al menos un producto disponible.',
            ]);
        }

        $accountOrders = Order::query()->whereIn('id', $accountOrderIds)->get();
        $account = CheckoutAccount::create([
            'table_id' => $tableId,
            'user_id' => $userId,
            'client_id' => $clientId,
            'name' => 'Cuenta por productos',
            'status' => 'open',
            'subtotal' => round($accountOrders->sum(fn (Order $order) => (float) $order->subtotal), 2),
            'discount' => round($accountOrders->sum(fn (Order $order) => (float) $order->discount), 2),
            'tax' => round($accountOrders->sum(fn (Order $order) => (float) $order->tax), 2),
            'total' => round($accountOrders->sum(fn (Order $order) => (float) $order->total), 2),
        ]);

        $account->orders()->attach(collect($accountOrderIds)->unique()->values());

        return $account->load([
            'orders.items.modifiers',
            'payments',
        ]);
    });
}

private function proportionalAmount(float $amount, float $selectedQuantity, float $originalQuantity): float
{
    if ($selectedQuantity >= $originalQuantity - 0.001) {
        return round($amount, 2);
    }

    return round($amount * $selectedQuantity / $originalQuantity, 2);
}

public function getAccount(int $accountId): CheckoutAccount
{
    return CheckoutAccount::query()
        ->with([
            'orders.items.modifiers',
            'payments',
            'client',
            'discounts.items',
        ])
        ->findOrFail($accountId);
}
}
