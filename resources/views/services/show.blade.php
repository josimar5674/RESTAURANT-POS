@extends('layouts.app')

@section('title', 'Detalle de llamada API')
@section('subtitle', 'Diagnóstico técnico del servicio')

@section('content')
@php
    $statusClass = $transaction->status_code >= 500 ? 'bg-rose-50 text-rose-700' : ($transaction->status_code >= 400 ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700');
    $resultLabel = ['success' => 'Correcta', 'client_error' => 'Error del cliente', 'server_error' => 'Error del servidor', 'redirect' => 'Redirección'][$transaction->result] ?? $transaction->result;
@endphp
<div class="mx-auto max-w-5xl space-y-6">
    <a href="{{ route('services.index', request()->query()) }}" class="text-sm font-semibold text-slate-600 hover:text-amber-700">← Volver al monitor</a>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div><p class="font-mono text-sm font-semibold text-sky-700">{{ $transaction->http_method }} {{ $transaction->endpoint }}</p><h2 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $resultLabel }}</h2><p class="mt-1 text-sm text-slate-500">{{ $transaction->created_at?->setTimezone(config('app.business_timezone', 'America/Tegucigalpa'))->format('d/m/Y H:i:s T') }}</p></div>
            <span class="rounded-xl px-4 py-2 font-mono text-lg font-bold {{ $statusClass }}">HTTP {{ $transaction->status_code }}</span>
        </div>
        <dl class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach(['Duración' => number_format($transaction->duration_ms).' ms', 'Usuario' => trim(($transaction->user?->first_name ?? '').' '.($transaction->user?->last_name ?? '')) ?: 'Anónimo / no autenticado', 'Nombre de ruta' => $transaction->route_name ?: '—', 'Trace ID' => $transaction->trace_id] as $label => $value)
                <div class="rounded-xl bg-slate-50 p-4"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt><dd class="mt-1 break-all text-sm font-semibold text-slate-800">{{ $value }}</dd></div>
            @endforeach
        </dl>
        @if($transaction->action)<p class="mt-4 break-all rounded-lg bg-slate-900 px-4 py-3 font-mono text-xs text-slate-100">{{ $transaction->action }}</p>@endif
    </section>

    <section class="grid gap-6 lg:grid-cols-2">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-lg font-bold text-slate-900">Solicitud</h3><p class="mt-1 text-sm text-slate-500">Se guardan nombres de campos y parámetros numéricos de ruta; no valores de formulario.</p>
            @if(count($transaction->route_params ?? []))
                <dl class="mt-4 space-y-2">@foreach($transaction->route_params as $name => $value)<div class="flex justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2 text-sm"><dt class="font-mono text-slate-500">{{ $name }}</dt><dd class="font-semibold text-slate-800">{{ $value }}</dd></div>@endforeach</dl>
            @endif
            <div class="mt-4 flex flex-wrap gap-2">
                @forelse($transaction->request_fields ?? [] as $field)<span class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 font-mono text-xs text-slate-700">{{ $field }}</span>@empty<span class="text-sm text-slate-400">Sin campos de solicitud.</span>@endforelse
            </div>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-lg font-bold text-slate-900">Respuesta</h3><p class="mt-1 text-sm text-slate-500">Estructura devuelta por el servicio; no se guarda el contenido completo.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                @forelse($transaction->response_fields ?? [] as $field)<span class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 font-mono text-xs text-slate-700">{{ $field }}</span>@empty<span class="text-sm text-slate-400">La respuesta no contenía campos JSON.</span>@endforelse
            </div>
            @if($transaction->summary)<div class="mt-5 rounded-xl {{ $transaction->status_code >= 400 ? 'bg-rose-50 text-rose-900' : 'bg-emerald-50 text-emerald-900' }} p-4"><p class="text-xs font-bold uppercase tracking-wide opacity-70">Mensaje / resumen</p><p class="mt-1 break-words text-sm">{{ $transaction->summary }}</p></div>@endif
            @if($transaction->exception_class)<div class="mt-4 rounded-xl bg-rose-50 p-4"><p class="text-xs font-bold uppercase tracking-wide text-rose-700">Excepción</p><p class="mt-1 break-all font-mono text-xs text-rose-900">{{ $transaction->exception_class }}</p></div>@endif
        </article>
    </section>

    <p class="rounded-xl border border-sky-100 bg-sky-50 p-4 text-sm text-sky-900">Los valores del cuerpo, contraseñas, PIN, tokens y contenido completo de respuestas no se almacenan. Los parámetros numéricos de ruta se guardan para identificar el recurso consultado. Para correlacionar con registros del servidor, usa el Trace ID: <span class="font-mono font-bold">{{ $transaction->trace_id }}</span>.</p>
</div>
@endsection
