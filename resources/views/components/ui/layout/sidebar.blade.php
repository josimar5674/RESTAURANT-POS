@php
    $activeClass = 'bg-amber-400/15 text-amber-200 ring-1 ring-inset ring-amber-300/20';
    $idleClass = 'text-slate-300 hover:bg-white/5 hover:text-white';
    $currentUser = auth()->user();
@endphp

<aside class="portal-sidebar fixed inset-y-0 left-0 z-30 flex w-72 flex-col border-r border-white/5 bg-[#111827] text-slate-100 shadow-2xl">
    <div class="px-5 pb-5 pt-6">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-2xl px-2 py-2">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-300 to-amber-600 text-xl font-black text-slate-950 shadow-lg shadow-amber-900/20">3P</span>
            <span class="min-w-0"><span class="block truncate text-base font-semibold tracking-tight">Tres Puntos Café</span><span class="mt-0.5 block text-xs text-slate-400">Panel de administración</span></span>
        </a>
    </div>

    <div class="mx-5 mb-4 flex items-center gap-2 rounded-xl border border-emerald-400/10 bg-emerald-400/5 px-3 py-2.5 text-xs text-emerald-200">
        <span class="h-2 w-2 rounded-full bg-emerald-400 shadow-[0_0_10px_rgba(52,211,153,.7)]"></span>
        Sistema listo para operar
    </div>

    <nav class="flex-1 space-y-7 overflow-y-auto px-4 pb-5">
        <div>
            <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[.18em] text-slate-500">General</p>
            <div class="space-y-1">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('dashboard') ? $activeClass : $idleClass }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>
                    <span>Resumen</span>
                </a>
                @can('reports.view')
                    <a href="{{ route('reports.billing') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('reports.*') ? $activeClass : $idleClass }}">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7"/><path stroke-linecap="round" d="M16 6h3v3"/></svg>
                        <span>Facturación</span>
                    </a>
                    <a href="{{ route('transactions.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('transactions.*') ? $activeClass : $idleClass }}">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M7 8h10M7 12h4m-4 4h10"/><circle cx="16.5" cy="12.5" r="1.5"/></svg>
                        <span>Ventas y transacciones</span>
                    </a>
                    <a href="{{ route('services.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('services.*') ? $activeClass : $idleClass }}">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M4 13h4l3-8 4 14 2-6h3"/><path stroke-linecap="round" d="M3 3h18v18H3z"/></svg>
                        <span>Servicios API</span>
                    </a>
                @endcan
            </div>
        </div>

        <div>
            <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[.18em] text-slate-500">Operación</p>
            <div class="space-y-1">
                <a href="{{ route('restaurant.editor') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('restaurant.editor') ? $activeClass : $idleClass }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="8" height="7" rx="2"/><rect x="13" y="4" width="8" height="7" rx="2"/><rect x="3" y="13" width="8" height="7" rx="2"/><rect x="13" y="13" width="8" height="7" rx="2"/></svg>
                    <span>Mesas y áreas</span>
                </a>
                <a href="{{ route('products.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('products.*') ? $activeClass : $idleClass }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16l-1 12H5L4 8Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 8a4 4 0 0 1 8 0M9 12v.01M15 12v.01"/></svg>
                    <span>Productos</span>
                </a>
                <a href="{{ route('product-categories.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('product-categories.*') ? $activeClass : $idleClass }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v4H4zM4 11h7v8H4zM13 11h7v3h-7zM13 16h7v3h-7z"/></svg>
                    <span>Categorías</span>
                </a>
                <a href="{{ route('modifier-groups.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('modifier-groups.*') ? $activeClass : $idleClass }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" d="M5 6h14M5 12h14M5 18h14"/><circle cx="9" cy="6" r="2" fill="#111827"/><circle cx="15" cy="12" r="2" fill="#111827"/><circle cx="8" cy="18" r="2" fill="#111827"/></svg>
                    <span class="flex-1">Modificadores</span><span class="rounded-md bg-white/5 px-1.5 py-0.5 text-[10px] text-slate-400">Grupos</span>
                </a>
                @can('clients.view')
                    <a href="{{ route('clients.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('clients.*') ? $activeClass : $idleClass }}">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="9" cy="8" r="3.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 20a6 6 0 0 1 12 0M16 5.5a3.5 3.5 0 0 1 0 6.8M18 14a5 5 0 0 1 3 4.6"/></svg>
                        <span>Clientes</span>
                    </a>
                @endcan
            </div>
        </div>

        <div>
            <button type="button" id="configuration-menu-button" aria-controls="configuration-menu" aria-expanded="{{ request()->routeIs('taxes.*', 'discounts.*', 'users.*', 'roles.*', 'payment-methods.*', 'fiscal-configuration.*', 'trusted-devices.*', 'printers.*') ? 'true' : 'false' }}" class="flex w-full items-center justify-between px-3 text-[10px] font-bold uppercase tracking-[.18em] text-slate-500 transition hover:text-slate-300">
                <span>Configuración</span>
                <svg id="configuration-menu-arrow" class="h-4 w-4 transition-transform {{ request()->routeIs('taxes.*', 'discounts.*', 'users.*', 'roles.*', 'payment-methods.*', 'fiscal-configuration.*', 'trusted-devices.*', 'printers.*') ? 'rotate-180' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
            </button>
            <div id="configuration-menu" class="mt-2 space-y-1 {{ request()->routeIs('taxes.*', 'discounts.*', 'users.*', 'roles.*', 'payment-methods.*', 'fiscal-configuration.*', 'trusted-devices.*', 'printers.*') ? '' : 'hidden' }}">
                <a href="{{ route('taxes.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ request()->routeIs('taxes.*') ? $activeClass : $idleClass }}"><span class="w-5 text-center text-xs">%</span>Impuestos</a>
                @role('Administrador')
                    <a href="{{ route('discounts.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ request()->routeIs('discounts.*') ? $activeClass : $idleClass }}"><span class="w-5 text-center">−</span>Descuentos</a>
                @endrole
                @can('fiscal_configuration.view')
                    <a href="{{ route('fiscal-configuration.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ request()->routeIs('fiscal-configuration.*') ? $activeClass : $idleClass }}"><span class="w-5 text-center">▤</span>Configuración fiscal</a>
                @endcan
                @role('Administrador')
                    <a href="{{ route('printers.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ request()->routeIs('printers.*') ? $activeClass : $idleClass }}"><span class="w-5 text-center">▤</span>Impresoras</a>
                    <a href="{{ route('trusted-devices.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ request()->routeIs('trusted-devices.*') ? $activeClass : $idleClass }}"><span class="w-5 text-center">⌑</span>Dispositivos de confianza</a>
                @endrole
                <a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ request()->routeIs('users.*') ? $activeClass : $idleClass }}"><span class="w-5 text-center">♙</span>Usuarios</a>
                <a href="{{ route('roles.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ request()->routeIs('roles.*') ? $activeClass : $idleClass }}"><span class="w-5 text-center">◇</span>Roles y permisos</a>
                @if (Route::has('payment-methods.index'))
                    <a href="{{ route('payment-methods.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ request()->routeIs('payment-methods.*') ? $activeClass : $idleClass }}"><span class="w-5 text-center">▣</span>Métodos de pago</a>
                @endif
            </div>
        </div>
    </nav>

    <div class="border-t border-white/10 p-4">
        <a href="{{ route('profile.edit') }}" class="mb-2 flex items-center gap-3 rounded-xl p-2.5 transition hover:bg-white/5 {{ request()->routeIs('profile.*') ? 'bg-white/5' : '' }}">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-700 text-sm font-semibold text-amber-200">{{ mb_strtoupper(mb_substr($currentUser?->first_name ?? 'U', 0, 1)) }}</span>
            <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium text-white">{{ $currentUser?->first_name }} {{ $currentUser?->last_name }}</span><span class="block truncate text-xs text-slate-400">Mi perfil</span></span>
            <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg>
        </a>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-400 transition hover:bg-rose-400/10 hover:text-rose-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5M15 12H3m9-8h6a3 3 0 0 1 3 3v10a3 3 0 0 1-3 3h-6"/></svg>
                Cerrar sesión
            </button>
        </form>
    </div>
</aside>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const button = document.getElementById('configuration-menu-button');
        const menu = document.getElementById('configuration-menu');
        const arrow = document.getElementById('configuration-menu-arrow');

        if (!button || !menu || !arrow) return;

        button.addEventListener('click', function () {
            const isHidden = menu.classList.toggle('hidden');
            arrow.classList.toggle('rotate-180', !isHidden);
            button.setAttribute('aria-expanded', String(!isHidden));
        });
    });
</script>
