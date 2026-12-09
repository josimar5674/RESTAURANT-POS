@extends('layouts.app')

@section('title', 'Mi perfil')

@section('subtitle', 'Administra tu contraseña de acceso')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Datos de la cuenta</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-slate-500">Nombre</dt>
                    <dd class="mt-1 font-medium text-slate-800">
                        {{ auth()->user()->first_name }} {{ auth()->user()->last_name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Correo</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ auth()->user()->email }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Cambiar contraseña</h2>
            <p class="mt-1 text-sm text-slate-500">
                Confirma tu contraseña actual y escribe la nueva dos veces.
            </p>
            <p class="mt-2 text-sm text-slate-500">
                Este cambio es para el acceso web. El PIN de la aplicación móvil es independiente.
            </p>

            @if (session('status') === 'password-updated')
                <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                    La contraseña se actualizó correctamente.
                </div>
            @endif

            <form method="POST" action="{{ route('user-password.update') }}" class="mt-6 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="mb-1 block text-sm font-medium text-slate-700">
                        Contraseña actual
                    </label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    >
                    @error('current_password', 'updatePassword')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
                        Nueva contraseña
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    >
                    @error('password', 'updatePassword')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">
                        Confirmar nueva contraseña
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    >
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
                    >
                        Actualizar contraseña
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
