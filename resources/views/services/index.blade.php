@extends('layouts.app')

@section('title', 'Monitor de servicios API')
@section('subtitle', 'Actividad técnica, resultados HTTP, errores y tiempos de respuesta')

@section('content')
<div class="space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('services.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6 xl:items-end">
            <label class="text-sm font-medium text-slate-600">Desde<input type="date" name="from" value="{{ $dateFrom }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-500 focus:ring-amber-500"></label>
            <label class="text-sm font-medium text-slate-600">Hasta<input type="date" name="to" value="{{ $dateTo }}" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-500 focus:ring-amber-500"></label>
            <label class="text-sm font-medium text-slate-600">Resultado
                <select name="result" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    @foreach(['all' => 'Todos', 'success' => 'Correctas', 'client_error' => 'Errores 4xx', 'server_error' => 'Errores 5xx', 'redirect' => 'Redirecciones'] as $value => $label)<option value="{{ $value }}" @selected(($result ?: 'all') === $value)>{{ $label }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-slate-600">Método
                <select name="method" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    @foreach(['all', 'GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $value)<option value="{{ $value }}" @selected(($method ?: 'all') === $value)>{{ $value === 'all' ? 'Todos' : $value }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-slate-600 sm:col-span-2 xl:col-span-1">Ruta o trace ID<input type="search" name="q" value="{{ $search }}" placeholder="/api/orders…" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-500 focus:ring-amber-500"></label>
            <button class="rounded-lg bg-slate-900 px-5 py-2.5 font-semibold text-white transition hover:bg-slate-700">Filtrar</button>
        </form>
        @if($errors->any())<p class="mt-3 text-sm font-medium text-red-600">{{ $errors->first() }}</p>@endif
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Llamadas API', number_format($summary['calls']), 'En el periodo'],
            ['Respuestas con error', number_format($summary['failures']), $summary['error_rate'].'% de las llamadas'],
            ['Tiempo promedio', $summary['average_ms'].' ms', 'Desde que inicia hasta que responde'],
            ['Respuesta más lenta', $summary['slowest_ms'].' ms', 'En el periodo'],
        ] as [$label, $value, $note])
            <article class="rounded-2xl border border-slate-200 border-l-4 {{ $label === 'Respuestas con error' && $summary['failures'] ? 'border-l-rose-500' : 'border-l-sky-500' }} bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $value }}</p><p class="mt-2 text-xs text-slate-400">{{ $note }}</p></article>
        @endforeach
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-5"><div><h2 class="text-lg font-bold text-slate-900">Llamadas recientes</h2><p class="text-sm text-slate-500">Abre una llamada para ver metadatos y resultado técnico.</p></div><span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-600">{{ $transactions->total() }} registros</span></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50"><tr>@foreach(['Hora', 'Método y servicio', 'HTTP', 'Duración', 'Usuario', 'Resultado'] as $heading)<th class="whitespace-nowrap px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-slate-500">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($transactions as $transaction)
                            @php $badge = match($transaction->result) { 'success' => 'bg-emerald-50 text-emerald-700', 'client_error' => 'bg-amber-50 text-amber-800', 'server_error' => 'bg-rose-50 text-rose-700', default => 'bg-slate-100 text-slate-600' }; @endphp
                            <tr class="transition hover:bg-slate-50">
                                <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">{{ $transaction->created_at?->setTimezone(config('app.business_timezone', 'America/Tegucigalpa'))->format('d/m H:i:s') }}</td>
                                <td class="max-w-sm px-4 py-4"><a href="{{ route('services.show', $transaction) }}" class="font-mono text-sm font-semibold text-slate-900 hover:text-amber-700">{{ $transaction->http_method }} {{ $transaction->endpoint }}</a><div class="mt-1 truncate text-xs text-slate-400">{{ $transaction->route_name ?: $transaction->action ?: 'Ruta sin nombre' }}</div></td>
                                <td class="whitespace-nowrap px-4 py-4"><span class="rounded-lg px-2.5 py-1 font-mono text-xs font-bold {{ $transaction->status_code >= 500 ? 'bg-rose-50 text-rose-700' : ($transaction->status_code >= 400 ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700') }}">{{ $transaction->status_code }}</span></td>
                                <td class="whitespace-nowrap px-4 py-4 text-sm {{ $transaction->duration_ms >= 1500 ? 'font-bold text-rose-700' : 'text-slate-600' }}">{{ number_format($transaction->duration_ms) }} ms</td>
                                <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">{{ trim(($transaction->user?->first_name ?? '').' '.($transaction->user?->last_name ?? '')) ?: 'Anónimo / no autenticado' }}</td>
                                <td class="whitespace-nowrap px-4 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">{{ ['success' => 'Correcta', 'client_error' => 'Cliente 4xx', 'server_error' => 'Servidor 5xx', 'redirect' => 'Redirección'][$transaction->result] ?? $transaction->result }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-14 text-center"><p class="font-semibold text-slate-700">No hay llamadas registradas en este periodo.</p><p class="mt-1 text-sm text-slate-500">Las llamadas a la API empezarán a aparecer aquí después de aplicar la migración y usar la app o los servicios.</p></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())<div class="border-t border-slate-200 p-4">{{ $transactions->links() }}</div>@endif
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Servicios más usados</h2><p class="mb-4 text-sm text-slate-500">Agrupados por ruta API.</p>
            <div class="space-y-3">
                @forelse($topEndpoints as $endpoint)
                    <div class="rounded-xl bg-slate-50 p-3"><div class="break-all font-mono text-xs font-semibold text-slate-800">{{ $endpoint->endpoint }}</div><div class="mt-2 flex justify-between gap-2 text-xs text-slate-500"><span>{{ $endpoint->calls }} llamadas · {{ $endpoint->average_ms }} ms prom.</span><span class="{{ $endpoint->failures ? 'font-semibold text-rose-700' : 'text-emerald-700' }}">{{ $endpoint->failures }} errores</span></div></div>
                @empty
                    <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Todavía no hay actividad API para agrupar.</p>
                @endforelse
            </div>
        </article>
    </section>

    <p class="text-xs text-slate-400">Se guardan metadatos de diagnóstico; no se almacenan valores enviados ni contenido de respuestas. Cada respuesta incluye un ID de seguimiento para correlacionarla.</p>
</div>
@endsection
