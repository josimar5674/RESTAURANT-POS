@extends('layouts.app')

@section('title', 'Resumen del restaurante')
@section('subtitle', now()->locale('es')->translatedFormat('l, j \\d\\e F'))

@section('content')
<div class="space-y-7">
    <section class="overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-amber-900 p-7 text-white shadow-sm">
        <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-amber-200">Tres Puntos Café</p>
                <h2 class="mt-1 text-2xl font-semibold">¡Hola, {{ auth()->user()?->first_name ?? 'bienvenido' }}!</h2>
                <p class="mt-2 text-sm text-slate-300">Aquí tienes lo más importante de la operación.</p>
            </div>
            @can('tables.edit')<a href="{{ route('restaurant.editor') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-400 px-5 py-3 text-sm font-semibold text-slate-950 shadow transition hover:bg-amber-300">＋ Abrir mesas</a>@endcan
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @can('reports.view')
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between"><p class="text-sm font-medium text-slate-500">Ventas de hoy</p><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 font-semibold text-emerald-700">L</span></div>
            <p class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">L {{ number_format((float) $salesToday, 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">Facturas pagadas hoy</p>
        </article>
        @endcan
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between"><p class="text-sm font-medium text-slate-500">Órdenes activas</p><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50">📋</span></div>
            <p class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">{{ $activeOrders }}</p><p class="mt-1 text-xs text-slate-500">Pendientes de atención o cierre</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between"><p class="text-sm font-medium text-slate-500">Mesas ocupadas</p><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50">🍽️</span></div>
            <p class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">{{ $occupiedTables }}</p><p class="mt-1 text-xs text-slate-500">Con órdenes abiertas</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between"><p class="text-sm font-medium text-slate-500">Cuentas por cobrar</p><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50">🧾</span></div>
            <p class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">{{ $openAccounts }}</p><p class="mt-1 text-xs text-slate-500">Cuentas que siguen abiertas</p>
        </article>
    </section>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        @can('reports.view')
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm xl:col-span-2">
            <div class="flex items-start justify-between gap-4"><div><h3 class="font-semibold text-slate-900">Ventas de los últimos 7 días</h3><p class="mt-1 text-sm text-slate-500">Cuentas pagadas por día</p></div><span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600">Lempiras</span></div>
            <div class="mt-7 grid h-44 grid-cols-7 items-end gap-3 sm:gap-5">
                @foreach ($weeklySales as $day)
                    @php($height = $day['total'] > 0 ? max(8, (int) round(($day['total'] / $weeklyPeak) * 100)) : 3)
                    <div class="flex h-full flex-col items-center justify-end gap-2"><span class="hidden text-center text-[10px] text-slate-500 sm:block">{{ $day['total'] > 0 ? number_format($day['total'], 0) : '—' }}</span><div class="w-full rounded-t-lg bg-amber-400 transition hover:bg-amber-500" style="height: {{ $height }}%" title="{{ $day['date']->format('d/m') }}: L {{ number_format($day['total'], 2) }}"></div><span class="text-xs font-medium capitalize text-slate-500">{{ $day['label'] }}</span></div>
                @endforeach
            </div>
        </article>
        @endcan
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="font-semibold text-slate-900">Accesos rápidos</h3><p class="mt-1 text-sm text-slate-500">Tareas frecuentes</p>
            <div class="mt-5 space-y-3">
                @can('tables.edit')<a href="{{ route('restaurant.editor') }}" class="flex items-center justify-between rounded-xl border border-slate-200 p-3 text-sm font-medium text-slate-700 transition hover:border-amber-300 hover:bg-amber-50"><span>Administrar mesas</span><span class="text-slate-400">→</span></a>@endcan
                @can('products.view')<a href="{{ route('products.index') }}" class="flex items-center justify-between rounded-xl border border-slate-200 p-3 text-sm font-medium text-slate-700 transition hover:border-amber-300 hover:bg-amber-50"><span>Ver productos <span class="text-xs text-slate-400">({{ $activeProducts }})</span></span><span class="text-slate-400">→</span></a>@endcan
                @can('reports.view')<a href="{{ route('reports.billing') }}" class="flex items-center justify-between rounded-xl border border-slate-200 p-3 text-sm font-medium text-slate-700 transition hover:border-amber-300 hover:bg-amber-50"><span>Consultar facturación</span><span class="text-slate-400">→</span></a>@endcan
                @can('clients.view')<a href="{{ route('clients.index') }}" class="flex items-center justify-between rounded-xl border border-slate-200 p-3 text-sm font-medium text-slate-700 transition hover:border-amber-300 hover:bg-amber-50"><span>Clientes nuevos hoy</span><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $clientsToday }}</span></a>@endcan
            </div>
        </article>
    </section>

    @can('reports.view')
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5"><div><h3 class="font-semibold text-slate-900">Facturas recientes</h3><p class="mt-1 text-sm text-slate-500">Últimos documentos emitidos</p></div>@can('reports.view')<a href="{{ route('reports.billing') }}" class="text-sm font-medium text-amber-700 hover:text-amber-800">Ver reporte →</a>@endcan</div>
        @if ($recentInvoices->isEmpty())
            <div class="px-6 py-10 text-center"><p class="font-medium text-slate-700">Todavía no hay facturas emitidas</p><p class="mt-1 text-sm text-slate-500">Cuando se cierre una cuenta, aparecerá aquí.</p></div>
        @else
            <div class="overflow-x-auto"><table class="w-full min-w-[600px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-6 py-3 font-medium">Factura</th><th class="px-6 py-3 font-medium">Mesa</th><th class="px-6 py-3 font-medium">Fecha</th><th class="px-6 py-3 text-right font-medium">Total</th></tr></thead>
                <tbody class="divide-y divide-slate-100">@foreach ($recentInvoices as $invoice)<tr class="hover:bg-slate-50/70"><td class="px-6 py-4 font-medium text-slate-800">{{ $invoice->invoice_number }}</td><td class="px-6 py-4 text-slate-600">{{ $invoice->checkoutAccount?->table?->name ?? '—' }}</td><td class="px-6 py-4 text-slate-600">{{ $invoice->issued_at?->format('d/m/Y H:i') ?? '—' }}</td><td class="px-6 py-4 text-right font-semibold text-slate-800">L {{ number_format((float) ($invoice->checkoutAccount?->total ?? 0), 2) }}</td></tr>@endforeach</tbody>
            </table></div>
        @endif
    </section>
    @endcan
</div>
@endsection
