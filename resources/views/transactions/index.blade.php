@extends('layouts.app')

@section('title', 'Ventas y transacciones')
@section('subtitle', 'Consulta el resultado de cada venta, sus pagos y su factura')

@section('content')
<div class="space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('transactions.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5 xl:items-end">
            <label class="text-sm font-medium text-slate-600">Desde
                <input type="date" name="from" value="{{ $dateFrom }}" class="mt-1 block w-full rounded-lg border-slate-300 text-slate-800 shadow-sm focus:border-amber-500 focus:ring-amber-500">
            </label>
            <label class="text-sm font-medium text-slate-600">Hasta
                <input type="date" name="to" value="{{ $dateTo }}" class="mt-1 block w-full rounded-lg border-slate-300 text-slate-800 shadow-sm focus:border-amber-500 focus:ring-amber-500">
            </label>
            <label class="text-sm font-medium text-slate-600">Estado
                <select name="status" class="mt-1 block w-full rounded-lg border-slate-300 text-slate-800 shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="all" @selected($status === '' || $status === 'all')>Todos</option>
                    <option value="paid" @selected($status === 'paid')>Pagadas</option>
                    <option value="open" @selected($status === 'open')>Abiertas / pendientes</option>
                </select>
            </label>
            <label class="text-sm font-medium text-slate-600 sm:col-span-2 xl:col-span-1">Buscar
                <input type="search" name="q" value="{{ $search }}" placeholder="Factura, mesa, referencia…" class="mt-1 block w-full rounded-lg border-slate-300 text-slate-800 shadow-sm focus:border-amber-500 focus:ring-amber-500">
            </label>
            <button class="rounded-lg bg-slate-900 px-5 py-2.5 font-semibold text-white transition hover:bg-slate-700">Consultar</button>
        </form>
        @if($errors->any())<p class="mt-3 text-sm font-medium text-red-600">{{ $errors->first() }}</p>@endif
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Ventas pagadas', number_format($summary['sales']), 'En el periodo seleccionado'],
            ['Total vendido', 'L '.number_format($summary['total'], 2), 'Suma de las cuentas pagadas'],
            ['Propinas', 'L '.number_format($summary['tips'], 2), 'Registradas en esas ventas'],
            ['Cuentas abiertas', number_format($summary['open']), 'Pendientes en este momento'],
        ] as [$label, $value, $note])
            <article class="rounded-2xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $value }}</p><p class="mt-2 text-xs text-slate-400">{{ $note }}</p>
            </article>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-5">
            <div><h2 class="text-lg font-bold text-slate-900">Historial de ventas</h2><p class="text-sm text-slate-500">Abre una fila para revisar productos, pagos, factura y caja.</p></div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-600">{{ $accounts->total() }} registros</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr>
                    @foreach(['Fecha', 'Factura / cuenta', 'Mesa', 'Atendió', 'Pagado / total', 'Estado', 'Resultado'] as $heading)
                        <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-slate-500">{{ $heading }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($accounts as $account)
                        @php
                            $paid = (float) $account->payments->sum('amount');
                            $stamp = $account->paid_at ?? $account->created_at;
                            $isPaid = $account->status === 'paid';
                        @endphp
                        <tr class="transition hover:bg-amber-50/40">
                            <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">{{ $stamp?->setTimezone($timezone)->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="px-4 py-4"><a href="{{ route('transactions.show', $account) }}" class="font-semibold text-slate-900 hover:text-amber-700">{{ $account->invoice?->invoice_number ?? ($account->name ?: 'Cuenta #'.$account->id) }}</a><div class="mt-1 text-xs text-slate-400">ID {{ $account->id }} · {{ $account->payments->count() }} pago(s)</div></td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{{ $account->table?->name ?? 'Sin mesa' }}<div class="text-xs text-slate-400">{{ $account->table?->area?->name ?? '' }}</div></td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{{ trim(($account->user?->first_name ?? '').' '.($account->user?->last_name ?? '')) ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm"><span class="font-bold text-slate-900">L {{ number_format($paid, 2) }}</span><span class="text-slate-400"> / L {{ number_format((float) $account->total + (float) $account->tip_amount, 2) }}</span></td>
                            <td class="whitespace-nowrap px-4 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $isPaid ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $isPaid ? 'Pagada' : 'Pendiente' }}</span></td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm">@if($isPaid && $paid + 0.009 >= (float) $account->total + (float) $account->tip_amount)<span class="font-semibold text-emerald-700">Completa</span>@elseif($paid > 0)<span class="font-semibold text-amber-700">Parcial · falta L {{ number_format(max(0, (float) $account->total + (float) $account->tip_amount - $paid), 2) }}</span>@else<span class="text-slate-400">Sin pagos</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-14 text-center text-slate-400">No se encontraron ventas o cuentas para esos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($accounts->hasPages())<div class="border-t border-slate-200 p-4">{{ $accounts->links() }}</div>@endif
    </section>
</div>
@endsection
