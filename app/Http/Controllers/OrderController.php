<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use Illuminate\Http\Request;
use App\Services\OrderItemService;
use App\Models\Order;
use App\Models\OrderItemPrinterJob;
use App\Models\Printer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function destroy(int $orderId)
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($orderId);

            if (!in_array($order->status, ['open', 'sent', 'received'], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Solo se pueden eliminar órdenes activas.',
                ]);
            }

            if ($order->checkoutAccounts()->exists() || $order->payments()->exists()) {
                throw ValidationException::withMessages([
                    'order' => 'No se puede eliminar una orden asociada a una cuenta o con pagos registrados.',
                ]);
            }

            $order->delete();

            return response()->json([
                'message' => 'Orden eliminada correctamente.',
                'order_id' => $orderId,
            ]);
        });
    }

    public function store(Request $request, OrderService $orderService)
    {
        $data = $request->validate([
            'table_id' => ['required', 'integer', 'exists:restaurant_objects,id'],
        ]);

        $order = $orderService->createOrder(
            tableId: $data['table_id'],
            userId: $request->user()?->id
        );

        return response()->json([
            'message' => 'Orden creada correctamente.',
            'order' => $order,
        ], 201);
    }

    public function showForTable(
    int $tableId,
    OrderService $orderService
) {
    $order = $orderService->getOpenOrderForTable($tableId);

    if (!$order) {
        return response()->json([
            'order' => null,
        ]);
    }

    return response()->json([
        'order' => $order,
    ]);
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

public function historyForTable(
    int $tableId,
    OrderService $orderService
) {
    return response()->json(
        $orderService->getPaidOrderHistoryForTable($tableId)
    );
}

public function show(
    int $orderId
) {
    $order = Order::with([
        'table',
        'user',
        'items.modifiers',
        'items.product.printer',
        'items.product.printers',
        'items.kitchenPrintJobs',
    ])->findOrFail($orderId);

    return response()->json([
        'order' => $order,
    ]);
}
public function addItem(
    Request $request,
    int $orderId,
    OrderItemService $orderItemService
) {
    $data = $request->validate([
        'variant_id' => ['required', 'integer', 'exists:product_variants,id'],

        'quantity' => [
            'required',
            'numeric',
            'min:1',
        ],

        'modifiers' => [
            'nullable',
            'array',
        ],

        'modifiers.*' => [
            'integer',
            'exists:modifier_options,id',
        ],

        'notes' => [
            'nullable',
            'string',
        ],
    ]);

    $item = DB::transaction(function () use ($request, $orderId, $data, $orderItemService) {
        $tableId = Order::findOrFail($orderId)->table_id;
        \App\Models\RestaurantObject::whereKey($tableId)->lockForUpdate()->firstOrFail();
        $order = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();
        if ((int) $order->table_id !== (int) $tableId || $order->user_id === null ||
            (int) $order->user_id !== (int) $request->user()->id) {
            throw ValidationException::withMessages([
                'order' => 'La mesa no está asignada a tu usuario. Actualiza el plano.',
            ]);
        }
        return $orderItemService->addItem(
            order: $order,
            variantId: (int) $data['variant_id'],
            quantity: (float) $data['quantity'],
            modifierOptionIds: $data['modifiers'] ?? [],
            notes: $data['notes'] ?? null,
        );
    });

    return response()->json([
        'message' => 'Producto agregado correctamente.',
        'item' => $item,
    ], 201);
}
public function updateItem(
    Request $request,
    int $orderId,
    int $itemId,
    OrderItemService $orderItemService
) {
    $data = $request->validate([
        'variant_id' => [
            'required',
            'integer',
            'exists:product_variants,id',
        ],

        'quantity' => [
            'required',
            'numeric',
            'min:1',
        ],

        'modifiers' => [
            'nullable',
            'array',
        ],

        'modifiers.*' => [
            'integer',
            'exists:modifier_options,id',
        ],

        'notes' => [
            'nullable',
            'string',
        ],
    ]);

    $order = \App\Models\Order::findOrFail($orderId);

    $item = $orderItemService->updateItem(
        order: $order,
        itemId: $itemId,
        variantId: (int) $data['variant_id'],
        quantity: (float) $data['quantity'],
        modifierOptionIds: $data['modifiers'] ?? [],
        notes: $data['notes'] ?? null,
    );

    return response()->json([
        'message' => 'Producto actualizado correctamente.',
        'item' => $item,
    ]);
}
public function deleteItem(
    int $orderId,
    int $itemId,
    OrderItemService $orderItemService
) {
    $order = \App\Models\Order::findOrFail($orderId);

    $orderItemService->deleteItem(
        order: $order,
        itemId: $itemId,
    );

    return response()->json([
        'message' => 'Producto eliminado correctamente.',
    ]);
}

public function sendToKitchen(
    int $orderId
) {
    $order = DB::transaction(function () use ($orderId) {
        $order = Order::with([
            'table',
            'user',
            'items.modifiers',
            'items.product.printer',
            'items.product.printers',
        ])->lockForUpdate()->findOrFail($orderId);

        if (!in_array($order->status, ['open', 'sent', 'received'], true)) {
            throw ValidationException::withMessages([
                'order' => 'Esta orden ya no está activa para enviar a cocina.',
            ]);
        }

        if ($order->items->isEmpty()) {
            throw ValidationException::withMessages([
                'order' => 'No puedes enviar una orden sin productos a cocina.',
            ]);
        }

        $unassigned = $order->items->filter(
            fn ($item) => !$item->product || $item->product->printers->isEmpty(),
        );
        if ($unassigned->isNotEmpty()) {
            $names = $unassigned->pluck('product_name')->filter()->unique()->implode(', ');
            throw ValidationException::withMessages([
                'printers' => 'Asigna al menos una impresora de preparación en Laravel a: ' . $names . '.',
            ]);
        }

        $sentAt = now();
        foreach ($order->items as $item) {
            if (!$item->sent_to_kitchen_at) {
                $item->update([
                    'sent_to_kitchen_at' => $sentAt,
                    'received_at' => null,
                ]);
            }

            foreach ($item->product->printers as $printer) {
                $job = OrderItemPrinterJob::firstOrCreate(
                    [
                        'order_item_id' => $item->id,
                        'printer_id' => $printer->id,
                    ],
                    [
                        'printer_name' => $printer->name,
                        'ip_address' => $printer->ip_address,
                        'port' => $printer->port,
                        'paper_width_mm' => $printer->paper_width_mm,
                        'status' => 'pending',
                    ],
                );

                if (!$job->wasRecentlyCreated && $job->status !== 'printed') {
                    $job->update([
                        'printer_name' => $printer->name,
                        'ip_address' => $printer->ip_address,
                        'port' => $printer->port,
                        'paper_width_mm' => $printer->paper_width_mm,
                    ]);
                }
            }
        }

        if ($order->status === 'open') {
            $order->update(['status' => 'sent']);
        }

        return $order->fresh([
            'table',
            'user',
            'items.modifiers',
            'items.product.printer',
            'items.product.printers',
            'items.kitchenPrintJobs',
        ]);
    });

    $itemsById = $order->items->keyBy('id');
    $pendingJobs = OrderItemPrinterJob::query()
        ->whereIn('order_item_id', $itemsById->keys())
        ->where('status', '!=', 'printed')
        ->orderBy('printer_name')
        ->get();
    $printersById = Printer::query()
        ->whereIn('id', $pendingJobs->pluck('printer_id')->unique())
        ->get()
        ->keyBy('id');

    $printerGroups = $pendingJobs
        ->groupBy('printer_id')
        ->map(function ($jobs, $printerId) use ($printersById, $itemsById) {
            $first = $jobs->first();
            $printer = $printersById->get($printerId);

            if ($printer && $printer->active) {
                $first->update([
                    'printer_name' => $printer->name,
                    'ip_address' => $printer->ip_address,
                    'port' => $printer->port,
                    'paper_width_mm' => $printer->paper_width_mm,
                ]);
            }

            return [
                'printer' => [
                    'id' => (int) $printerId,
                    'name' => $first->printer_name,
                    'ip_address' => $first->ip_address,
                    'port' => (int) $first->port,
                    'paper_width_mm' => (int) $first->paper_width_mm,
                    'active' => (bool) $printer?->active,
                ],
                'jobs' => $jobs->map(fn ($job) => [
                    'id' => $job->id,
                    'order_item_id' => $job->order_item_id,
                    'item' => $itemsById->get($job->order_item_id)?->toArray(),
                ])->values(),
            ];
        })
        ->values();

    return response()->json([
        'message' => $printerGroups->isEmpty()
            ? 'Todos los productos ya se imprimieron en sus impresoras.'
            : 'Se prepararon las impresoras pendientes de la orden.',
        'printers' => $printerGroups,
        'order' => $order,
    ]);
}

public function recordKitchenPrintResults(Request $request, int $orderId)
{
    $data = $request->validate([
        'job_ids' => ['required', 'array', 'min:1'],
        'job_ids.*' => ['required', 'integer', 'distinct'],
        'printed' => ['required', 'boolean'],
        'error' => ['nullable', 'string', 'max:2000'],
    ]);

    $jobs = OrderItemPrinterJob::query()
        ->whereIn('id', $data['job_ids'])
        ->whereHas('orderItem', fn ($query) => $query->where('order_id', $orderId))
        ->get();

    if ($jobs->count() !== count($data['job_ids'])) {
        throw ValidationException::withMessages([
            'job_ids' => 'Uno o más destinos de impresión no pertenecen a esta orden.',
        ]);
    }

    $now = now();
    foreach ($jobs as $job) {
        if ($job->status === 'printed') {
            continue;
        }

        $job->update([
            'status' => $data['printed'] ? 'printed' : 'failed',
            'attempts' => $job->attempts + 1,
            'last_error' => $data['printed'] ? null : ($data['error'] ?? 'La impresora no confirmó la impresión.'),
            'last_attempt_at' => $now,
            'printed_at' => $data['printed'] ? $now : null,
        ]);
    }

    return response()->json([
        'message' => 'Se guardó el resultado de impresión.',
        'jobs' => $jobs->fresh(),
    ]);
}

public function markItemReceived(
    int $orderId,
    int $itemId
) {
    $order = Order::findOrFail($orderId);

    if ($order->status !== 'sent') {
        return response()->json([
            'message' => 'La orden no está en cocina.',
        ], 422);
    }

    $item = $order->items()
        ->whereKey($itemId)
        ->firstOrFail();

    if (!$item->sent_to_kitchen_at) {
        return response()->json([
            'message' => 'El platillo no ha sido enviado a cocina.',
        ], 422);
    }

    if ($item->received_at) {
        return response()->json([
            'message' => 'El platillo ya fue marcado como recibido.',
            'item' => $item,
        ]);
    }

    $item->update([
        'received_at' => now(),
    ]);

    return response()->json([
        'message' => 'Platillo marcado como recibido.',
        'item' => $item->fresh(),
    ]);
}

public function checkout(
    int $tableId,
    \App\Services\TableCheckoutService $checkoutService
) {
    $checkout = $checkoutService->getCheckout($tableId);

    if ($checkout['orders']->isEmpty()) {
        return response()->json([
            'message' => 'La mesa no tiene órdenes activas.',
        ], 422);
    }

    return response()->json([
        'checkout' => $checkout,
    ]);
}

public function createCheckoutAccount(
    \Illuminate\Http\Request $request,
    int $tableId,
    \App\Services\TableCheckoutService $checkoutService
) {
    $data = $request->validate([
        'client_id' => ['sometimes', 'nullable', 'integer', 'exists:clients,id'],
    ]);

    $account = $checkoutService->createAccount(
        tableId: $tableId,
        userId: $request->user()?->id,
        clientId: $data['client_id'] ?? null
    );

    return response()->json([
        'message' => 'Cuenta de cobro creada correctamente.',
        'account' => $account,
    ], 201);
}

public function getOpenCheckoutAccount(
    int $tableId,
    \App\Services\TableCheckoutService $checkoutService
) {
    return response()->json([
        'account' => $checkoutService->getOpenAccountForTable($tableId),
    ]);
}

public function clearEmptyCheckoutAccounts(
    int $tableId,
    \App\Services\TableCheckoutService $checkoutService
) {
    $clearedCount = $checkoutService->clearEmptyTableAccounts($tableId);

    return response()->json([
        'message' => 'Se liberaron las cuentas sin pagos registrados.',
        'cleared_count' => $clearedCount,
    ]);
}

public function createAccountFromSelectedItems(
    \Illuminate\Http\Request $request,
    int $tableId,
    \App\Services\TableCheckoutService $checkoutService
) {
    $data = $request->validate([
        'items' => ['required', 'array', 'min:1'],
        'client_id' => ['sometimes', 'nullable', 'integer', 'exists:clients,id'],
        'items.*.order_item_id' => [
            'required',
            'integer',
            'distinct',
            'exists:order_items,id',
        ],
        'items.*.quantity' => ['required', 'numeric', 'gt:0'],
    ]);

    $account = $checkoutService->createAccountFromSelectedItems(
        tableId: $tableId,
        selections: $data['items'],
        userId: $request->user()?->id,
        clientId: $data['client_id'] ?? null
    );

    return response()->json([
        'message' => 'Cuenta separada creada correctamente.',
        'account' => $account,
    ], 201);
}

public function updateCheckoutAccountClient(
    \Illuminate\Http\Request $request,
    int $accountId
) {
    $data = $request->validate([
        'client_id' => ['present', 'nullable', 'integer', 'exists:clients,id'],
    ]);

    $account = \App\Models\CheckoutAccount::query()->findOrFail($accountId);
    if ($account->status !== 'open') {
        return response()->json([
            'message' => 'No se puede cambiar el cliente de una cuenta cerrada.',
        ], 422);
    }

    if ($account->payments()->exists() && (int) $account->client_id !== (int) ($data['client_id'] ?? 0)) {
        return response()->json([
            'message' => 'No se puede cambiar el cliente después de registrar pagos.',
        ], 422);
    }

    $account->update(['client_id' => $data['client_id']]);

    return response()->json([
        'message' => 'Cliente de la cuenta actualizado.',
        'account' => $account->load('client'),
    ]);
}

public function showCheckoutAccount(
    \Illuminate\Http\Request $request,
    int $accountId,
    \App\Services\TableCheckoutService $checkoutService
) {
    $data = $request->validate([
        'table_id' => ['required', 'integer', 'exists:restaurant_objects,id'],
    ]);

    $account = $checkoutService->getAccount($accountId);

    if ($account->table_id !== (int) $data['table_id']) {
        return response()->json([
            'message' => 'La cuenta no pertenece a esta mesa.',
        ], 403);
    }

    return response()->json([
        'account' => $account->load([
            'orders.items.modifiers',
            'payments',
        ]),
    ]);
}
}
