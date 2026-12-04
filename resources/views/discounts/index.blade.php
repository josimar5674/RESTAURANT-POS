@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl px-6 py-8">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900">Descuentos</h1>
        <p class="mt-1 text-sm text-slate-500">Configura porcentajes o montos que estarán disponibles al cobrar en la app.</p>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <section class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-lg font-semibold text-slate-800">Nuevo descuento</h2>
        <form method="POST" action="{{ route('discounts.store') }}" class="grid gap-4 md:grid-cols-4">
            @csrf
            <label class="text-sm font-medium text-slate-700">Nombre<input name="name" required maxlength="120" placeholder="Adulto mayor" class="mt-1 w-full rounded-xl border-slate-300"></label>
            <label class="text-sm font-medium text-slate-700">Tipo<select name="type" class="mt-1 w-full rounded-xl border-slate-300"><option value="percentage">Porcentaje</option><option value="fixed">Monto fijo</option></select></label>
            <label class="text-sm font-medium text-slate-700">Valor<input name="value" type="number" min="0.01" step="0.01" required placeholder="30" class="mt-1 w-full rounded-xl border-slate-300"></label>
            <div class="flex items-end"><button class="w-full rounded-xl bg-slate-900 px-4 py-3 font-semibold text-white hover:bg-slate-800">Agregar</button></div>
        </form>
        <p class="mt-3 text-xs text-slate-500">El porcentaje se aplica sobre los productos o porciones elegibles, antes de calcular sus impuestos. El monto fijo se distribuye proporcionalmente entre ellos.</p>
    </section>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-4">Nombre</th><th class="px-5 py-4">Tipo</th><th class="px-5 py-4">Valor</th><th class="px-5 py-4">Estado</th><th class="px-5 py-4 text-right">Acciones</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($discounts as $discount)
                    <tr>
                        <form id="discount-{{ $discount->id }}" method="POST" action="{{ route('discounts.update', $discount) }}">@csrf @method('PUT')</form>
                        <td class="px-5 py-3"><form id="discount-{{ $discount->id }}" method="POST" action="{{ route('discounts.update', $discount) }}">@csrf @method('PUT')</form><input form="discount-{{ $discount->id }}" name="name" value="{{ $discount->name }}" required class="w-full rounded-lg border-slate-300"></td>
                        <td class="px-5 py-3"><select form="discount-{{ $discount->id }}" name="type" class="rounded-lg border-slate-300"><option value="percentage" @selected($discount->type === 'percentage')>Porcentaje</option><option value="fixed" @selected($discount->type === 'fixed')>Monto fijo</option></select></td>
                        <td class="px-5 py-3"><input form="discount-{{ $discount->id }}" name="value" type="number" min="0.01" step="0.01" value="{{ $discount->value }}" required class="w-28 rounded-lg border-slate-300">{{ $discount->type === 'percentage' ? '%' : ' L' }}</td>
                        <td class="px-5 py-3"><label class="inline-flex items-center gap-2"><input form="discount-{{ $discount->id }}" type="checkbox" name="active" value="1" @checked($discount->active)> Activo</label></td>
                        <td class="px-5 py-3 text-right"><button form="discount-{{ $discount->id }}" class="rounded-lg bg-slate-900 px-3 py-2 text-white">Guardar</button>
                            <form method="POST" action="{{ route('discounts.destroy', $discount) }}" class="inline" onsubmit="return confirm('¿Eliminar este descuento de la configuración?')">@csrf @method('DELETE')<button class="ml-2 rounded-lg border border-red-200 px-3 py-2 text-red-700">Eliminar</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Aún no hay descuentos configurados.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </div>
</div>
@endsection
