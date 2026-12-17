<?php

namespace App\Http\Controllers;

use App\Models\CheckoutAccount;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\FiscalConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\InvoiceService;
use App\Services\CashRegisterService;

class PaymentController extends Controller
{
    private function completeAccount(CheckoutAccount $account, Request $request): array
    {
        $paidAt = now();
        $account->update(['status' => 'paid', 'paid_at' => $paidAt]);
        $orderIds = $account->orders()->pluck('orders.id');
        if ($orderIds->isNotEmpty()) {
            OrderItem::query()->whereIn('order_id', $orderIds)
                ->whereNotNull('sent_to_kitchen_at')->whereNull('received_at')
                ->update(['received_at' => $paidAt, 'updated_at' => $paidAt]);
        }
        return app(InvoiceService::class)->issue($account->fresh(), $request->user())->payload;
    }

    public function finalize(Request $request, int $accountId)
    {
        return DB::transaction(function () use ($request, $accountId) {
            $account = CheckoutAccount::query()->with('client')->lockForUpdate()->findOrFail($accountId);
            if ($account->status === 'paid' && $account->invoice) {
                return response()->json([
                    'status' => 'paid', 'invoice' => $account->invoice->payload,
                    'paid' => (float) $account->payments()->sum('amount'), 'remaining' => 0,
                ]);
            }
            if ($account->status !== 'open') {
                throw ValidationException::withMessages(['account' => 'La cuenta no está abierta.']);
            }
            $due = round((float) $account->subtotal - (float) $account->discount
                + ($account->client?->tax_exempt ? 0 : (float) $account->tax)
                + (float) $account->tip_amount, 2);
            $paid = round((float) $account->payments()->sum('amount'), 2);
            if ($paid <= 0 || abs($due - $paid) >= 0.005) {
                throw ValidationException::withMessages(['account' => 'El saldo debe estar completo antes de cerrar.']);
            }
            $invoice = $this->completeAccount($account, $request);
            return response()->json(['status' => 'paid', 'invoice' => $invoice, 'paid' => $paid, 'remaining' => 0]);
        });
    }

    public function store(Request $request, int $accountId, CashRegisterService $cashRegisterService)
    {
        $data = $request->validate([
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.payment_method_id' => [
                'required',
                'integer',
                'exists:payment_methods,id',
            ],
            'payments.*.amount' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'payments.*.foreign_amount' => [
                'nullable',
                'numeric',
                'gt:0',
                'max:1000000',
            ],
            'payments.*.exchange_rate' => [
                'nullable',
                'numeric',
                'gt:0',
            ],
            'payments.*.reference' => [
                'nullable',
                'string',
                'max:100',
            ],
            'payments.*.notes' => [
                'nullable',
                'string',
                'max:500',
            ],
            'tip_type' => ['sometimes', 'in:none,suggested,custom'],
            'custom_tip' => ['required_if:tip_type,custom', 'nullable', 'numeric', 'gt:0', 'max:1000000'],
            'defer_finalization' => ['sometimes', 'boolean'],
        ]);

