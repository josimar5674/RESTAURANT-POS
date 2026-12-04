@extends('layouts.app')

@section('title', 'Clientes')
@section('subtitle', 'Administra tus clientes y sus datos fiscales')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-800">Clientes</h2>
            <p class="text-sm text-slate-500">Busca por nombre, identidad, RTN o correo.</p>
        </div>
        @can('clients.create')
            <a href="{{ route('clients.create') }}" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">+ Nuevo cliente</a>
        @endcan
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <label for="client-search" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500">Buscar clientes</label>
        <input id="client-search" type="search" placeholder="Escribe un nombre, identidad, RTN o correo..." class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200">
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-5 py-4 text-xs font-semibold uppercase text-slate-500">Nombre</th>
                        <th class="px-5 py-4 text-xs font-semibold uppercase text-slate-500">Documento</th>
                        <th class="px-5 py-4 text-xs font-semibold uppercase text-slate-500">RTN</th>
                        <th class="px-5 py-4 text-xs font-semibold uppercase text-slate-500">Correo</th>
                        <th class="px-5 py-4 text-xs font-semibold uppercase text-slate-500">Condición</th>
                        <th class="px-5 py-4 text-right text-xs font-semibold uppercase text-slate-500">Acciones</th>
                    </tr>
                </thead>
                <tbody id="clients-table" class="divide-y divide-slate-100">
                    @forelse($clients as $client)
                        <tr class="client-row hover:bg-slate-50" data-search="{{ mb_strtolower(implode(' ', array_filter([$client->name, $client->identity, $client->rtn, $client->email, $client->document_type]))) }}">
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ $client->name }}</td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $client->identity ?: '—' }} <span class="text-slate-400">{{ $client->document_type ? '· '.str_replace('_', ' ', ucfirst($client->document_type)) : '' }}</span></td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $client->rtn ?: '—' }}</td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $client->email ?: '—' }}</td>
                            <td class="px-5 py-4">
                                @if($client->tax_exempt)
                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Exento de impuestos</span>
                                @else
                                    <span class="text-sm text-slate-500">General</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                @can('clients.edit') <a class="text-sm font-semibold text-blue-700 hover:underline" href="{{ route('clients.edit', $client) }}">Editar</a> @endcan
                                @can('clients.delete')
                                    <form class="ml-3 inline" method="POST" action="{{ route('clients.destroy', $client) }}" onsubmit="return confirm('¿Eliminar este cliente?')">
                                        @csrf @method('DELETE')
                                        <button class="text-sm font-semibold text-red-600 hover:underline">Eliminar</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr id="no-clients"><td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500">Aún no hay clientes registrados.</td></tr>
                    @endforelse
                    <tr id="no-search-results" class="hidden"><td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500">No se encontraron clientes.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
    const clientSearch = document.getElementById('client-search');
    clientSearch?.addEventListener('input', () => {
        const term = clientSearch.value.trim().toLocaleLowerCase();
        const rows = [...document.querySelectorAll('.client-row')];
        let visible = 0;
        rows.forEach(row => {
            const matches = row.dataset.search.includes(term);
            row.classList.toggle('hidden', !matches);
            if (matches) visible++;
        });
        document.getElementById('no-search-results')?.classList.toggle('hidden', visible > 0 || rows.length === 0);
    });
</script>
@endsection
