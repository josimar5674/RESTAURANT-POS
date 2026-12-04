@extends('layouts.app')

@section('title', 'Configuración fiscal')
@section('subtitle', 'Datos del negocio y autorización de facturación')

@section('content')
@cannot('fiscal_configuration.edit')
    <div class="mx-auto mb-6 max-w-5xl rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        Tienes acceso de lectura. Pide el permiso «Editar configuración fiscal» para guardar cambios.
    </div>
@endcannot

<form method="POST" action="{{ route('fiscal-configuration.update') }}" enctype="multipart/form-data" class="mx-auto max-w-5xl space-y-6">
    @csrf
    @method('PATCH')

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="mb-2 font-semibold">Revisa los campos marcados:</p>
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6">
            <h2 class="text-lg font-bold text-slate-800">Datos del negocio</h2>
            <p class="mt-1 text-sm text-slate-500">Información que identifica al establecimiento en sus documentos fiscales.</p>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            @foreach([
                ['nombre_negocio', 'Nombre del negocio', true],
                ['razon_social', 'Razón social', false],
                ['rtn', 'RTN', true],
                ['telefono', 'Teléfono', true],
                ['correo', 'Correo electrónico', false],
            ] as [$field, $label, $required])
                <div>
                    <label for="{{ $field }}" class="mb-2 block text-sm font-semibold text-slate-700">{{ $label }}</label>
                    <input
                        id="{{ $field }}"
                        name="{{ $field }}"
                        type="{{ $field === 'correo' ? 'email' : 'text' }}"
                        value="{{ old($field, $configuration->{$field}) }}"
                        @required($required)
                        @disabled(!auth()->user()->can('fiscal_configuration.edit'))
                        maxlength="255"
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >
                    @error($field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div class="md:col-span-2">
                <label for="direccion" class="mb-2 block text-sm font-semibold text-slate-700">Dirección</label>
                <input id="direccion" name="direccion" type="text" value="{{ old('direccion', $configuration->direccion) }}" required maxlength="255" @disabled(!auth()->user()->can('fiscal_configuration.edit')) class="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                @error('direccion')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="logo" class="mb-2 block text-sm font-semibold text-slate-700">Logo del negocio</label>
                <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" @disabled(!auth()->user()->can('fiscal_configuration.edit')) class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:font-semibold">
                <p class="mt-1 text-xs text-slate-500">PNG, JPG o WEBP, máximo 2 MB.</p>
                @error('logo')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                @if($configuration->logo)
                    <label class="mt-3 flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remove_logo" value="1" @disabled(!auth()->user()->can('fiscal_configuration.edit')) class="rounded border-slate-300 text-blue-600">
                        Quitar logo actual
                    </label>
                @endif
            </div>

            @if($configuration->logo)
                <div class="flex items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($configuration->logo) }}" alt="Logo actual del negocio" class="max-h-28 max-w-full object-contain">
                </div>
            @endif
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6">
            <h2 class="text-lg font-bold text-slate-800">Autorización de facturación</h2>
            <p class="mt-1 text-sm text-slate-500">Datos de CAI, serie y rango autorizado. Los impuestos se administran en su sección propia.</p>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            @foreach([
                ['serie', 'Serie', false],
                ['cai', 'CAI', true],
                ['factura_inicio', 'Factura inicial', true],
                ['factura_fin', 'Factura final', true],
                ['siguiente_numero', 'Siguiente número', true],
                ['rango_autorizado', 'Rango autorizado', false],
            ] as [$field, $label, $required])
                <div>
                    <label for="{{ $field }}" class="mb-2 block text-sm font-semibold text-slate-700">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="text" value="{{ old($field, $configuration->{$field}) }}" @required($required) @disabled(!auth()->user()->can('fiscal_configuration.edit')) maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    @error($field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div>
                <label for="fecha_limite" class="mb-2 block text-sm font-semibold text-slate-700">Fecha límite de emisión</label>
                <input id="fecha_limite" name="fecha_limite" type="date" value="{{ old('fecha_limite', $configuration->fecha_limite?->format('Y-m-d')) }}" required @disabled(!auth()->user()->can('fiscal_configuration.edit')) class="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                @error('fecha_limite')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-5">
            <h2 class="text-lg font-bold text-slate-800">Propina sugerida</h2>
            <p class="mt-1 text-sm text-slate-500">Se mostrará como opción voluntaria en la precuenta y se calculará sobre el subtotal.</p>
        </div>
        <div class="max-w-sm">
            <label for="propina_sugerida" class="mb-2 block text-sm font-semibold text-slate-700">Porcentaje sugerido (%)</label>
            <div class="relative">
                <input id="propina_sugerida" name="propina_sugerida" type="number" min="0" max="100" step="0.01" value="{{ old('propina_sugerida', $configuration->propina_sugerida ?? 10) }}" required @disabled(!auth()->user()->can('fiscal_configuration.edit')) class="w-full rounded-xl border border-slate-300 px-4 py-3 pr-12 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500">%</span>
            </div>
            @error('propina_sugerida')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex items-start gap-4">
            <input type="hidden" name="precuenta_habilitada" value="0">
            <input
                id="precuenta_habilitada"
                name="precuenta_habilitada"
                type="checkbox"
                value="1"
                @checked((bool) old('precuenta_habilitada', $configuration->precuenta_habilitada ?? true))
                @disabled(!auth()->user()->can('fiscal_configuration.edit'))
                class="mt-1 h-5 w-5 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
            >
            <div>
                <label for="precuenta_habilitada" class="font-semibold text-slate-800">
                    Permitir generar precuentas desde la app
                </label>
                <p class="mt-1 text-sm text-slate-500">
                    Si se desactiva, la opción no aparecerá en las órdenes y Laravel rechazará la solicitud de precuenta.
                </p>
            </div>
        </div>
    </section>

    @can('fiscal_configuration.edit')
        <div class="flex justify-end">
            <button type="submit" class="rounded-xl bg-slate-900 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-slate-700">
                Guardar configuración
            </button>
        </div>
    @endcan
</form>
@endsection