        return DB::transaction(function () use ($data, $accountId, $request, $cashRegisterService) {
            $account = CheckoutAccount::query()
                ->lockForUpdate()
                ->findOrFail($accountId);

            if ($account->status !== 'open') {
                throw ValidationException::withMessages([
                    'account' => 'La cuenta no está abierta para recibir pagos.',
                ]);
            }

            $account->load('client');
            $existingTotal = (float) $account->payments()->sum('amount');
            if (array_key_exists('tip_type', $data)) {
                if ($existingTotal > 0 && $data['tip_type'] !== $account->tip_type) {
                    throw ValidationException::withMessages([
                        'tip_type' => 'La propina no se puede cambiar después de iniciar los pagos.',
                    ]);
                }

                if ($existingTotal <= 0) {
                    $tipType = $data['tip_type'];
                    $suggestedPercent = (float) (FiscalConfiguration::query()->value('propina_sugerida') ?? 10);
                    $tipBase = max(0, (float) $account->subtotal - (float) $account->discount);
                    $tipAmount = match ($tipType) {
                        'suggested' => round($tipBase * $suggestedPercent / 100, 2),
                        'custom' => round((float) $data['custom_tip'], 2),
                        default => 0,
                    };
                    $account->update([
                        'tip_type' => $tipType,
                        'tip_percent' => $tipType === 'suggested' ? $suggestedPercent : 0,
                        'tip_amount' => $tipAmount,
                    ]);
                }
            }

            $invoiceTax = $account->client?->tax_exempt ? 0.0 : (float) $account->tax;
            $baseTotal = round((float) $account->subtotal - (float) $account->discount + $invoiceTax, 2);
            $amountDue = round($baseTotal + (float) $account->tip_amount, 2);

            $methods = PaymentMethod::query()
                ->whereIn(
                    'id',
                    collect($data['payments'])
                        ->pluck('payment_method_id')
                        ->unique()
                )
                ->where('active', true)
                ->get()
                ->keyBy('id');

            if ($methods->count() !== collect($data['payments'])
                ->pluck('payment_method_id')
                ->unique()
                ->count()) {
                throw ValidationException::withMessages([
                    'payments' => 'Uno o más métodos de pago no están activos.',
                ]);
            }

            $cashSession = $cashRegisterService->openSession($request->user()?->id);

            $normalizedPayments = collect($data['payments'])->map(function ($paymentData) use ($methods) {
                $method = $methods->get((int) $paymentData['payment_method_id']);
                $amount = round((float) $paymentData['amount'], 2);
                $foreignAmount = null;
                $currencyCode = null;
                $exchangeRate = null;

                if ($method->code === 'usd') {
                    $foreignAmount = round((float) ($paymentData['foreign_amount'] ?? 0), 4);
                    $exchangeRate = (float) $method->exchange_rate;

                    if ($foreignAmount <= 0 || $exchangeRate <= 0) {
                        throw ValidationException::withMessages([
                            'payments' => 'Configura una tasa de cambio válida para el método Dólares e introduce el monto recibido en USD.',
                        ]);
                    }

                    if (abs((float) ($paymentData['exchange_rate'] ?? 0) - $exchangeRate) >= 0.00005) {
                        throw ValidationException::withMessages([
                            'payments' => 'La tasa de cambio cambió. Vuelve a cargar el cobro para ver la tasa actual.',
                        ]);
                    }

                    $amount = round($foreignAmount * $exchangeRate, 2);
                    $currencyCode = 'USD';
                }

                return [
                    'data' => $paymentData,
                    'method' => $method,
                    'amount' => $amount,
                    'foreign_amount' => $foreignAmount,
                    'currency_code' => $currencyCode,
                    'exchange_rate' => $exchangeRate,
                ];
            });

            $newTotal = $normalizedPayments->sum('amount');

            $remaining = round(
                $amountDue - $existingTotal,
                2
            );

            if (round($newTotal, 2) > $remaining) {
                throw ValidationException::withMessages([
                    'payments' => 'El total de los pagos supera el saldo pendiente.',
                ]);
            }

            foreach ($normalizedPayments as $normalizedPayment) {
                $paymentData = $normalizedPayment['data'];
                $method = $normalizedPayment['method'];

                if (
                    $method->requires_reference &&
                    empty(trim($paymentData['reference'] ?? ''))
                ) {
                    throw ValidationException::withMessages([
                        'payments' => "El método {$method->name} requiere una referencia.",
                    ]);
                }

                Payment::create([
                    'checkout_account_id' => $account->id,
                    'cash_register_session_id' => $cashSession->id,
                    'order_id' => null,
                    'user_id' => $request->user()?->id,
                    'method' => $method->code,
                    'amount' => $normalizedPayment['amount'],
                    'foreign_amount' => $normalizedPayment['foreign_amount'],
                    'currency_code' => $normalizedPayment['currency_code'],
                    'exchange_rate' => $normalizedPayment['exchange_rate'],
                    'reference' => $paymentData['reference'] ?? null,
                    'notes' => $paymentData['notes'] ?? null,
                    'paid_at' => now(),
                ]);
            }

            $paidTotal = (float) $account->payments()->sum('amount');

            $remaining = round(
                $amountDue - $paidTotal,
                2
            );

            $invoice = null;
            if ($remaining <= 0.005 && !($data['defer_finalization'] ?? false)) {
                $invoice = $this->completeAccount($account, $request);
            }

            return response()->json([
                'message' => $account->fresh()->status === 'paid'
                    ? 'Cuenta pagada correctamente.'
                    : 'Pagos registrados correctamente.',
                'account_id' => $account->id,
                'total' => $amountDue,
                'paid' => round($paidTotal, 2),
                'remaining' => max(0, $remaining),
                'status' => $account->fresh()->status,
                'payments' => $account->payments()->get(),
                'invoice' => $invoice,
            ]);
        });
    }
}
