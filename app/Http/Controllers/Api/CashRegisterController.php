<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashRegisterMovement;
use App\Models\PaymentMethod;
use App\Services\CashRegisterService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CashRegisterController extends Controller
{
    public function state(Request $request, CashRegisterService $service)
    {
        return response()->json($service->state($request->user()?->id));
    }

    public function entry(Request $request, CashRegisterService $service)
    {
        return $this->storeMovement($request, $service, 'entry');
    }

    public function cashOut(Request $request, CashRegisterService $service)
    {
        return $this->storeMovement($request, $service, 'exit');
    }

    public function previewX(CashRegisterService $service)
    {
        return response()->json($service->preview('X'));
    }

    public function previewZ(CashRegisterService $service)
    {
        return response()->json($service->preview('Z'));
    }

    public function closeX(Request $request, CashRegisterService $service)
    {
        return $this->close($request, $service, 'X');
    }

    public function closeZ(Request $request, CashRegisterService $service)
    {
        return $this->close($request, $service, 'Z');
    }

    private function storeMovement(Request $request, CashRegisterService $service, string $type)
    {
        $rules = [
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'description' => ['required', 'string', 'min:3', 'max:1000'],
        ];
        if ($type === 'entry') {
            $rules['delivered'] = ['required', 'numeric', 'gte:amount', 'max:10000000'];
        }

        $data = $request->validate($rules);
        $method = PaymentMethod::query()->where('active', true)->find($data['payment_method_id']);
        if (!$method) {
            throw ValidationException::withMessages([
                'payment_method_id' => 'El método de pago está inactivo.',
            ]);
        }

        $session = $service->openSession($request->user()?->id);
        $amount = round((float) $data['amount'], 2);
        $delivered = $type === 'entry' ? round((float) $data['delivered'], 2) : null;
        $change = $type === 'entry' ? round($delivered - $amount, 2) : null;

        $movement = CashRegisterMovement::create([
            'session_id' => $session->id,
            'user_id' => $request->user()?->id,
            'payment_method_id' => $method->id,
            'type' => $type,
            'amount' => $amount,
            'delivered' => $delivered,
            'change' => $change,
            'description' => trim($data['description']),
        ]);

        return response()->json([
            'message' => $type === 'entry' ? 'Entrada de caja registrada.' : 'Salida de caja registrada.',
            'movement' => $movement->load('paymentMethod'),
        ], 201);
    }

    private function close(Request $request, CashRegisterService $service, string $type)
    {
        $data = $request->validate([
            'counts' => ['required', 'array'],
            'counts.*' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $closing = $service->close($type, $data['counts'], $request->user()?->id);

        return response()->json([
            'message' => $type === 'X'
                ? 'Arqueo X cerrado. La caja quedó abierta para el siguiente turno.'
                : 'Arqueo Z realizado. La caja quedó cerrada por hoy.',
            'closing' => $closing,
        ]);
    }
}
