@extends('layouts.app')

@section('title', 'Impresoras')
@section('subtitle', 'Configura las impresoras térmicas disponibles para la app POS.')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
            <p class="mb-2 font-semibold">Revisa los datos de la impresora:</p>
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-800">Agregar impresora</h2>
        <p class="mt-1 text-sm text-slate-500">Usa una IP fija o una reserva DHCP para que no cambie.</p>

        <form action="{{ route('printers.store') }}" method="POST" class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
            @csrf
            <label class="text-sm font-medium text-slate-700">
                Nombre
                <input name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Caja principal"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800">
            </label>
            <label class="text-sm font-medium text-slate-700">
                Dirección IP
                <input name="ip_address" value="{{ old('ip_address') }}" required placeholder="192.168.1.50"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-slate-800">
            </label>
            <label class="text-sm font-medium text-slate-700">
                Puerto TCP
                <input name="port" type="number" value="{{ old('port', 9100) }}" min="1" max="65535" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800">
            </label>
            <label class="text-sm font-medium text-slate-700">
                Ancho del papel
                <select name="paper_width_mm" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800">
                    <option value="80" @selected(old('paper_width_mm', '80') == '80')>80 mm</option>
                    <option value="58" @selected(old('paper_width_mm') == '58')>58 mm</option>
                </select>
            </label>
            <div class="flex items-end">
                <input type="hidden" name="active" value="0">
                <label class="flex h-10 items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="active" value="1" checked class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                    Activa
                </label>
            </div>
            <div class="flex items-end">
                <input type="hidden" name="opens_cash_drawer" value="0">
                <label class="flex h-10 items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="opens_cash_drawer" value="1" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                    Abre cajón de efectivo
                </label>
            </div>
            <div class="sm:col-span-2 xl:col-span-6">
                <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                    Agregar impresora
                </button>
            </div>
        </form>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-800">Impresoras registradas</h2>
        <p class="mt-1 text-sm text-slate-500">Flutter descarga las impresoras activas al iniciar sesión.</p>

        @if ($printers->isEmpty())
            <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center text-sm text-slate-500">
                Todavía no hay impresoras configuradas.
            </div>
        @else
            <div class="mt-5 space-y-4">
                @foreach ($printers as $printer)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <form action="{{ route('printers.update', $printer) }}" method="POST" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
                            @csrf
                            @method('PUT')
                            <label class="text-sm font-medium text-slate-700">
                                Nombre
                                <input name="name" value="{{ $printer->name }}" required maxlength="100"
                                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800">
                            </label>
                            <label class="text-sm font-medium text-slate-700">
                                Dirección IP
                                <input name="ip_address" value="{{ $printer->ip_address }}" required
                                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-slate-800">
                            </label>
                            <label class="text-sm font-medium text-slate-700">
                                Puerto TCP
                                <input name="port" type="number" value="{{ $printer->port }}" min="1" max="65535" required
                                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800">
                            </label>
                            <label class="text-sm font-medium text-slate-700">
                                Ancho del papel
                                <select name="paper_width_mm" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800">
                                    <option value="80" @selected($printer->paper_width_mm == 80)>80 mm</option>
                                    <option value="58" @selected($printer->paper_width_mm == 58)>58 mm</option>
                                </select>
                            </label>
                            <div class="flex items-end gap-3">
                                <input type="hidden" name="active" value="0">
                                <label class="flex h-10 flex-1 items-center gap-2 text-sm font-medium text-slate-700">
                                    <input type="checkbox" name="active" value="1" @checked($printer->active) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                    Activa
                                </label>
                                <button type="submit" class="h-10 rounded-lg bg-slate-800 px-4 text-sm font-semibold text-white hover:bg-slate-700">
                                    Guardar
                                </button>
                            </div>
                            <div class="flex items-end">
                                <input type="hidden" name="opens_cash_drawer" value="0">
                                <label class="flex h-10 items-center gap-2 text-sm font-medium text-slate-700">
                                    <input type="checkbox" name="opens_cash_drawer" value="1" @checked($printer->opens_cash_drawer) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                    Abre cajón de efectivo
                                </label>
                            </div>
                        </form>
                        <div class="mt-3 flex justify-end">
                            <form action="{{ route('printers.destroy', $printer) }}" method="POST"
                                  onsubmit="return confirm('¿Eliminar esta impresora?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-700">Eliminar</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
