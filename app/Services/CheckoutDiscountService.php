<?php

namespace App\Services;

use App\Models\CheckoutAccount;
use App\Models\CheckoutAccountDiscount;
use App\Models\CheckoutAccountDiscountItem;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutDiscountService
{
    public function apply(CheckoutAccount $account, array $data, ?int $userId): CheckoutAccount
    {
        return DB::transaction(function () use ($account, $data, $userId) {
            $account = CheckoutAccount::query()->lockForUpdate()->findOrFail($account->id);
            $this->ensureEditable($account);

            $discount = isset($data['discount_id'])
                ? Discount::query()->where('active', true)->findOrFail($data['discount_id'])
                : null;
            $name = $discount?->name ?? trim($data['custom_name'] ?? 'Descuento personalizado');
            $type = $discount?->type ?? $data['custom_type'];
            $value = (float) ($discount?->value ?? $data['custom_value']);

            $requested = collect($data['items'])->keyBy(fn ($row) => (int) $row['order_item_id']);
            $items = OrderItem::query()->whereIn('id', $requested->keys())
                ->whereHas('order.checkoutAccounts', fn ($q) => $q->whereKey($account->id))
                ->with('order')->lockForUpdate()->get()->keyBy('id');
            if ($items->count() !== $requested->count()) {
                throw ValidationException::withMessages(['items' => 'Uno o más productos ya no pertenecen a esta cuenta.']);
            }

            $bases = [];
            $allocationsByItem = [];
            foreach ($items as $id => $item) {
                $row = $requested->get($id);
                $allocations = CheckoutAccountDiscountItem::query()
                    ->where('order_item_id', $id)
                    ->whereHas('application', fn ($query) => $query->where('checkout_account_id', $account->id))
                    ->get(['eligible_base', 'tax_reduction']);
                $allocationsByItem[$id] = $allocations;
                $currentBase = max(
                    0,
                    (float) $item->subtotal
                        - (float) $item->discount
                        - (float) $allocations->sum('eligible_base')
                );
                $totalPortions = (float) $row['total_portions'];
                $eligiblePortions = (float) $row['eligible_portions'];
                if ($totalPortions <= 0 || $eligiblePortions <= 0 || $eligiblePortions > $totalPortions) {
                    throw ValidationException::withMessages(['items' => "La proporción elegible de {$item->product_name} no es válida."]);
                }
                $base = round($currentBase * $eligiblePortions / $totalPortions, 2);
                if ($base <= 0) {
                    throw ValidationException::withMessages(['items' => "No queda base disponible para aplicar el descuento a {$item->product_name}."]);
                }
                $bases[$id] = min($base, $currentBase);
            }

            $eligibleTotal = round(array_sum($bases), 2);
            $discountTotal = round($type === 'percentage' ? $eligibleTotal * $value / 100 : $value, 2);
            if ($discountTotal <= 0 || $discountTotal > $eligibleTotal) {
                throw ValidationException::withMessages(['custom_value' => 'El descuento debe ser mayor que cero y no puede superar la base elegible.']);
            }

            $application = CheckoutAccountDiscount::create([
                'checkout_account_id' => $account->id, 'discount_id' => $discount?->id,
                'user_id' => $userId, 'name' => $name, 'type' => $type,
                'value' => $value, 'eligible_base' => $eligibleTotal, 'amount' => $discountTotal,
            ]);

            $allocated = 0.0;
            $lastId = array_key_last($bases);
            $discountAmounts = [];
            foreach ($bases as $id => $base) {
                $portionDiscount = $type === 'percentage'
                    ? round($base * $value / 100, 2)
                    : ($id === $lastId ? round($discountTotal - $allocated, 2) : round($discountTotal * $base / $eligibleTotal, 2));
                $portionDiscount = min($base, $portionDiscount);
                $allocated += $portionDiscount;
                $discountAmounts[$id] = $portionDiscount;
            }
            $discountTotal = round(array_sum($discountAmounts), 2);

            foreach ($bases as $id => $base) {
                $item = $items->get($id);
                $portionDiscount = $discountAmounts[$id];
                $originalBase = max(0.01, (float) $item->subtotal - (float) $item->discount);
                $originalTax = (float) $item->tax_amount
                    + (float) $allocationsByItem[$id]->sum('tax_reduction');
                $taxReduction = min((float) $item->tax_amount, round($originalTax * $portionDiscount / $originalBase, 2));

                CheckoutAccountDiscountItem::create([
                    'checkout_account_discount_id' => $application->id,
                    'order_item_id' => $item->id,
                    'eligible_base' => $base,
                    'discount_amount' => $portionDiscount,
                    'tax_reduction' => $taxReduction,
                ]);
                $item->update([
                    'tax_amount' => round((float) $item->tax_amount - $taxReduction, 2),
                    'total' => round((float) $item->total - $portionDiscount - $taxReduction, 2),
                ]);
            }

            foreach ($items->groupBy('order_id') as $orderId => $orderItems) {
                $order = Order::query()->findOrFail($orderId);
                $orderDiscount = collect($discountAmounts)->only($orderItems->pluck('id')->map(fn ($id) => (int) $id)->all())->sum();
                $order->discount = round((float) $order->discount + (float) $orderDiscount, 2);
                $order->tax = round((float) $order->items()->sum('tax_amount'), 2);
                $order->total = round((float) $order->subtotal + (float) $order->tax - (float) $order->discount, 2);
                $order->save();
            }

            $this->refreshTotals($account);
            return $account->fresh(['client', 'payments', 'discounts.items', 'orders.items.modifiers']);
        });
    }

    public function remove(CheckoutAccount $account, CheckoutAccountDiscount $application): CheckoutAccount
    {
        return DB::transaction(function () use ($account, $application) {
            $account = CheckoutAccount::query()->lockForUpdate()->findOrFail($account->id);
            $this->ensureEditable($account);
            if ((int) $application->checkout_account_id !== (int) $account->id) {
                abort(404);
            }

            $removedDiscountByOrder = [];
            foreach ($application->items()->with('orderItem')->get() as $allocation) {
                $item = $allocation->orderItem;
                if (!$item) continue;
                $removedDiscountByOrder[$item->order_id] = ($removedDiscountByOrder[$item->order_id] ?? 0) + (float) $allocation->discount_amount;
                $item->update([
                    'tax_amount' => round((float) $item->tax_amount + (float) $allocation->tax_reduction, 2),
                    'total' => round((float) $item->total + (float) $allocation->discount_amount + (float) $allocation->tax_reduction, 2),
                ]);
            }
            foreach ($removedDiscountByOrder as $orderId => $amount) {
                $order = Order::query()->with('items')->findOrFail($orderId);
                $order->discount = max(0, round((float) $order->discount - $amount, 2));
                $order->tax = round((float) $order->items->sum('tax_amount'), 2);
                $order->total = round((float) $order->subtotal + (float) $order->tax - (float) $order->discount, 2);
                $order->save();
            }
            $application->delete();
            $this->refreshTotals($account);
            return $account->fresh(['client', 'payments', 'discounts.items', 'orders.items.modifiers']);
        });
    }

    public function replace(
        CheckoutAccount $account,
        CheckoutAccountDiscount $application,
        array $data,
        ?int $userId
    ): CheckoutAccount {
        return DB::transaction(function () use ($account, $application, $data, $userId) {
            $account = CheckoutAccount::query()->lockForUpdate()->findOrFail($account->id);
            $this->ensureEditable($account);
            if ((int) $application->checkout_account_id !== (int) $account->id) {
                abort(404);
            }

            $this->remove($account, $application);

            return $this->apply($account, $data, $userId);
        });
    }

    private function ensureEditable(CheckoutAccount $account): void
    {
        if ($account->status !== 'open' || $account->payments()->exists()) {
            throw ValidationException::withMessages(['discount' => 'Los descuentos solo se pueden cambiar antes de registrar pagos.']);
        }
    }

    private function refreshTotals(CheckoutAccount $account): void
    {
        $orders = Order::query()->whereHas('checkoutAccounts', fn ($q) => $q->whereKey($account->id))->with('items')->get();
        $tax = round($orders->sum(fn ($order) => (float) $order->items->sum('tax_amount')), 2);
        $discount = round($orders->sum(fn ($order) => (float) $order->discount), 2);
        $subtotal = round($orders->sum(fn ($order) => (float) $order->subtotal), 2);
        $account->update(['subtotal' => $subtotal, 'tax' => $tax, 'discount' => $discount, 'total' => round($subtotal - $discount + $tax, 2)]);
    }
}
