<?php

namespace App\Http\Controllers;

use App\Services\BillingReportExcelExporter;
use App\Services\BillingReportService;
use App\Services\CashRegisterReportService;
use App\Models\Invoice;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class BillingReportController extends Controller
{
    public function showInvoice(Invoice $invoice)
    {
        $invoice->load(['modifiedBy', 'revisions.user']);
        return view('reports.invoice-details', compact('invoice'));
    }

    public function index(Request $request, BillingReportService $reports, CashRegisterReportService $cashReports)
    {
        [$from, $to] = $this->dateRange($request);
        $invoices = $reports->invoicesForPeriod($from, $to);
        $report = $reports->summarize($invoices, $from, $to);
        $canViewCash = $request->user()?->can('pos.cash.view') ?? false;
        $cashSummary = $canViewCash ? $cashReports->summarize($from, $to) : null;

        $page = max(1, LengthAwarePaginator::resolveCurrentPage());
        $pageSize = 25;
        $invoicePage = new LengthAwarePaginator(
            $invoices->forPage($page, $pageSize)->values(),
            $invoices->count(),
            $pageSize,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        return view('reports.billing', [
            'report' => $report,
            'invoicePage' => $invoicePage,
            'dateFrom' => $from->toDateString(),
            'dateTo' => $to->toDateString(),
            'cashSummary' => $cashSummary,
        ]);
    }

    public function export(
        Request $request,
        BillingReportService $reports,
        BillingReportExcelExporter $exporter,
    ) {
        [$from, $to] = $this->dateRange($request);
        $invoices = $reports->invoicesForPeriod($from, $to);
        $report = $reports->summarize($invoices, $from, $to);
        $path = $exporter->export($report, $invoices);
        $fileName = 'facturacion_' . $from->format('Y-m-d') . '_' . $to->format('Y-m-d') . '.xlsx';

        return response()->download($path, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function dateRange(Request $request): array
    {
        $timezone = config('app.business_timezone', 'America/Tegucigalpa');
        $today = CarbonImmutable::now($timezone);
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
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
