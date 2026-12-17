<?php

namespace App\Services;

use App\Models\Order;
use App\Models\RestaurantObject;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function createOrder(int $tableId, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($tableId, $userId) {
            // Lock the table row so two users cannot create the first active
            // orders for the same table concurrently.
            RestaurantObject::query()
                ->whereKey($tableId)
                ->lockForUpdate()
                ->firstOrFail();

            $assignedOrder = Order::query()
                ->where('table_id', $tableId)
                ->whereIn('status', ['open', 'sent', 'received'])
                ->whereDoesntHave('checkoutAccounts', function ($query) {
                    $query->where('status', 'paid');
                })
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($assignedOrder && $assignedOrder->user_id === null) {
                throw ValidationException::withMessages([
                    'table' => 'Toma la mesa antes de crear una orden.',
                ]);
            }

            if (
                $assignedOrder?->user_id !== null &&
                (int) $assignedOrder->user_id !== (int) $userId
            ) {
                throw ValidationException::withMessages([
                    'table' => 'Esta mesa está asignada a otro mesero. Solicita que un usuario autorizado te la reasigne.',
                ]);
            }

            $order = Order::create([
                'table_id' => $tableId,
                'user_id' => $userId,
                'status' => 'open',
                'subtotal' => 0,
                'discount' => 0,
                'tax' => 0,
                'total' => 0,
            ]);

            return $order->load([
                'table',
                'user',
                'items.modifiers',
            ]);
        });
    }

 public function getOpenOrderForTable(int $tableId): ?Order
{
    return Order::where('table_id', $tableId)
        ->whereIn('status', [
            'open',
            'sent',
        ])
        ->with([
            'table',
            'user',
            'items.modifiers',
            'items.kitchenPrintJobs',
        ])
        ->latest('id')
        ->first();
}
 public function recalculateOrder(Order $order): Order
{
    return DB::transaction(function () use ($order) {

        $order->load('items');

        $subtotal = $order->items->sum(
            fn ($item) => (float) $item->subtotal
        );

        $tax = $order->items->sum(
            fn ($item) => (float) $item->tax_amount
        );

        $discount = (float) $order->discount;

        $total =
            $subtotal +
            $tax -
            $discount;

        $order->update([
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
        ]);

        return $order->fresh([
            'table',
            'user',
            'items.modifiers',
        ]);
    });
}

public function getActiveOrdersForTable(int $tableId)
{
    return Order::where('table_id', $tableId)
        ->whereIn('status', ['open', 'sent', 'received'])
        ->whereDoesntHave('checkoutAccounts', function ($query) {
            $query->where('status', 'paid');
        })
        ->with([
            'table',
            'user',
            'items.modifiers',
            'items.kitchenPrintJobs',
        ])
        ->latest('id')
        ->get();
}

public function getPaidOrderHistoryForTable(int $tableId)
{
    $timezone = config('app.business_timezone', 'America/Tegucigalpa');
    $now = now($timezone);
    $businessDayStart = $now->copy()->startOfDay()->addHours(3);

    if ($now->lt($businessDayStart)) {
        $businessDayStart->subDay();
    }

    $businessDayEnd = $businessDayStart->copy()->addDay();
    $fromUtc = $businessDayStart->copy()->setTimezone('UTC');
    $untilUtc = $businessDayEnd->copy()->setTimezone('UTC');

    $paidWithinBusinessDay = function ($query) use ($fromUtc, $untilUtc) {
        $query->where('status', 'paid')
            ->where('paid_at', '>=', $fromUtc)
            ->where('paid_at', '<', $untilUtc);
    };

    $orders = Order::where('table_id', $tableId)
        ->whereHas('checkoutAccounts', $paidWithinBusinessDay)
        ->with([
            'table',
            'user',
            'items.modifiers',
            'checkoutAccounts' => function ($query) use ($paidWithinBusinessDay) {
                $paidWithinBusinessDay($query);
                $query->select(
                    'checkout_accounts.id',
                    'checkout_accounts.status',
                    'checkout_accounts.paid_at'
                );
            },
        ])
        ->latest('id')
        ->get();

    return [
        'business_date' => $businessDayStart->toDateString(),
        'orders' => $orders,
    ];
}

public function showActiveForTable(
    int $tableId,
    OrderService $orderService
) {
    $orders = $orderService->getActiveOrdersForTable($tableId);

    return response()->json([
        'orders' => $orders,
    ]);
}
}
