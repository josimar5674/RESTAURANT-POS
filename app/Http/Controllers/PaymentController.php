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
    public function store(Request $request, int $accountId, CashRegisterService $cashRegisterService)
    {
        $data = $request->validate([
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.payment_method_id' => [
                'required',
                'integer',
                'distinct',
                'exists:payment_methods,id',
            ],
            'payments.*.amount' => [
                'required',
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

            $newTotal = collect($data['payments'])->sum(
                fn ($payment) => round((float) $payment['amount'], 2)
            );

            $remaining = round(
                $amountDue - $existingTotal,
                2
            );

            if (round($newTotal, 2) > $remaining) {
                throw ValidationException::withMessages([
                    'payments' => 'El total de los pagos supera el saldo pendiente.',
                ]);
            }

            foreach ($data['payments'] as $paymentData) {
                $method = $methods->get(
                    (int) $paymentData['payment_method_id']
                );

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
                    'amount' => round((float) $paymentData['amount'], 2),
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
            if ($remaining <= 0.005) {
                $paidAt = now();
                $account->update([
                    'status' => 'paid',
                    'paid_at' => $paidAt,
                ]);

                $orderIds = $account->orders()->pluck('orders.id');
                if ($orderIds->isNotEmpty()) {
                    OrderItem::query()
                        ->whereIn('order_id', $orderIds)
                        ->whereNotNull('sent_to_kitchen_at')
                        ->whereNull('received_at')
                        ->update([
                            'received_at' => $paidAt,
                            'updated_at' => $paidAt,
                        ]);
                }

                $invoice = app(InvoiceService::class)->issue($account->fresh(), $request->user());
            }

            return response()->json([
                'message' => $remaining <= 0.005
                    ? 'Cuenta pagada correctamente.'
                    : 'Pagos registrados correctamente.',
                'account_id' => $account->id,
                'total' => $amountDue,
                'paid' => round($paidTotal, 2),
                'remaining' => max(0, $remaining),
                'status' => $account->fresh()->status,
                'payments' => $account->payments()->get(),
                'invoice' => $invoice?->payload,
            ]);
        });
    }
}
