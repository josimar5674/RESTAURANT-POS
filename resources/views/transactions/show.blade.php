@extends('layouts.app')

@section('title', 'Detalle de venta')
@section('subtitle', 'Productos, pagos, facturación y caja')

@section('content')
@php
    $invoicePayload = is_array($account->invoice?->payload) ? $account->invoice->payload : [];
    $money = fn ($value) => 'L '.number_format((float) $value, 2);
    $paid = (float) $account->payments->sum('amount');
    $grandTotal = (float) $account->total + (float) $account->tip_amount;
    $result = $account->status === 'paid' && $paid + 0.009 >= $grandTotal ? 'Pago completo' : ($paid > 0 ? 'Pago parcial' : 'Sin pagos');
@endphp
<div class="mx-auto max-w-6xl space-y-6">
    <a href="{{ route('transactions.index', request()->query()) }}" class="text-sm font-semibold text-slate-600 hover:text-amber-700">← Volver a ventas</a>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-amber-700">{{ $account->invoice?->invoice_number ?? 'Cuenta #'.$account->id }}</p>
                <h2 class="mt-1 text-2xl font-extrabold text-slate-900">{{ $account->table?->name ?? 'Venta sin mesa' }}{{ $account->table?->area?->name ? ' · '.$account->table->area->name : '' }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $account->paid_at?->format('d/m/Y H:i:s') ?? $account->created_at?->format('d/m/Y H:i:s') }} · Atendió {{ trim(($account->user?->first_name ?? '').' '.($account->user?->last_name ?? '')) ?: 'Usuario no disponible' }}</p>
            </div>
            <span class="rounded-full px-4 py-2 text-sm font-bold {{ $account->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $result }}</span>
        </div>
        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach(['Subtotal' => $account->subtotal, 'Descuentos' => $account->discount, 'Impuestos' => $account->tax, 'Propina' => $account->tip_amount, 'Total de la cuenta' => $grandTotal] as $label => $value)
                <div class="rounded-xl bg-slate-50 p-4"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p><p class="mt-1 text-lg font-bold text-slate-900">{{ $money($value) }}</p></div>
            @endforeach
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5"><h3 class="text-lg font-bold text-slate-900">Productos de la venta</h3></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Producto</th><th class="px-5 py-3">Cantidad</th><th class="px-5 py-3">Precio unitario</th><th class="px-5 py-3">Total</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @php $items = $account->orders->flatMap(fn ($order) => $order->items); @endphp
                    @forelse($items as $item)
                        <tr><td class="px-5 py-4"><span class="font-semibold text-slate-800">{{ $item->product_name }}</span>@if($item->variant_name)<span class="text-slate-500"> · {{ $item->variant_name }}</span>@endif
                            @foreach($item->modifiers as $modifier)<span class="mt-1 block text-xs text-slate-500">+ {{ $modifier->modifier_name ?? 'Modificador' }}@if(isset($modifier->price_adjustment)) ({{ $money($modifier->price_adjustment) }}) @endif</span>@endforeach
                            @if($item->notes)<span class="mt-1 block text-xs italic text-slate-500">Nota: {{ $item->notes }}</span>@endif
                        </td><td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td><td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $money($item->unit_price) }}</td><td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">{{ $money($item->total) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-400">No hay productos asociados a esta cuenta.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="grid gap-6 lg:grid-cols-2">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-lg font-bold text-slate-900">Pagos registrados</h3>
            <p class="mt-1 text-sm text-slate-500">Pagado {{ $money($paid) }} de {{ $money($grandTotal) }} · Saldo {{ $money(max(0, $grandTotal - $paid)) }}</p>
            <div class="mt-4 space-y-3">
                @forelse($account->payments->sortBy('paid_at') as $payment)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap justify-between gap-2"><span class="font-semibold text-slate-900">{{ $payment->method }}</span><span class="font-bold text-slate-900">{{ $money($payment->amount) }}</span></div>
                        <p class="mt-1 text-xs text-slate-500">{{ $payment->paid_at?->format('d/m/Y H:i:s') ?? $payment->created_at?->format('d/m/Y H:i:s') }} · {{ trim(($payment->user?->first_name ?? '').' '.($payment->user?->last_name ?? '')) ?: 'Usuario no disponible' }}</p>
                        @if($payment->foreign_amount)<p class="mt-1 text-sm text-slate-600">{{ $payment->currency_code ?? 'USD' }} {{ number_format((float) $payment->foreign_amount, 4) }} · tasa {{ number_format((float) $payment->exchange_rate, 4) }}</p>@endif
                        @if($payment->reference)<p class="mt-1 text-sm text-slate-600">Referencia: {{ $payment->reference }}</p>@endif
                        @if($payment->notes)<p class="mt-1 text-sm text-slate-600">{{ $payment->notes }}</p>@endif
                        @if($payment->cashRegisterSession)<p class="mt-1 text-xs text-slate-500">Caja {{ $payment->cashRegisterSession->register_name }} · sesión #{{ $payment->cashRegisterSession->number }}</p>@endif
                    </div>
                @empty
                    <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">No hay pagos registrados.</p>
                @endforelse
            </div>
        </article>

        <article class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-lg font-bold text-slate-900">Factura</h3>
                @if($account->invoice)
                    <p class="mt-2 text-sm text-slate-600">{{ $account->invoice->invoice_number }} · Emitida {{ $account->invoice->issued_at?->format('d/m/Y H:i:s') }}</p>
                    <div class="mt-3 grid grid-cols-2 gap-3 text-sm"><div class="rounded-lg bg-slate-50 p-3"><span class="text-slate-500">Cliente</span><p class="font-semibold">{{ data_get($invoicePayload, 'client.name', $account->client?->name ?? 'Consumidor final') }}</p></div><div class="rounded-lg bg-slate-50 p-3"><span class="text-slate-500">Estado</span><p class="font-semibold {{ $account->invoice->modified_at ? 'text-amber-700' : 'text-emerald-700' }}">{{ $account->invoice->modified_at ? 'Modificada' : 'Emitida' }}</p></div></div>
                    @if($account->invoice->modified_at)<p class="mt-3 text-xs text-slate-500">Último cambio {{ $account->invoice->modified_at->format('d/m/Y H:i:s') }} · {{ $account->invoice->revisions->count() }} evento(s) en historial</p>@endif
                    <a href="{{ route('reports.billing.invoice', $account->invoice) }}" class="mt-4 inline-flex text-sm font-semibold text-amber-700 hover:text-amber-800">Ver factura e historial →</a>
                @else
                    <p class="mt-2 text-sm text-slate-500">Esta cuenta todavía no tiene factura emitida.</p>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-lg font-bold text-slate-900">Descuentos aplicados</h3>
                <div class="mt-3 space-y-2">
                    @forelse($account->discounts as $discount)
                        <div class="flex justify-between gap-3 rounded-lg bg-slate-50 p-3 text-sm"><span class="text-slate-700">{{ $discount->name }}</span><span class="font-semibold text-slate-900">− {{ $money($discount->amount) }}</span></div>
                    @empty
                        <p class="text-sm text-slate-500">No se aplicaron descuentos.</p>
                    @endforelse
                </div>
            </section>
        </article>
    </section>
</div>
@endsection
