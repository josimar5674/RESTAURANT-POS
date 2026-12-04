@extends('layouts.app')

@php($editing = $client->exists)
@section('title', $editing ? 'Editar cliente' : 'Nuevo cliente')
@section('subtitle', 'Información personal, fiscal y condiciones del cliente')

@section('content')
<form method="POST" action="{{ $editing ? route('clients.update', $client) : route('clients.store') }}" class="mx-auto max-w-5xl space-y-6">
    @csrf
    @if($editing) @method('PUT') @endif
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="flex gap-2 rounded-xl bg-slate-100 p-1">
        <button type="button" data-client-tab="details" class="client-tab rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-800 shadow-sm">Información</button>
        <button type="button" data-client-tab="conditions" class="client-tab rounded-lg px-4 py-2 text-sm font-semibold text-slate-600">Condiciones</button>
    </div>

    <div data-client-panel="details" class="space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-800">Información del cliente</h2>
        <p class="mb-5 mt-1 text-sm text-slate-500">El nombre es el único dato obligatorio.</p>
        <div class="grid gap-5 md:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Nombre requerido
                <input name="name" required maxlength="150" value="{{ old('name', $client->name) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-normal">
            </label>
            <label class="text-sm font-semibold text-slate-700">Identidad
                <input name="identity" value="{{ old('identity', $client->identity) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-normal">
            </label>
            <label class="text-sm font-semibold text-slate-700">Tipo de documento
                <select name="document_type" class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-4 py-3 font-normal">
                    <option value="">Selecciona...</option>
                    @foreach(['identidad' => 'Identidad', 'pasaporte' => 'Pasaporte', 'carnet_residencia' => 'Carnet de residencia'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('document_type', $client->document_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Correo electrónico
                <input type="email" name="email" value="{{ old('email', $client->email) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-normal">
            </label>
            <label class="text-sm font-semibold text-slate-700">Vencimiento del documento
                <input type="date" name="document_expiry_date" value="{{ old('document_expiry_date', $client->document_expiry_date?->format('Y-m-d')) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-normal">
            </label>
            <label class="text-sm font-semibold text-slate-700">RTN
                <input name="rtn" value="{{ old('rtn', $client->rtn) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-normal">
            </label>
            <label class="text-sm font-semibold text-slate-700">Género
                <select name="gender" class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-4 py-3 font-normal">
                    <option value="">Sin especificar</option>
                    @foreach(['masculino' => 'Masculino', 'femenino' => 'Femenino', 'otro' => 'Otro'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('gender', $client->gender) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Fecha de nacimiento
                <input type="date" name="birth_date" max="{{ now()->toDateString() }}" value="{{ old('birth_date', $client->birth_date?->format('Y-m-d')) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-normal">
            </label>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-800">Información fiscal</h2>
        <p class="mb-5 mt-1 text-sm text-slate-500">Datos para acreditar exenciones y exoneraciones.</p>
        <div class="grid gap-5 md:grid-cols-3">
            <label class="text-sm font-semibold text-slate-700">No. de C/C exenta
                <input name="exempt_cc_number" value="{{ old('exempt_cc_number', $client->exempt_cc_number) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-normal">
            </label>
            <label class="text-sm font-semibold text-slate-700">No. C/R exonerado
                <input name="exonerated_cr_number" value="{{ old('exonerated_cr_number', $client->exonerated_cr_number) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-normal">
            </label>
            <label class="text-sm font-semibold text-slate-700">No. Registro en SAG
                <input name="sag_registration_number" value="{{ old('sag_registration_number', $client->sag_registration_number) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 font-normal">
            </label>
        </div>
    </section>

    </div>

    <section data-client-panel="conditions" class="hidden rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-800">Condiciones</h2>
        <p class="mb-5 mt-1 text-sm text-slate-500">La exención se almacenará y podrá aplicarse cuando implementemos facturación.</p>
        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4">
            <input type="checkbox" name="tax_exempt" value="1" @checked(old('tax_exempt', $client->tax_exempt)) class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600">
            <span><span class="block font-semibold text-slate-800">Exento de impuestos</span><span class="text-sm text-slate-500">Al usar este cliente en una factura futura, los impuestos deberán ser cero.</span></span>
        </label>
    </section>

    <div class="flex justify-end gap-3">
        <a href="{{ route('clients.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Cancelar</a>
        <button class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">{{ $editing ? 'Guardar cambios' : 'Crear cliente' }}</button>
    </div>
</form>
<script>
    const clientTabs = [...document.querySelectorAll('[data-client-tab]')];
    const clientPanels = [...document.querySelectorAll('[data-client-panel]')];
    clientTabs.forEach(tab => tab.addEventListener('click', () => {
        const selected = tab.dataset.clientTab;
        clientTabs.forEach(item => {
            const active = item === tab;
            item.classList.toggle('bg-white', active);
            item.classList.toggle('text-slate-800', active);
            item.classList.toggle('shadow-sm', active);
            item.classList.toggle('text-slate-600', !active);
        });
        clientPanels.forEach(panel => panel.classList.toggle('hidden', panel.dataset.clientPanel !== selected));
    }));
</script>
@endsection
