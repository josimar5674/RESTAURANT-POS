<?php

namespace App\Services;

use App\Models\FiscalConfiguration;
use App\Models\Invoice;
use App\Models\Tax;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class BillingReportService
{
    private const COLORS = [
        '#3B82F6', '#F97316', '#8B5CF6', '#14B8A6', '#EC4899',
        '#EAB308', '#06B6D4', '#EF4444', '#84CC16', '#6366F1',
    ];

    public function invoicesForPeriod(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $timezone = config('app.business_timezone', 'America/Tegucigalpa');
        $fromUtc = $from->startOfDay()->setTimezone('UTC');
        $untilUtc = $to->addDay()->startOfDay()->setTimezone('UTC');

        return Invoice::query()
            ->where('issued_at', '>=', $fromUtc)
            ->where('issued_at', '<', $untilUtc)
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get(['id', 'checkout_account_id', 'invoice_number', 'payload', 'issued_at', 'modified_at', 'modified_by']);
    }

    public function summarize(
        Collection $invoices,
        CarbonImmutable $from,
        CarbonImmutable $to,
    ): array {
        $timezone = config('app.business_timezone', 'America/Tegucigalpa');
        $taxNames = [];
        $basesByRate = [];
        $taxesByRate = [];
        $configuredRates = [];

        foreach (Tax::query()->where('active', true)->orderBy('rate')->orderBy('name')->get(['name', 'rate']) as $tax) {
            $rate = $this->normalizeRate($tax->rate);
            $configuredRates[$rate] = true;
            $taxNames[$rate][] = $tax->name;
        }
        $configuredRates['0.00'] = true;

        $paymentTotals = [];
        $dailyTotals = [];
        for ($date = $from->startOfDay(); $date->lessThanOrEqualTo($to); $date = $date->addDay()) {
            $dailyTotals[$date->toDateString()] = 0.0;
        }

        $fiscalTotal = 0.0;
        $totalTax = 0.0;
        $totalTip = 0.0;
        $totalCollected = 0.0;

        foreach ($invoices as $invoice) {
            $payload = is_array($invoice->payload) ? $invoice->payload : [];
            $invoiceTotal = (float) ($payload['total'] ?? 0);
            $invoiceTax = (float) ($payload['tax'] ?? 0);
            $tip = (float) ($payload['tip_amount'] ?? 0);

            $fiscalTotal += $invoiceTotal;
            $totalTax += $invoiceTax;
            $totalTip += $tip;

            $issuedAt = $invoice->issued_at?->setTimezone($timezone);
            if ($issuedAt) {
                $day = $issuedAt->toDateString();
                $dailyTotals[$day] = ($dailyTotals[$day] ?? 0) + $invoiceTotal;
            }

            foreach (($payload['imports_by_rate'] ?? []) as $rate => $amount) {
                $key = $this->normalizeRate($rate);
                $configuredRates[$key] = true;
                $basesByRate[$key] = ($basesByRate[$key] ?? 0) + (float) $amount;
            }

            foreach (($payload['taxes_by_rate'] ?? []) as $rate => $amount) {
                $key = $this->normalizeRate($rate);
                $configuredRates[$key] = true;
                $taxesByRate[$key] = ($taxesByRate[$key] ?? 0) + (float) $amount;
            }

            foreach (($payload['payments'] ?? []) as $payment) {
                $method = trim((string) ($payment['method'] ?? '')) ?: 'Sin método';
                $amount = (float) ($payment['amount'] ?? 0);
                $paymentTotals[$method] = ($paymentTotals[$method] ?? 0) + $amount;
                $totalCollected += $amount;
            }
        }

        $rates = array_keys($configuredRates);
        usort($rates, fn (string $a, string $b) => (float) $a <=> (float) $b);

        $taxBreakdown = [];
        foreach ($rates as $index => $rate) {
            $names = array_values(array_unique($taxNames[$rate] ?? []));
            $label = $rate === '0.00'
                ? 'Exento / 0%'
                : (($names[0] ?? 'Impuesto') . ' (' . $this->formatRate($rate) . '%)');
            $taxBreakdown[] = [
                'rate' => $rate,
                'label' => $label,
                'base' => round((float) ($basesByRate[$rate] ?? 0), 2),
                'tax' => round((float) ($taxesByRate[$rate] ?? 0), 2),
                'total' => round(
                    (float) ($basesByRate[$rate] ?? 0) + (float) ($taxesByRate[$rate] ?? 0),
                    2,
                ),
                'color' => self::COLORS[$index % count(self::COLORS)],
            ];
        }

        $paymentBreakdown = collect($paymentTotals)
            ->map(fn ($amount, $method) => ['method' => $method, 'amount' => round((float) $amount, 2)])
            ->sortByDesc('amount')
            ->values();

        $taxTotalForChart = array_sum($taxesByRate);
        $segments = [];
        $progress = 0.0;
        foreach ($taxBreakdown as $tax) {
            if ($tax['tax'] <= 0 || $taxTotalForChart <= 0) {
                continue;
            }
            $next = $progress + ($tax['tax'] / $taxTotalForChart * 100);
            $segments[] = $tax['color'] . ' ' . number_format($progress, 3, '.', '') . '% ' . number_format($next, 3, '.', '') . '%';
            $progress = $next;
        }

        $business = FiscalConfiguration::query()->first();
        $totalCollected = round($totalCollected, 2);

        return [
            'business_name' => $business?->nombre_negocio ?: 'Establecimiento',
            'invoices' => $invoices,
            'taxes' => $taxBreakdown,
            'payments' => $paymentBreakdown,
            'daily' => collect($dailyTotals)->map(fn ($amount, $date) => [
                'date' => $date,
                'label' => CarbonImmutable::parse($date)->format('d/m'),
                'amount' => round((float) $amount, 2),
            ])->values(),
            'summary' => [
                'total_fiscal' => round($fiscalTotal, 2),
                'total_tax' => round($totalTax, 2),
                'invoice_count' => $invoices->count(),
                'total_tip' => round($totalTip, 2),
                'total_collected' => $totalCollected,
            ],
            'tax_donut_style' => $segments
                ? 'conic-gradient(' . implode(', ', $segments) . ')'
                : 'conic-gradient(#e2e8f0 0% 100%)',
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'timezone' => $timezone,
            ],
            'generated_at' => CarbonImmutable::now($timezone),
        ];
    }

    public function invoiceFiscalTotal(Invoice $invoice): float
    {
        $payload = is_array($invoice->payload) ? $invoice->payload : [];
        return round((float) ($payload['total'] ?? 0), 2);
    }

    private function normalizeRate(mixed $rate): string
    {
        return number_format((float) $rate, 2, '.', '');
    }

    private function formatRate(string $rate): string
    {
        return rtrim(rtrim(number_format((float) $rate, 2, '.', ''), '0'), '.');
    }
}
