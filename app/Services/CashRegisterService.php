<?php

namespace App\Services;

use App\Models\CashRegisterClosing;
use App\Models\CashRegisterMovement;
use App\Models\CashRegisterSession;
use App\Models\Order;
use App\Models\CheckoutAccount;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashRegisterService
{
    public function openSession(?int $userId, array $openingBalances = []): CashRegisterSession
    {
        return DB::transaction(function () use ($userId, $openingBalances) {
            $session = CashRegisterSession::query()
                ->where('status', 'open')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($session) {
                return $session;
            }

            $businessDate = $this->businessDate();
            $zClosing = CashRegisterClosing::query()
                ->where('type', 'Z')
                ->where('closed_at', '>=', $businessDate->copy()->startOfDay()->addHours(3)->setTimezone('UTC'))
                ->where('closed_at', '<', $businessDate->copy()->addDay()->startOfDay()->addHours(3)->setTimezone('UTC'))
                ->exists();

            if ($zClosing) {
                throw ValidationException::withMessages([
                    'cash_register' => 'El arqueo Z de hoy ya fue realizado. La caja abrirá en el siguiente día operativo.',
                ]);
            }

            $number = ((int) CashRegisterSession::query()->max('number')) + 1;
            return CashRegisterSession::create([
                'number' => $number,
                'register_name' => 'Caja principal',
                'business_date' => $businessDate->toDateString(),
                'status' => 'open',
                'opened_by' => $userId,
                'opened_at' => now(),
                'opening_balances' => $openingBalances,
            ]);
        });
    }

    public function state(?int $userId = null): array
    {
        $session = CashRegisterSession::query()->where('status', 'open')->latest('id')->first();
        $blockedAfterZ = false;
        if (!$session) {
            try {
                $session = $this->openSession($userId);
            } catch (ValidationException) {
                $blockedAfterZ = true;
            }
        }

        return [
            'session' => $session,
            'movements' => $session
                ? $session->movements()->with(['paymentMethod', 'user'])->latest()->limit(30)->get()
                : collect(),
            'blocked_after_z' => $blockedAfterZ,
            'payment_methods' => PaymentMethod::query()
                ->where('active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'can_open_new_session' => !$blockedAfterZ && !CashRegisterSession::query()->where('status', 'open')->exists(),
        ];
    }

    public function preview(string $type): array
    {
        $session = CashRegisterSession::query()
            ->where('status', 'open')
            ->latest('id')
            ->first();

        if (!$session) {
            return [
                'session' => null,
                'type' => $type,
                'sales_by_method' => [],
                'expected_by_method' => [],
                'movements_by_method' => [],
                'blockers' => $type === 'Z' ? $this->closingBlockers() : [],
            ];
        }

        $methods = PaymentMethod::query()->orderBy('sort_order')->orderBy('name')->get();
        $opening = $session->opening_balances ?? [];
        $start = $this->businessDate()->copy()->startOfDay()->addHours(3)->setTimezone('UTC');
        if (now(config('app.business_timezone', 'America/Tegucigalpa'))->lt($start)) {
            $start->subDay();
        }
        $end = $start->copy()->addDay();

        $salesQuery = Payment::query()->select('method', DB::raw('SUM(amount) as amount'));
        if ($type === 'Z') {
            $salesQuery->where('paid_at', '>=', $start)->where('paid_at', '<', $end);
        } else {
            $salesQuery->where('cash_register_session_id', $session->id);
        }
        $sales = $salesQuery->groupBy('method')->get()->keyBy('method');

        $sessionSales = Payment::query()
            ->select('method', DB::raw('SUM(amount) as amount'))
            ->where('cash_register_session_id', $session->id)
            ->groupBy('method')
            ->get()
            ->keyBy('method');

        $movementQuery = CashRegisterMovement::query()
            ->select('payment_method_id', 'type', DB::raw('SUM(amount) as amount'));
        if ($type === 'Z') {
            $sessionIds = CashRegisterSession::query()
                ->where('opened_at', '>=', $start)
                ->where('opened_at', '<', $end)
                ->pluck('id');
            $movementQuery->whereIn('session_id', $sessionIds->push($session->id)->unique());
        } else {
            $movementQuery->where('session_id', $session->id);
        }
        $movements = $movementQuery->groupBy('payment_method_id', 'type')->get();
        $sessionMovements = CashRegisterMovement::query()
            ->select('payment_method_id', 'type', DB::raw('SUM(amount) as amount'))
            ->where('session_id', $session->id)
            ->groupBy('payment_method_id', 'type')
            ->get();

        $salesRows = [];
        $balanceRows = [];
        $movementRows = [];
        foreach ($methods as $method) {
            $saleAmount = round((float) ($sales->get($method->code)?->amount ?? 0), 2);
            $entries = round((float) $movements->where('payment_method_id', $method->id)->where('type', 'entry')->sum('amount'), 2);
            $exits = round((float) $movements->where('payment_method_id', $method->id)->where('type', 'exit')->sum('amount'), 2);
            $sessionSaleAmount = round((float) ($sessionSales->get($method->code)?->amount ?? 0), 2);
            $sessionEntries = round((float) $sessionMovements->where('payment_method_id', $method->id)->where('type', 'entry')->sum('amount'), 2);
            $sessionExits = round((float) $sessionMovements->where('payment_method_id', $method->id)->where('type', 'exit')->sum('amount'), 2);
            $openingAmount = round((float) ($opening[(string) $method->id] ?? 0), 2);
            $expected = round($openingAmount + $sessionSaleAmount + $sessionEntries - $sessionExits, 2);
            $salesRows[] = ['id' => $method->id, 'name' => $method->name, 'amount' => $saleAmount];
            $balanceRows[] = [
                'id' => $method->id,
                'name' => $method->name,
                'opening_balance' => $openingAmount,
                'sales' => $sessionSaleAmount,
                'entries' => $sessionEntries,
                'exits' => $sessionExits,
                'expected' => $expected,
            ];
            $movementRows[] = ['id' => $method->id, 'name' => $method->name, 'entries' => $entries, 'exits' => $exits];
        }

        $blockers = $type === 'Z' ? $this->closingBlockers() : [];

        return [
            'session' => $session,
            'type' => $type,
            'sales_by_method' => $salesRows,
            'expected_by_method' => $balanceRows,
            'movements_by_method' => $movementRows,
            'blockers' => $blockers,
        ];
    }

    public function close(string $type, array $counts, ?int $userId): CashRegisterClosing
    {
        return DB::transaction(function () use ($type, $counts, $userId) {
            $session = CashRegisterSession::query()
                ->where('status', 'open')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (!$session) {
                throw ValidationException::withMessages([
                    'cash_register' => 'No hay una caja abierta para realizar el arqueo.',
                ]);
            }

            if ($type === 'Z') {
                $blockers = $this->closingBlockers();
                if ($blockers) {
                    throw ValidationException::withMessages([
                        'cash_register' => implode(' ', $blockers),
                    ]);
                }
            }

            $preview = $this->preview($type);
            $countedRows = [];
            $differences = [];
            $nextBalances = [];
            $totalDifference = 0.0;

            foreach ($preview['expected_by_method'] as $row) {
                $key = (string) $row['id'];
                if (!array_key_exists($key, $counts) || $counts[$key] === null || $counts[$key] === '') {
                    throw ValidationException::withMessages([
                        "counts.{$key}" => "Ingresa el importe contado para {$row['name']}.",
                    ]);
                }
                $counted = round((float) ($counts[$key] ?? 0), 2);
                $difference = round($counted - (float) $row['expected'], 2);
                $countedRows[] = ['id' => $row['id'], 'name' => $row['name'], 'amount' => $counted];
                $differences[] = ['id' => $row['id'], 'name' => $row['name'], 'amount' => $difference];
                $nextBalances[$key] = $counted;
                $totalDifference += $difference;
            }

            $closedAt = now();
            $closing = CashRegisterClosing::create([
                'session_id' => $session->id,
                'user_id' => $userId,
                'type' => $type,
                'number' => $session->number,
                'sales_by_method' => $preview['sales_by_method'],
                'movements_by_method' => $preview['movements_by_method'],
                'expected_by_method' => $preview['expected_by_method'],
                'counted_by_method' => $countedRows,
                'difference_by_method' => $differences,
                'total_difference' => round($totalDifference, 2),
                'closed_at' => $closedAt,
            ]);

            $session->update(['status' => 'closed', 'closed_at' => $closedAt]);

            if ($type === 'X') {
                $this->createNextShift($session, $userId, $nextBalances, $closedAt);
            }

            return $closing->fresh('session');
        });
    }

    private function createNextShift(CashRegisterSession $previous, ?int $userId, array $openingBalances, $openedAt): CashRegisterSession
    {
        $number = ((int) CashRegisterSession::query()->max('number')) + 1;
        return CashRegisterSession::create([
            'number' => $number,
            'register_name' => $previous->register_name,
            'business_date' => $previous->business_date,
            'status' => 'open',
            'opened_by' => $userId,
            'opened_at' => $openedAt,
            'opening_balances' => $openingBalances,
        ]);
    }

    private function closingBlockers(): array
    {
        $pendingOrders = Order::query()
            ->whereIn('status', ['open', 'sent', 'received'])
            ->whereDoesntHave('checkoutAccounts', fn ($query) => $query->where('checkout_accounts.status', 'paid'))
            ->count();
        $openAccounts = CheckoutAccount::query()->where('status', 'open')->count();
        $activeTables = Order::query()
            ->whereIn('status', ['open', 'sent', 'received'])
            ->whereDoesntHave('checkoutAccounts', fn ($query) => $query->where('checkout_accounts.status', 'paid'))
            ->distinct('table_id')
            ->count('table_id');

        $blockers = [];
        if ($activeTables > 0) $blockers[] = "Hay {$activeTables} mesa(s) con órdenes activas.";
        if ($pendingOrders > 0) $blockers[] = "Hay {$pendingOrders} orden(es) pendientes de cobro o cierre.";
        if ($openAccounts > 0) $blockers[] = "Hay {$openAccounts} cuenta(s) de caja abiertas o pendientes.";
        return $blockers;
    }

    private function businessDate(): Carbon
    {
        $timezone = config('app.business_timezone', 'America/Tegucigalpa');
        $now = now($timezone);
        $date = $now->copy()->startOfDay();
        if ($now->hour < 3) $date->subDay();
        return $date;
    }
}
