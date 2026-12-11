<?php

namespace App\Http\Controllers;

use App\Models\CheckoutAccount;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\RestaurantObject;
use App\Services\CashRegisterReportService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(CashRegisterReportService $cashReports): View
    {
        $timezone = config('app.business_timezone', 'America/Tegucigalpa');
        $businessNow = CarbonImmutable::now($timezone);
        $today = $businessNow->startOfDay();
        $cashDate = $businessNow->hour < 3 ? $today->subDay() : $today;
        $todayStartUtc = $today->setTimezone('UTC');
        $tomorrowStartUtc = $today->addDay()->setTimezone('UTC');
        $activeOrderStatuses = ['open', 'sent', 'received'];
        $canViewReports = request()->user()?->can('reports.view') ?? false;
        $canViewProducts = request()->user()?->can('products.view') ?? false;
        $canViewClients = request()->user()?->can('clients.view') ?? false;
        $canViewCash = request()->user()?->can('pos.cash.view') ?? false;

        $salesToday = $canViewReports
            ? CheckoutAccount::query()->where('status', 'paid')->where('paid_at', '>=', $todayStartUtc)->where('paid_at', '<', $tomorrowStartUtc)->sum('total')
            : 0;
        $tipsToday = $canViewReports
            ? CheckoutAccount::query()->where('status', 'paid')->where('paid_at', '>=', $todayStartUtc)->where('paid_at', '<', $tomorrowStartUtc)->sum('tip_amount')
            : 0;
        $cashSummary = $canViewCash
            ? $cashReports->summarize($cashDate, $cashDate)
            : null;

        $activeOrders = Order::query()
            ->whereIn('status', $activeOrderStatuses)
            ->whereDoesntHave('checkoutAccounts', fn ($query) => $query->where('status', 'paid'))
            ->count();

        $occupiedTableIds = Order::query()
            ->whereIn('status', $activeOrderStatuses)
            ->whereNotNull('table_id')
            ->whereDoesntHave('checkoutAccounts', fn ($query) => $query->where('status', 'paid'))
            ->distinct()
            ->pluck('table_id');

        $occupiedTables = RestaurantObject::query()
            ->where('type', 'table')
            ->whereIn('id', $occupiedTableIds)
            ->count();

        $openAccounts = CheckoutAccount::query()->where('status', 'open')->count();
        $activeProducts = $canViewProducts ? Product::query()->where('active', true)->count() : 0;
        $clientsToday = $canViewClients ? Client::query()->whereDate('created_at', $today)->count() : 0;

        $weeklySales = $canViewReports ? collect(range(6, 0))->map(function (int $daysAgo) {
            $date = today()->subDays($daysAgo);

            return [
                'date' => $date,
                'label' => $date->locale('es')->translatedFormat('D'),
                'total' => (float) CheckoutAccount::query()
                    ->where('status', 'paid')
                    ->whereDate('paid_at', $date)
                    ->sum('total'),
            ];
        }) : collect();
        $weeklyPeak = max(1, (float) $weeklySales->max('total'));

        $recentInvoices = $canViewReports ? Invoice::query()
            ->with('checkoutAccount.table')
            ->latest('issued_at')
            ->limit(6)
            ->get() : collect();

        return view('dashboard', compact(
            'salesToday',
            'tipsToday',
            'cashSummary',
            'canViewCash',
            'activeOrders',
            'occupiedTables',
            'openAccounts',
            'activeProducts',
            'clientsToday',
            'weeklySales',
            'weeklyPeak',
            'recentInvoices',
            'canViewReports',
            'canViewProducts',
            'canViewClients',
        ));
    }
}
