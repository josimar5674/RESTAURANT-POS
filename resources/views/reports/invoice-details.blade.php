@extends('layouts.app')

@section('title', 'Factura ' . $invoice->invoice_number)
@section('subtitle', 'Detalle e historial de cambios de la factura')

@section('content')
@php
    $payload = is_array($invoice->payload) ? $invoice->payload : [];
    $client = is_array($payload['client'] ?? null) ? $payload['client'] : [];
    $money = fn ($value) => 'L ' . number_format((float) $value, 2);
@endphp
<div class="mx-auto max-w-6xl space-y-6">
    <a href="{{ route('reports.billing') }}" class="text-sm font-semibold text-slate-600 hover:text-orange-600">← Volver al reporte</a>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">Factura</p>
                <h1 class="text-2xl font-bold text-slate-900">{{ $invoice->invoice_number }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $client['name'] ?? 'Consumidor final' }} · {{ $invoice->issued_at?->format('d/m/Y H:i') }}</p>
            </div>
            <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $invoice->modified_at ? 'bg-amber-100 text-amber-800' : 'bg-green-50 text-green-700' }}">
                {{ $invoice->modified_at ? 'Modificada' : 'Emitida' }}
            </span>
        </div>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach(['subtotal' => 'Subtotal', 'discount' => 'Descuentos', 'tax' => 'Impuestos', 'total' => 'Total fiscal'] as $key => $label)
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ $money($payload[$key] ?? 0) }}</p>
                </div>
            @endforeach
        </div>
        @if($invoice->modified_at)
            <p class="mt-4 text-sm text-slate-600">
                Última modificación: {{ $invoice->modified_at->format('d/m/Y H:i:s') }}
                · {{ $invoice->modifiedBy?->first_name }} {{ $invoice->modifiedBy?->last_name }}
            </p>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-slate-900">Detalle de productos</h2>
        <div class="mt-4 divide-y divide-slate-200">
            @forelse(($payload['items'] ?? []) as $item)
                <article class="py-3">
                    <div class="flex justify-between gap-3 font-semibold text-slate-900">
                        <span>
                            {{ $item['quantity'] ?? 1 }} × {{ $item['product_name'] ?? 'Producto' }}
                            @if(!empty($item['variant_name']) && str_replace('ú', 'u', mb_strtolower(trim($item['variant_name']))) !== 'unico')
                                · {{ $item['variant_name'] }}
                            @endif
                        </span>
                        <span>{{ $money($item['dish_amount'] ?? $item['total'] ?? 0) }}</span>
                    </div>
                    @foreach(($item['modifiers'] ?? []) as $modifier)
                        @continue(abs((float) ($modifier['amount'] ?? $modifier['price_adjustment'] ?? 0)) < 0.005)
                        <div class="mt-1 flex justify-between gap-3 text-sm text-slate-500">
                            <span>+ {{ preg_replace('/^(\d+\s*x\s*)?[^:]+:\s*/u', '$1', $modifier['name'] ?? 'Extra') }}</span>
                            @if(isset($modifier['amount']))
                                <span>{{ $money($modifier['amount']) }}</span>
                            @endif
                        </div>
                    @endforeach
                    @if(($item['discount'] ?? 0) > 0)
                        <p class="mt-1 text-sm text-amber-700">Descuento: - {{ $money($item['discount']) }}</p>
                    @endif
                    @if(collect($item['modifiers'] ?? [])->contains(fn ($m) => abs((float) ($m['amount'] ?? $m['price_adjustment'] ?? 0)) >= 0.005) || ($item['discount'] ?? 0) > 0)
                        <div class="mt-1 flex justify-between gap-3 text-sm font-semibold">
                            <span>Total</span><span>{{ $money($item['total'] ?? 0) }}</span>
                        </div>
                    @endif
                </article>
            @empty
                <p class="py-3 text-sm text-slate-500">Sin detalle de productos guardado.</p>
            @endforelse
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-slate-900">Historial de reaperturas y cambios</h2>
        <div class="mt-5 space-y-4">
            @forelse($invoice->revisions as $revision)
                <article class="rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold text-slate-900">{{ $revision->event_type === 'reopened' ? 'Cuenta reabierta' : 'Factura modificada' }}</h3>
                        <span class="text-sm text-slate-500">{{ $revision->created_at?->format('d/m/Y H:i:s') }}</span>
                    </div>
                    <p class="mt-1 text-sm text-slate-600">Usuario: {{ trim(($revision->user?->first_name ?? 'Usuario') . ' ' . ($revision->user?->last_name ?? '')) }}</p>
                    @if($revision->reason)
                        <p class="mt-2 text-sm text-slate-700">Motivo: {{ $revision->reason }}</p>
                    @endif
                    @if($revision->event_type === 'reopened' && is_array($revision->previous_payments) && count($revision->previous_payments))
                        <div class="mt-3 rounded-lg bg-slate-50 p-3">
                            <p class="mb-2 text-sm font-semibold text-slate-700">Pagos anteriores archivados</p>
                            <ul class="space-y-1 text-sm text-slate-600">
                                @foreach($revision->previous_payments as $payment)
                                    <li>{{ $payment['method'] ?? 'Método' }} · {{ $money($payment['amount'] ?? 0) }} · {{ $payment['paid_at'] ?? 'Fecha no disponible' }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if($revision->event_type === 'modified' && is_array($revision->changes) && count($revision->changes))
                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th class="px-3 py-2">Campo</th><th class="px-3 py-2">Antes</th><th class="px-3 py-2">Después</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($revision->changes as $field => $change)
                                        <tr>
                                            <td class="px-3 py-2 font-medium">{{ str_replace('.', ' › ', $field) }}</td>
                                            <td class="px-3 py-2">{{ is_scalar($change['antes'] ?? null) ? ($change['antes'] ?? '—') : json_encode($change['antes'] ?? null, JSON_UNESCAPED_UNICODE) }}</td>
                                            <td class="px-3 py-2">{{ is_scalar($change['despues'] ?? null) ? ($change['despues'] ?? '—') : json_encode($change['despues'] ?? null, JSON_UNESCAPED_UNICODE) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @elseif($revision->event_type === 'modified')
                        <p class="mt-3 text-sm text-slate-500">Se volvió a emitir con el mismo contenido.</p>
                    @endif
                </article>
            @empty
                <p class="text-sm text-slate-500">Esta factura todavía no tiene reaperturas ni modificaciones.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
