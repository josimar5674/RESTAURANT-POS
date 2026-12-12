<?php

namespace App\Http\Controllers;

use App\Models\CheckoutAccount;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TransactionHistoryController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        $timezone = config('app.business_timezone', 'America/Tegucigalpa');
        $fromUtc = $from->setTimezone('UTC');
        $untilUtc = $to->addDay()->setTimezone('UTC');
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $query = CheckoutAccount::query()
            ->with(['table.area', 'user', 'invoice', 'payments.user', 'payments.cashRegisterSession'])
            ->where(function ($query) use ($fromUtc, $untilUtc) {
                $query->where(function ($paid) use ($fromUtc, $untilUtc) {
                    $paid->where('status', 'paid')
                        ->where('paid_at', '>=', $fromUtc)
                        ->where('paid_at', '<', $untilUtc);
                })->orWhere(function ($active) use ($fromUtc, $untilUtc) {
                    $active->where('status', '!=', 'paid')
                        ->where('created_at', '>=', $fromUtc)
                        ->where('created_at', '<', $untilUtc);
                });
            });

        if (in_array($status, ['paid', 'open'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($matches) use ($search) {
                $matches->where('name', 'like', "%{$search}%")
                    ->orWhere('uuid', 'like', "%{$search}%")
                    ->orWhereHas('table', fn ($table) => $table->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('client', fn ($client) => $client->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$search}%"))
                    ->orWhereHas('payments', fn ($payment) => $payment->where('reference', 'like', "%{$search}%"));
            });
        }

        $accounts = $query->orderByRaw('COALESCE(paid_at, created_at) DESC')->paginate(25)->withQueryString();

        $summaryQuery = CheckoutAccount::query()
            ->where('status', 'paid')
            ->where('paid_at', '>=', $fromUtc)
            ->where('paid_at', '<', $untilUtc);

        return view('transactions.index', [
            'accounts' => $accounts,
            'dateFrom' => $from->toDateString(),
            'dateTo' => $to->toDateString(),
            'status' => $status,
            'search' => $search,
            'summary' => [
                'sales' => (clone $summaryQuery)->count(),
                'total' => (float) (clone $summaryQuery)->sum('total'),
                'tips' => (float) (clone $summaryQuery)->sum('tip_amount'),
                'open' => CheckoutAccount::query()->where('status', 'open')->count(),
            ],
            'timezone' => $timezone,
        ]);
    }

    public function show(CheckoutAccount $checkoutAccount)
    {
        $checkoutAccount->load([
            'table.area',
            'user',
            'client',
            'invoice.revisions.user',
            'payments.user',
            'payments.cashRegisterSession',
            'orders.items.modifiers',
            'discounts.items',
        ]);

        return view('transactions.show', ['account' => $checkoutAccount]);
    }

    private function dateRange(Request $request): array
    {
        $timezone = config('app.business_timezone', 'America/Tegucigalpa');
        $today = CarbonImmutable::now($timezone);
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:all,paid,open'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $from = isset($validated['from'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['from'], $timezone)
            : $today->startOfMonth();
        $to = isset($validated['to'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['to'], $timezone)
            : $today;

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages([
                'from' => 'La fecha inicial no puede ser posterior a la fecha final.',
            ]);
        }

        return [$from->startOfDay(), $to->startOfDay()];
    }
}
