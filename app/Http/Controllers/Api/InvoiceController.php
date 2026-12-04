<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;

class InvoiceController extends Controller
{
    public function indexForTable(int $tableId)
    {
        $timezone = config('app.business_timezone', 'America/Tegucigalpa');
        $start = now($timezone)->startOfDay()->addHours(3);
        if (now($timezone)->lt($start)) {
            $start->subDay();
        }
        $end = $start->copy()->addDay();

        $invoices = Invoice::query()
            ->whereHas('checkoutAccount', function ($query) use ($tableId, $start, $end) {
                $query->where('table_id', $tableId)
                    ->where('paid_at', '>=', $start->copy()->setTimezone('UTC'))
                    ->where('paid_at', '<', $end->copy()->setTimezone('UTC'));
            })
            ->latest('issued_at')
            ->get(['id', 'checkout_account_id', 'invoice_number', 'payload', 'issued_at', 'modified_at', 'modified_by']);

        return response()->json([
            'business_date' => $start->toDateString(),
            'invoices' => $invoices,
        ]);
    }
}
