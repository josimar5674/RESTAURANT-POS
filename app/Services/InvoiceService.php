<?php

namespace App\Services;

use App\Models\CheckoutAccount;
use App\Models\FiscalConfiguration;
use App\Models\Invoice;
use App\Models\InvoiceRevision;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function issue(CheckoutAccount $account, ?User $issuer = null): Invoice
    {
        $existing = Invoice::query()->where('checkout_account_id', $account->id)->first();
        $configuration = FiscalConfiguration::query()->lockForUpdate()->first();
        if (!$existing && (!$configuration || !$configuration->cai || !$configuration->siguiente_numero)) {
            throw ValidationException::withMessages([
                'invoice' => 'Completa la configuración fiscal y el siguiente número de factura antes de cobrar.',
            ]);
        }

        if (!$existing && $configuration->fecha_limite && $configuration->fecha_limite->lt(today())) {
            throw ValidationException::withMessages([
                'invoice' => 'El rango autorizado de facturación ya venció.',
            ]);
        }

        $number = $existing?->invoice_number ?? trim($configuration->siguiente_numero);
        if (!$existing && !$this->isWithinRange($number, $configuration->factura_inicio, $configuration->factura_fin)) {
            throw ValidationException::withMessages([
                'invoice' => 'El siguiente número de factura está fuera del rango autorizado.',
            ]);
        }

        $nextNumber = $existing ? null : $this->incrementNumber($number);
        if (!$existing) {
            $configuration->siguiente_numero = $nextNumber;
        }

        $account->loadMissing([
            'client', 'user', 'table', 'orders.items.modifiers', 'payments',
        ]);
        $client = $account->client;
        $isExempt = (bool) ($client?->tax_exempt ?? false);
        $tax = $isExempt ? 0.0 : (float) $account->tax;
        $totalImports = round((float) $account->subtotal - (float) $account->discount, 2);
        $taxByRate = [];
        $importsByRate = [];
        $items = [];
        $appliedDiscounts = $account->discounts()
            ->with('items')
            ->get()
            ->flatMap(fn ($application) => $application->items)
            ->groupBy('order_item_id')
            ->map(fn ($allocations) => (float) $allocations->sum('discount_amount'));

        foreach ($account->orders as $order) {
            foreach ($order->items as $item) {
                $rate = (float) $item->tax_rate;
                $key = number_format($rate, 2, '.', '');
                $allocatedDiscount = (float) ($appliedDiscounts[$item->id] ?? 0);
                $lineDiscount = (float) $item->discount + $allocatedDiscount;
                $lineBase = max(0, (float) $item->subtotal - $lineDiscount);
                $importsByRate[$key] = ($importsByRate[$key] ?? 0) + $lineBase;
                $taxByRate[$key] = ($taxByRate[$key] ?? 0) + (float) $item->tax_amount;
                $items[] = [
                    'product_name' => $item->product_name,
                    'variant_name' => $item->variant_name,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'dish_amount' => round((float) $item->unit_price * (float) $item->quantity * (1 + ($isExempt ? 0 : $rate) / 100), 2),
                    'subtotal' => (float) $item->subtotal,
                    'discount' => $lineDiscount,
                    'tax_rate' => $rate,
                    'tax_amount' => $isExempt ? 0 : (float) $item->tax_amount,
                    'total' => round((float) $item->subtotal - $lineDiscount + (float) $item->tax_amount - ($isExempt ? (float) $item->tax_amount : 0), 2),
                    'modifiers' => $item->modifiers->map(fn ($modifier) => [
                        'name' => (float) $modifier->quantity > 1
                            ? ((int) $modifier->quantity) . ' x ' . $modifier->modifier_name
                            : $modifier->modifier_name,
                        'quantity' => (float) $modifier->quantity,
                        'price_adjustment' => (float) $modifier->price_adjustment,
                        'amount' => round(
                            ((float) $modifier->price_adjustment + ($isExempt ? 0 : (float) $modifier->tax_amount))
                            * (float) $modifier->quantity * (float) $item->quantity, 2
                        ),
                    ])->values()->all(),
                ];
            }
        }

        if ($isExempt) {
            $importsByRate = ['0.00' => $totalImports];
            $taxByRate = ['0.00' => 0];
        } else {
            $rawImports = array_sum($importsByRate);
            if ($rawImports > 0 && abs($rawImports - $totalImports) > 0.005) {
                $scale = $totalImports / $rawImports;
                foreach ($importsByRate as $key => $amount) {
                    $importsByRate[$key] = round($amount * $scale, 2);
                }
            }
            $rawTax = array_sum($taxByRate);
            if ($rawTax > 0 && abs($rawTax - $tax) > 0.005) {
                foreach ($taxByRate as $key => $amount) {
                    $taxByRate[$key] = round($amount * $tax / $rawTax, 2);
                }
            }
        }

        $exemptAmount = (float) ($importsByRate['0.00'] ?? 0);
        $baseTotal = round($totalImports + $tax, 2);
        $tip = round((float) $account->tip_amount, 2);
        $grandTotal = round($baseTotal + $tip, 2);
        $paymentMethodNames = PaymentMethod::query()
            ->whereIn('code', $account->payments->pluck('method')->unique())
            ->pluck('name', 'code');
        $payments = $account->payments->map(fn ($payment) => [
            'method' => $paymentMethodNames[$payment->method] ?? $payment->method,
            'amount' => (float) $payment->amount,
            'foreign_amount' => $payment->foreign_amount !== null ? (float) $payment->foreign_amount : null,
            'currency_code' => $payment->currency_code,
            'exchange_rate' => $payment->exchange_rate !== null ? (float) $payment->exchange_rate : null,
            'reference' => $payment->reference,
            'paid_at' => $payment->paid_at?->toIso8601String(),
        ])->values()->all();
        $issuedAt = $existing?->issued_at ?? $account->paid_at ?? now();

        $payload = [
            'invoice_number' => $number,
            'identifier' => null,
            'is_copy' => false,
            'issued_at' => $issuedAt->toIso8601String(),
            'cashier' => trim(($issuer?->first_name ?? $account->user?->first_name ?? '') . ' ' . ($issuer?->last_name ?? $account->user?->last_name ?? '')) ?: 'Usuario',
            'table_name' => $account->table?->name ?? 'Mesa',
            'business' => $existing
                ? (($existing->payload['business'] ?? null) ?: [])
                : [
                'nombre_negocio' => $configuration->nombre_negocio,
                'razon_social' => $configuration->razon_social,
                'rtn' => $configuration->rtn,
                'direccion' => $configuration->direccion,
                'telefono' => $configuration->telefono,
                'correo' => $configuration->correo,
                'logo_url' => $configuration->logo ? '/storage/' . ltrim($configuration->logo, '/') : null,
                'cai' => $configuration->cai,
                'rango_autorizado' => $configuration->rango_autorizado ?: ($configuration->factura_inicio . ' a ' . $configuration->factura_fin),
                'factura_inicio' => $configuration->factura_inicio,
                'factura_fin' => $configuration->factura_fin,
                'fecha_limite' => $configuration->fecha_limite?->toDateString(),
                ],
            'client' => [
                'name' => $client?->name ?? 'Consumidor final',
                'identity' => $client?->identity,
                'document_type' => $client?->document_type,
                'rtn' => $client?->rtn,
                'email' => $client?->email,
                'exempt_cc_number' => $client?->exempt_cc_number,
                'exonerated_cr_number' => $client?->exonerated_cr_number,
                'sag_registration_number' => $client?->sag_registration_number,
                'tax_exempt' => $isExempt,
            ],
            'items' => $items,
            'subtotal' => (float) $account->subtotal,
            'discount' => (float) $account->discount,
            'total_imports' => $totalImports,
            'exempt_amount' => round($exemptAmount, 2),
            'exonerated_amount' => 0,
            'imports_by_rate' => collect($importsByRate)->map(fn ($value) => round((float) $value, 2))->all(),
            'taxes_by_rate' => $isExempt ? [] : collect($taxByRate)->map(fn ($value) => round((float) $value, 2))->all(),
            'tax' => $tax,
            'tip_type' => $account->tip_type,
            'tip_percent' => (float) $account->tip_percent,
            'tip_amount' => $tip,
            // El total fiscal excluye la gratificación voluntaria; el total
            // efectivamente cobrado se conserva por separado.
            'total' => $baseTotal,
            'payable_total' => $grandTotal,
            'payments' => $payments,
        ];

        if ($existing) {
            $lastEvent = $existing->revisions()->latest('id')->first();
            if (!$lastEvent || $lastEvent->event_type !== 'reopened') {
                throw ValidationException::withMessages([
                    'invoice' => 'La factura existente solo puede actualizarse después de reabrir su cuenta.',
                ]);
            }

            $previousPayload = $existing->payload ?? [];
            $payload['identifier'] = $existing->id;
            $payload['invoice_number'] = $existing->invoice_number;
            $payload['issued_at'] = $existing->issued_at?->toIso8601String();
            $payload['cashier'] = $previousPayload['cashier'] ?? $payload['cashier'];
            $payload['table_name'] = $previousPayload['table_name'] ?? $payload['table_name'];
            $payload['business'] = $previousPayload['business'] ?? $payload['business'];
            InvoiceRevision::create([
                'invoice_id' => $existing->id,
                'user_id' => $issuer?->id,
                'event_type' => 'modified',
                'reason' => $lastEvent->reason,
                'previous_payload' => $previousPayload,
                'new_payload' => $payload,
                'changes' => $this->diff($previousPayload, $payload),
            ]);
            $existing->update([
                'payload' => $payload,
                'modified_at' => now(),
                'modified_by' => $issuer?->id,
            ]);
            return $existing->fresh();
        }

        $invoice = Invoice::create([
            'checkout_account_id' => $account->id,
            'invoice_number' => $number,
            'payload' => $payload,
            'issued_at' => $issuedAt,
        ]);
        $payload['identifier'] = $invoice->id;
        $invoice->update(['payload' => $payload]);
        $configuration->siguiente_numero = $nextNumber;
        $configuration->save();

        return $invoice;
    }

    private function diff(array $before, array $after, string $prefix = ''): array
    {
        $changes = [];
        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $key) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            $oldValue = $before[$key] ?? null;
            $newValue = $after[$key] ?? null;
            if (is_array($oldValue) && is_array($newValue)) {
                $changes += $this->diff($oldValue, $newValue, $path);
            } elseif ($oldValue !== $newValue) {
                $changes[$path] = ['antes' => $oldValue, 'despues' => $newValue];
            }
        }
        return $changes;
    }

    private function isWithinRange(string $number, ?string $start, ?string $end): bool
    {
        return $start && $end
            && $this->compareNumbers($number, $start) >= 0
            && $this->compareNumbers($number, $end) <= 0;
    }

    private function compareNumbers(string $left, string $right): int
    {
        $leftDigits = ltrim(preg_replace('/\D+/', '', $left) ?: '0', '0') ?: '0';
        $rightDigits = ltrim(preg_replace('/\D+/', '', $right) ?: '0', '0') ?: '0';
        if (strlen($leftDigits) !== strlen($rightDigits)) {
            return strlen($leftDigits) <=> strlen($rightDigits);
        }
        return strcmp($leftDigits, $rightDigits) <=> 0;
    }

    private function incrementNumber(string $number): string
    {
        if (!preg_match('/^(.*?)(\d+)$/', $number, $matches)) {
            throw ValidationException::withMessages([
                'invoice' => 'El siguiente número de factura no tiene un formato válido.',
            ]);
        }
        $next = (string) (((int) $matches[2]) + 1);
        return $matches[1] . str_pad($next, strlen($matches[2]), '0', STR_PAD_LEFT);
    }
}
