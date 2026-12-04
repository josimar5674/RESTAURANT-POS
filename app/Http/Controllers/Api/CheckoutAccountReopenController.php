<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheckoutAccount;
use App\Models\InvoiceRevision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutAccountReopenController extends Controller
{
    public function store(Request $request, int $accountId)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $data['reason'] = trim($data['reason']);
        if (mb_strlen($data['reason']) < 5) {
            throw ValidationException::withMessages([
                'reason' => 'Indica un motivo de al menos 5 caracteres.',
            ]);
        }

        $account = DB::transaction(function () use ($request, $accountId, $data) {
            $account = CheckoutAccount::query()
                ->with('invoice')
                ->lockForUpdate()
                ->findOrFail($accountId);

            if ($account->status !== 'paid' || !$account->invoice) {
                throw ValidationException::withMessages([
                    'account' => 'Solo se puede reabrir una cuenta pagada con factura emitida.',
                ]);
            }

            $invoice = $account->invoice;
            $previousPayload = $invoice->payload ?? [];
            $previousPayments = $account->payments()->get()->map(fn ($payment) => [
                'id' => $payment->id,
                'uuid' => $payment->uuid,
                'user_id' => $payment->user_id,
                'cash_register_session_id' => $payment->cash_register_session_id,
                'method' => $payment->method,
                'amount' => (float) $payment->amount,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ])->values()->all();

            InvoiceRevision::create([
                'invoice_id' => $invoice->id,
                'user_id' => $request->user()?->id,
                'event_type' => 'reopened',
                'reason' => $data['reason'],
                'previous_payload' => $previousPayload,
                'new_payload' => null,
                'changes' => [],
                'previous_payments' => $previousPayments,
            ]);

            // La factura guarda la copia completa de los pagos anteriores en su payload;
            // se archiva en la revisión antes de retirar los pagos activos de la cuenta.
            $account->payments()->delete();
            $account->update([
                'status' => 'open',
                'paid_at' => null,
                'tip_type' => 'none',
                'tip_percent' => 0,
                'tip_amount' => 0,
            ]);

            return $account->fresh(['orders.items.modifiers', 'client', 'invoice']);
        });

        return response()->json([
            'message' => 'Cuenta reabierta. La factura original y los pagos anteriores quedaron en el historial del sistema.',
            'account_id' => $account->id,
            'table_id' => $account->table_id,
            'invoice_number' => $account->invoice?->invoice_number,
        ]);
    }
}
