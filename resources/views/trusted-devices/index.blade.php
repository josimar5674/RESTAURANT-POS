@extends('layouts.app')

@section('title', 'Dispositivos de confianza')
@section('subtitle', 'Consulta los dispositivos autorizados y revoca su acceso.')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="mb-5">
            <h2 class="text-lg font-bold text-slate-800">Dispositivos registrados</h2>
            <p class="mt-1 text-sm text-slate-500">
                El último usuario corresponde al PIN que inició sesión más recientemente en cada dispositivo.
            </p>
        </div>

        @if ($devices->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                <p class="font-semibold text-slate-700">Todavía no hay dispositivos registrados</p>
                <p class="mt-1 text-sm text-slate-500">Los dispositivos aparecerán aquí después de ser autorizados.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-4 py-3 font-semibold">Dispositivo</th>
                            <th class="px-4 py-3 font-semibold">Registrado por</th>
                            <th class="px-4 py-3 font-semibold">Último usuario</th>
                            <th class="px-4 py-3 font-semibold">Último PIN</th>
                            <th class="px-4 py-3 font-semibold">Última actividad</th>
                            <th class="px-4 py-3 font-semibold">Estado</th>
                            <th class="px-4 py-3 text-right font-semibold">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($devices as $device)
                            <tr class="align-top">
                                <td class="max-w-64 px-4 py-4">
                                    <p class="font-semibold text-slate-800">
                                        {{ $device->name ?: 'Dispositivo sin nombre' }}
                                    </p>
                                    <p class="mt-1 break-all font-mono text-xs text-slate-500">
                                        {{ $device->device_id }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-slate-700">
                                    @if ($device->registeredBy)
                                        {{ $device->registeredBy->first_name }} {{ $device->registeredBy->last_name }}
                                    @else
                                        <span class="text-slate-400">Usuario eliminado</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-slate-700">
                                    @if ($device->lastUser)
                                        <p class="font-medium">
                                            {{ $device->lastUser->first_name }} {{ $device->lastUser->last_name }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $device->lastUser->email }}</p>
                                    @else
                                        <span class="text-slate-400">Aún no ha iniciado con PIN</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                                    {{ $device->last_user_logged_at?->format('d/m/Y H:i') ?? 'Sin registro' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                                    {{ $device->last_seen_at?->format('d/m/Y H:i') ?? 'Sin actividad' }}
                                </td>
                                <td class="px-4 py-4">
                                    @if ($device->active)
                                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                            Autorizado
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                            Revocado
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <form action="{{ route('trusted-devices.destroy', $device) }}" method="POST"
                                          onsubmit="return confirm('¿Eliminar este dispositivo? Tendrá que volver a autorizarse con las credenciales de administrador.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                            Eliminar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
