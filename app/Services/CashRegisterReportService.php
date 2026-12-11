<?php

namespace App\Services;

use App\Models\CashRegisterClosing;
use App\Models\CashRegisterMovement;
use App\Models\CashRegisterSession;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Carbon\CarbonImmutable;

class CashRegisterReportService
{
    public function summarize(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $sessions = CashRegisterSession::query()
            ->whereBetween('business_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('opened_at')
            ->get();
        $sessionIds = $sessions->modelKeys();
        $methods = PaymentMethod::query()->get(['id', 'code', 'name']);
        $cashMethod = $methods->first(fn ($method) => in_array(strtolower($method->code), ['cash', 'efectivo'], true)
            || str_contains(strtolower($method->name), 'efectivo')
            || strtolower($method->name) === 'cash');

        $openingBalances = $sessions->first()?->opening_balances ?? [];
        $openingCash = $cashMethod
            ? round((float) ($openingBalances[(string) $cashMethod->id] ?? 0), 2)
            : 0.0;

        $paymentsByMethod = $sessionIds
            ? Payment::query()
                ->whereIn('cash_register_session_id', $sessionIds)
                ->selectRaw('method, SUM(amount) as amount')
                ->groupBy('method')
                ->get()
                ->keyBy('method')
            : collect();
        $cashSales = $cashMethod
            ? round((float) ($paymentsByMethod->get($cashMethod->code)?->amount ?? 0), 2)
            : 0.0;

        $movements = $sessionIds
            ? CashRegisterMovement::query()->with(['paymentMethod', 'user'])->whereIn('session_id', $sessionIds)->latest()->get()
            : collect();
        $entries = round((float) $movements->where('type', 'entry')->sum('amount'), 2);
        $exits = round((float) $movements->where('type', 'exit')->sum('amount'), 2);
        $cashEntries = $cashMethod
            ? round((float) $movements->where('payment_method_id', $cashMethod->id)->where('type', 'entry')->sum('amount'), 2)
            : 0.0;
        $cashExits = $cashMethod
            ? round((float) $movements->where('payment_method_id', $cashMethod->id)->where('type', 'exit')->sum('amount'), 2)
            : 0.0;

        $closings = $sessionIds
            ? CashRegisterClosing::query()->whereIn('session_id', $sessionIds)->orderByDesc('closed_at')->get()
            : collect();
        $closingRows = $closings->map(function ($closing) use ($cashMethod) {
            $countedCash = null;
            if ($cashMethod) {
                $countedCash = collect($closing->counted_by_method ?? [])
                    ->first(fn ($row) => (int) ($row['id'] ?? 0) === (int) $cashMethod->id)['amount'] ?? null;
            }

            return [
                'number' => $closing->number,
                'type' => $closing->type,
                'closed_at' => $closing->closed_at,
                'total_difference' => (float) $closing->total_difference,
                'counted_cash' => $countedCash !== null ? (float) $countedCash : null,
            ];
        })->values();
        $lastClosing = $closingRows->first();

        return [
            'cash_method_name' => $cashMethod?->name,
            'opening_cash' => $openingCash,
            'cash_sales' => $cashSales,
            'cash_entries' => $cashEntries,
            'cash_exits' => $cashExits,
            'expected_cash' => round($openingCash + $cashSales + $cashEntries - $cashExits, 2),
            'entries' => $entries,
            'exits' => $exits,
            'closing_count' => $closings->count(),
            'last_closing' => $lastClosing,
            'closings' => $closingRows,
            'recent_movements' => $movements->take(8)->map(fn ($movement) => [
                'type' => $movement->type,
                'amount' => (float) $movement->amount,
                'method' => $movement->paymentMethod?->name ?? '—',
                'user' => $movement->user?->first_name ?? '—',
                'description' => $movement->description,
                'created_at' => $movement->created_at,
            ])->values(),
        ];
    }
}
