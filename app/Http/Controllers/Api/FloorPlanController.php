<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantArea;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FloorPlanController extends Controller
{
    private function activeTableOrders(int $tableId)
    {
        return Order::query()
            ->where('table_id', $tableId)
            ->whereIn('status', ['open', 'sent', 'received'])
            ->whereDoesntHave('checkoutAccounts', function ($query) {
                $query->where('status', 'paid');
            });
    }

    public function assignableWaiters()
    {
        $users = User::query()
            ->where('active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'email'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => trim($user->first_name . ' ' . $user->last_name),
                'email' => $user->email,
            ]);

        return response()->json(['data' => $users]);
    }

    public function reassignWaiter(Request $request, int $tableId)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::query()
            ->where('active', true)
            ->find($data['user_id']);

        if (!$user) {
            throw ValidationException::withMessages([
                'user_id' => 'El usuario seleccionado está inactivo.',
            ]);
        }

        $updatedCount = DB::transaction(function () use ($tableId, $user) {
            \App\Models\RestaurantObject::query()->whereKey($tableId)->lockForUpdate()->firstOrFail();
            $orders = $this->activeTableOrders($tableId)
                ->lockForUpdate()
                ->get();

            if ($orders->isEmpty()) {
                throw ValidationException::withMessages([
                    'table_id' => 'La mesa no tiene órdenes activas para reasignar.',
                ]);
            }

            foreach ($orders as $order) {
                $order->update(['user_id' => $user->id]);
            }

            return $orders->count();
        });

        return response()->json([
            'message' => 'Mesa reasignada correctamente.',
            'user' => [
                'id' => $user->id,
                'name' => trim($user->first_name . ' ' . $user->last_name),
            ],
            'updated_orders' => $updatedCount,
        ]);
    }

    public function index()
    {
        $areas = RestaurantArea::where('active', true)
            ->orderBy('sort_order')
            ->with([
                'objects' => function ($query) {
                    $query->orderBy('id');
                }
            ])
            ->get();

        $occupiedTableIds = Order::query()
            ->whereIn('status', ['open', 'sent', 'received'])
            ->whereDoesntHave('checkoutAccounts', function ($query) {
                $query->where('status', 'paid');
            })
            ->distinct()
            ->pluck('table_id')
            ->map(fn ($tableId) => (int) $tableId)
            ->values();

        $kitchenPendingSince = [];
        $pendingKitchenItems = OrderItem::query()
            ->whereNotNull('sent_to_kitchen_at')
            ->whereNull('received_at')
            ->whereHas('order', function ($query) {
                $query->whereIn('status', ['sent', 'received']);
            })
            ->with('order:id,table_id')
            ->get(['order_id', 'sent_to_kitchen_at']);

        foreach ($pendingKitchenItems as $item) {
            $tableId = $item->order?->table_id;
            $sentAt = $item->sent_to_kitchen_at;

            if ($tableId === null || $sentAt === null) {
                continue;
            }

            $tableId = (string) $tableId;
            if (
                !isset($kitchenPendingSince[$tableId]) ||
                $sentAt->lessThan($kitchenPendingSince[$tableId])
            ) {
                $kitchenPendingSince[$tableId] = $sentAt->toIso8601String();
            }
        }

        $tableWaiters = [];
        $activeOrders = Order::query()
            ->whereIn('status', ['open', 'sent', 'received'])
            ->whereDoesntHave('checkoutAccounts', function ($query) {
                $query->where('status', 'paid');
            })
            ->with('user:id,first_name,last_name')
            ->orderByDesc('id')
            ->get(['id', 'table_id', 'user_id']);

        foreach ($activeOrders as $order) {
            $tableId = (string) $order->table_id;
            if (isset($tableWaiters[$tableId]) || !$order->user) {
                continue;
            }

            $waiterName = trim(
                ($order->user->first_name ?? '') . ' ' .
                ($order->user->last_name ?? '')
            );

            if ($waiterName !== '') {
                $tableWaiters[$tableId] = $waiterName;
            }
        }

        $tableWaiterIds = [];
        foreach ($activeOrders as $order) {
            $tableId = (string) $order->table_id;
            if (!isset($tableWaiterIds[$tableId]) && $order->user_id !== null) {
                $tableWaiterIds[$tableId] = (int) $order->user_id;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'areas' => $areas,
                'occupied_table_ids' => $occupiedTableIds,
                'kitchen_pending_since' => $kitchenPendingSince,
                'table_waiters' => $tableWaiters,
                'table_waiter_ids' => $tableWaiterIds,
            ]
        ]);
    }
}
