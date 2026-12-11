@extends('layouts.app')

@section('title', 'Reportes de facturación')
@section('subtitle', 'Facturas originales, impuestos y formas de pago')

@section('content')
@php
    $dailyRows = $report['daily']->values();
    $dailyMax = max(1, (float) $dailyRows->max('amount'));
    $chartWidth = 1080;
    $chartHeight = 300;
    $left = 72;
    $right = 18;
    $top = 18;
    $bottom = 48;
    $plotWidth = $chartWidth - $left - $right;
    $plotHeight = $chartHeight - $top - $bottom;
    $lastIndex = max(1, $dailyRows->count() - 1);
    $chartPoints = $dailyRows->map(function ($row, $index) use ($left, $top, $plotWidth, $plotHeight, $lastIndex, $dailyMax) {
        $x = $left + ($index / $lastIndex) * $plotWidth;
        $y = $top + $plotHeight - (((float) $row['amount'] / $dailyMax) * $plotHeight);
        return ['x' => $x, 'y' => $y, 'row' => $row];
    });
    $chartPointString = $chartPoints->map(fn ($point) => number_format($point['x'], 1, '.', '') . ',' . number_format($point['y'], 1, '.', ''))->implode(' ');
    $maxPayment = max(1, (float) $report['payments']->max('amount'));
    $taxSegments = collect($report['taxes'])->filter(fn ($tax) => (float) $tax['tax'] > 0)->values();
    $taxTotalForChart = max(0.01, (float) $taxSegments->sum('tax'));
    $donutRadius = 65;
    $donutCircumference = 2 * pi() * $donutRadius;
    $donutOffset = 0;
@endphp

<div class="space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <form method="GET" action="{{ route('reports.billing') }}" class="flex flex-wrap items-end gap-3">
                <label class="block text-sm font-medium text-slate-600">
                    Desde
                    <input type="date" name="from" value="{{ $dateFrom }}" required
                           class="mt-1 block rounded-lg border-slate-300 text-slate-800 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </label>
                <label class="block text-sm font-medium text-slate-600">
                    Hasta
                    <input type="date" name="to" value="{{ $dateTo }}" required
                           class="mt-1 block rounded-lg border-slate-300 text-slate-800 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </label>
                <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2.5 font-semibold text-white hover:bg-slate-700">
                    Consultar
                </button>
            </form>

            @can('reports.export')
                <form method="GET" action="{{ route('reports.billing.export') }}">
                    <input type="hidden" name="from" value="{{ $dateFrom }}">
                    <input type="hidden" name="to" value="{{ $dateTo }}">
                    <button type="submit" class="rounded-lg bg-green-600 px-5 py-2.5 font-semibold text-white hover:bg-green-700">
                        Exportar a Excel
                    </button>
                </form>
            @endcan
        </div>
        @if($errors->any())
            <p class="mt-3 text-sm font-medium text-red-600">{{ $errors->first() }}</p>
        @endif
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @php
            $cards = [
                ['label' => 'Total facturado original', 'value' => $report['summary']['total_fiscal'], 'color' => 'border-green-500', 'note' => 'Total fiscal, sin propina'],
                ['label' => 'Impuestos originales', 'value' => $report['summary']['total_tax'], 'color' => 'border-blue-500', 'note' => 'Según las tasas de cada factura'],
                ['label' => 'Facturas originales', 'value' => $report['summary']['invoice_count'], 'color' => 'border-violet-500', 'note' => 'Facturas emitidas en el periodo', 'numeric' => true],
                ['label' => 'Propinas', 'value' => $report['summary']['total_tip'], 'color' => 'border-orange-500', 'note' => 'Separadas de la facturación fiscal'],
                ['label' => 'Total cobrado', 'value' => $report['summary']['total_collected'], 'color' => 'border-cyan-500', 'note' => 'Incluye pagos y propinas'],
            ];
        @endphp
        @foreach($cards as $card)
            <article class="rounded-2xl border border-slate-200 border-l-4 {{ $card['color'] }} bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $card['label'] }}</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-800">
                    @if($card['numeric'] ?? false)
                        {{ number_format((int) $card['value']) }}
                    @else
                        L {{ number_format((float) $card['value'], 2) }}
                    @endif
                </p>
                <p class="mt-2 text-xs text-slate-400">{{ $card['note'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-lg font-bold text-slate-800">Facturación original por día</h2>
            <p class="text-sm text-slate-500">Total fiscal de las facturas emitidas; no incluye propinas.</p>
        </div>
        @if($dailyRows->isEmpty())
            <div class="flex h-64 items-center justify-center text-slate-400">No hay facturas en este periodo.</div>
        @else
            <div class="overflow-x-auto">
                <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" class="h-72 min-w-[850px] w-full" role="img" aria-label="Facturación original por día">
                    @foreach([0, .25, .5, .75, 1] as $tick)
                        @php $y = $top + $plotHeight - ($plotHeight * $tick); @endphp
                        <line x1="{{ $left }}" y1="{{ $y }}" x2="{{ $chartWidth - $right }}" y2="{{ $y }}" stroke="#e2e8f0" stroke-width="1" />
                        <text x="{{ $left - 10 }}" y="{{ $y + 4 }}" text-anchor="end" fill="#64748b" font-size="11">L {{ number_format($dailyMax * $tick, 0) }}</text>
                    @endforeach
                    @if($chartPoints->count() > 1)
                        <polyline points="{{ $chartPointString }}" fill="none" stroke="#2563eb" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" />
                    @endif
                    @foreach($chartPoints as $index => $point)
                        <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="3.5" fill="#2563eb"
                                class="report-chart-point" data-report-chart-item data-chart-group="daily"
                                data-chart-key="{{ $point['row']['date'] }}"
                                data-chart-label="{{ $point['row']['date'] }}"
                                data-chart-value="{{ number_format((float) $point['row']['amount'], 2, '.', ',') }}"
                                tabindex="0" role="button" aria-label="{{ $point['row']['date'] }}: L {{ number_format((float) $point['row']['amount'], 2) }}">
                            <title>{{ $point['row']['date'] }} · L {{ number_format((float) $point['row']['amount'], 2) }}</title>
                        </circle>
                        @if($dailyRows->count() <= 12 || $index === 0 || $index === $dailyRows->count() - 1 || $index % max(1, (int) ceil($dailyRows->count() / 10)) === 0)
                            <text x="{{ $point['x'] }}" y="{{ $chartHeight - 15 }}" text-anchor="middle" fill="#64748b" font-size="10">{{ $point['row']['label'] }}</text>
                        @endif
                    @endforeach
                </svg>
            </div>
            <div class="mt-2 flex items-center gap-2 text-sm text-slate-500"><span class="h-0.5 w-5 bg-blue-600"></span> Facturación original</div>
        @endif
    </section>

    @if($cashSummary)
        <section class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach([
                    ['label' => 'Efectivo esperado en caja', 'value' => $cashSummary['expected_cash'], 'note' => 'Saldo inicial + ventas en efectivo + entradas − salidas'],
                    ['label' => 'Entradas de caja', 'value' => $cashSummary['entries'], 'note' => 'Todos los métodos de pago del periodo'],
                    ['label' => 'Salidas de caja', 'value' => $cashSummary['exits'], 'note' => 'Todos los métodos de pago del periodo'],
                    ['label' => 'Arqueos realizados', 'value' => $cashSummary['closing_count'], 'note' => 'Arqueos X y Z del periodo', 'numeric' => true],
                ] as $cashCard)
                    <article class="rounded-2xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">{{ $cashCard['label'] }}</p>
                        <p class="mt-2 text-2xl font-extrabold text-slate-800">{{ ($cashCard['numeric'] ?? false) ? number_format((int) $cashCard['value']) : 'L '.number_format((float) $cashCard['value'], 2) }}</p>
                        <p class="mt-2 text-xs text-slate-400">{{ $cashCard['note'] }}</p>
                    </article>
                @endforeach
                @if($cashSummary['last_closing'])
                    <article class="rounded-2xl border border-slate-200 border-l-4 border-l-violet-500 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-500">Último arqueo</p>
                        <p class="mt-2 text-2xl font-extrabold text-slate-800">{{ $cashSummary['last_closing']['type'] }} · #{{ $cashSummary['last_closing']['number'] }}</p>
                        <p class="mt-2 text-xs text-slate-400">Diferencia neta: L {{ number_format($cashSummary['last_closing']['total_difference'], 2) }}</p>
                    </article>
                @endif
            </div>

            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-bold text-slate-800">Arqueos de caja</h2>
                    <p class="mt-1 text-sm text-slate-500">Cierres X y Z registrados en el periodo seleccionado.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50"><tr>
                            @foreach(['Número', 'Tipo', 'Fecha', 'Efectivo contado', 'Diferencia neta'] as $heading)
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-slate-500">{{ $heading }}</th>
                            @endforeach
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($cashSummary['closings'] as $closing)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-semibold text-slate-800">#{{ $closing['number'] }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-700">Arqueo {{ $closing['type'] }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">{{ $closing['closed_at']?->setTimezone($report['period']['timezone'])->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ $closing['counted_cash'] === null ? '—' : 'L '.number_format($closing['counted_cash'], 2) }}</td>
                                    <td class="px-4 py-3 text-sm font-semibold {{ abs($closing['total_difference']) < 0.005 ? 'text-emerald-700' : 'text-amber-700' }}">L {{ number_format($closing['total_difference'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">No hay arqueos en este periodo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    @endif

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800">Cobros por forma de pago</h2>
            <p class="mb-6 text-sm text-slate-500">Pagos registrados en las facturas; incluye propinas cobradas.</p>
            @forelse($report['payments'] as $payment)
                <div class="report-chart-choice mb-5 rounded-lg p-2 transition-colors hover:bg-slate-50"
                     data-report-chart-item data-chart-group="payments" data-chart-key="{{ $payment['method'] }}"
                     data-chart-label="{{ $payment['method'] }}" data-chart-value="{{ number_format((float) $payment['amount'], 2, '.', ',') }}"
                     tabindex="0" role="button" aria-label="{{ $payment['method'] }}: L {{ number_format((float) $payment['amount'], 2) }}">
                    <div class="mb-2 flex justify-between gap-3 text-sm">
                        <span class="font-medium text-slate-700">{{ $payment['method'] }}</span>
                        <span class="font-bold text-slate-800">L {{ number_format($payment['amount'], 2) }}</span>
                    </div>
                    <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-sky-500" style="width: {{ min(100, ($payment['amount'] / $maxPayment) * 100) }}%"></div>
                    </div>
                </div>
            @empty
                <div class="flex h-40 items-center justify-center text-slate-400">No hay pagos registrados en este periodo.</div>
            @endforelse
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800">Distribución de impuestos</h2>
            <p class="mb-5 text-sm text-slate-500">Impuestos de facturas emitidas, agrupados por tasa configurada.</p>
            <div class="flex flex-col items-center gap-8 sm:flex-row sm:justify-center">
                <div class="relative h-56 w-56 shrink-0" role="img" aria-label="Distribución de impuestos por tasa">
                    <svg viewBox="0 0 200 200" class="h-full w-full -rotate-90 overflow-visible">
                        @if($taxSegments->isEmpty())
                            <circle cx="100" cy="100" r="{{ $donutRadius }}" fill="none" stroke="#e2e8f0" stroke-width="30" />
                        @endif
                        @foreach($taxSegments as $tax)
                            @php
                                $dashLength = ((float) $tax['tax'] / $taxTotalForChart) * $donutCircumference;
                                $gap = min(3, $dashLength * .08);
                                $visibleLength = max(0, $dashLength - $gap);
                            @endphp
                            <circle cx="100" cy="100" r="{{ $donutRadius }}" fill="none" stroke="{{ $tax['color'] }}" stroke-width="30"
                                    stroke-dasharray="{{ number_format($visibleLength, 3, '.', '') }} {{ number_format($donutCircumference - $visibleLength, 3, '.', '') }}"
                                    stroke-dashoffset="{{ number_format(-$donutOffset, 3, '.', '') }}"
                                    class="report-donut-segment" data-report-chart-item data-chart-group="taxes"
                                    data-chart-key="{{ $tax['rate'] }}" data-chart-label="{{ $tax['label'] }}"
                                    data-chart-value="{{ number_format((float) $tax['tax'], 2, '.', ',') }}"
                                    tabindex="0" role="button" aria-label="{{ $tax['label'] }}: L {{ number_format((float) $tax['tax'], 2) }}" />
                            @php $donutOffset += $dashLength; @endphp
                        @endforeach
                    </svg>
                    <div class="pointer-events-none absolute inset-10 flex items-center justify-center rounded-full bg-white text-center">
                        <div><div class="text-xs text-slate-400">Impuestos</div><div class="font-extrabold text-slate-800">L {{ number_format($report['summary']['total_tax'], 2) }}</div></div>
                    </div>
                </div>
                <div class="w-full space-y-3">
                    @forelse($report['taxes'] as $tax)
                        <div class="report-chart-choice flex cursor-pointer items-center justify-between gap-3 rounded-lg p-2 text-sm transition-colors hover:bg-slate-50"
                             data-report-chart-item data-chart-group="taxes" data-chart-key="{{ $tax['rate'] }}"
                             data-chart-label="{{ $tax['label'] }}" data-chart-value="{{ number_format((float) $tax['tax'], 2, '.', ',') }}"
                             tabindex="0" role="button" aria-label="{{ $tax['label'] }}: L {{ number_format((float) $tax['tax'], 2) }}">
                            <span class="flex min-w-0 items-center gap-2 text-slate-600"><span class="h-3 w-3 shrink-0 rounded-sm" style="background: {{ $tax['color'] }}"></span><span class="truncate">{{ $tax['label'] }}</span></span>
                            <span class="shrink-0 font-semibold text-slate-800">L {{ number_format($tax['tax'], 2) }}</span>
                        </div>
                    @empty
                        <p class="text-slate-400">No hay tasas configuradas.</p>
                    @endforelse
                </div>
            </div>
        </article>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-5">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Detalle de facturación original</h2>
                <p class="text-sm text-slate-500">Historial de facturas emitidas para el periodo seleccionado.</p>
            </div>
            <span class="rounded-full bg-green-50 px-3 py-1 text-sm font-semibold text-green-700">{{ number_format($report['summary']['invoice_count']) }} facturas</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        @foreach(['Factura', 'Fecha', 'Cliente', 'Subtotal', 'Impuestos', 'Propina', 'Total fiscal', 'Estado'] as $heading)
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-slate-500">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($invoicePage as $invoice)
                        @php
                            $payload = is_array($invoice->payload) ? $invoice->payload : [];
                            $client = is_array($payload['client'] ?? null) ? $payload['client'] : [];
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3 text-sm font-semibold text-slate-800">
                                <a href="{{ route('reports.billing.invoice', $invoice) }}" class="hover:text-orange-600 hover:underline">{{ $invoice->invoice_number }}</a>
                                @if($invoice->modified_at)
                                    <span class="ml-2 rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">Modificada</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-600">{{ $invoice->issued_at?->setTimezone($report['period']['timezone'])->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-sm text-slate-700">{{ $client['name'] ?? 'Consumidor final' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-700">L {{ number_format((float) ($payload['subtotal'] ?? 0), 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-700">L {{ number_format((float) ($payload['tax'] ?? 0), 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-700">L {{ number_format((float) ($payload['tip_amount'] ?? 0), 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm font-bold text-slate-900">L {{ number_format((float) ($payload['total'] ?? 0), 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3"><span class="rounded-full {{ $invoice->modified_at ? 'bg-amber-100 text-amber-800' : 'bg-green-50 text-green-700' }} px-3 py-1 text-xs font-semibold">{{ $invoice->modified_at ? 'Modificada' : 'Emitida' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">No hay facturas para las fechas seleccionadas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($invoicePage->hasPages())
            <div class="border-t border-slate-200 p-4">{{ $invoicePage->links() }}</div>
        @endif
    </section>
</div>

<div id="report-chart-tooltip" class="pointer-events-none fixed z-50 hidden rounded-lg bg-slate-900 px-3 py-2 text-xs text-white shadow-xl" role="status" aria-live="polite">
    <div id="report-chart-tooltip-label" class="font-semibold"></div>
    <div>L <span id="report-chart-tooltip-value"></span></div>
</div>

<style>
    [data-report-chart-item] { cursor: pointer; }
    [data-report-chart-item].report-chart-muted { opacity: .22; }
    [data-report-chart-item].report-chart-selected { opacity: 1; filter: drop-shadow(0 1px 3px rgb(15 23 42 / .35)); }
    .report-chart-point.report-chart-selected { stroke: #0f172a; stroke-width: 2.5; }
    .report-donut-segment { transition: stroke-width .15s ease, opacity .15s ease; }
    .report-donut-segment:hover, .report-donut-segment.report-chart-selected { stroke-width: 38; }
    .report-chart-choice.report-chart-selected { background: #eff6ff; outline: 1px solid #93c5fd; }
</style>

<script>
    (() => {
        const tooltip = document.getElementById('report-chart-tooltip');
        const label = document.getElementById('report-chart-tooltip-label');
        const value = document.getElementById('report-chart-tooltip-value');
        const targets = [...document.querySelectorAll('[data-report-chart-item]')];
        const selections = new Map();

        const placeTooltip = (x, y) => {
            tooltip.classList.remove('hidden');
            const bounds = tooltip.getBoundingClientRect();
            tooltip.style.left = `${Math.min(x + 14, window.innerWidth - bounds.width - 8)}px`;
            tooltip.style.top = `${Math.max(8, Math.min(y + 14, window.innerHeight - bounds.height - 8))}px`;
        };

        const showTooltip = (target, x, y) => {
            label.textContent = target.dataset.chartLabel || '';
            value.textContent = target.dataset.chartValue || '0.00';
            placeTooltip(x, y);
        };

        const toggleSelection = (target) => {
            const group = target.dataset.chartGroup;
            const key = target.dataset.chartKey;
            if (selections.get(group) === key) selections.delete(group);
            else selections.set(group, key);

            targets.filter((item) => item.dataset.chartGroup === group).forEach((item) => {
                const selectedKey = selections.get(group);
                item.classList.toggle('report-chart-selected', selectedKey === item.dataset.chartKey);
                item.classList.toggle('report-chart-muted', Boolean(selectedKey) && selectedKey !== item.dataset.chartKey);
            });
        };

        targets.forEach((target) => {
            target.addEventListener('pointerenter', (event) => showTooltip(target, event.clientX, event.clientY));
            target.addEventListener('pointermove', (event) => placeTooltip(event.clientX, event.clientY));
            target.addEventListener('pointerleave', () => tooltip.classList.add('hidden'));
            target.addEventListener('focus', () => {
                const box = target.getBoundingClientRect();
                showTooltip(target, box.left + box.width / 2, box.top + box.height / 2);
            });
            target.addEventListener('blur', () => tooltip.classList.add('hidden'));
            target.addEventListener('click', () => toggleSelection(target));
            target.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    toggleSelection(target);
                }
            });
        });
    })();
</script>
@endsection
