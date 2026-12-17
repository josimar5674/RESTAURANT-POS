<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name') }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/pwa-icon/192.png">
    <meta name="theme-color" content="#111827">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <meta name="csrf-token" content="{{ csrf_token() }}">

</head>

<body class="bg-slate-100">

    <x-ui.layout.sidebar />

    <button type="button" class="sidebar-backdrop" aria-label="Cerrar menú" data-sidebar-close></button>
    <main class="portal-main min-h-screen">

        <header
            class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8">

            <div class="portal-heading">
                <button type="button" class="sidebar-toggle" aria-label="Abrir menú" aria-expanded="false" data-sidebar-toggle>☰</button>

                <h1 class="text-2xl font-bold text-slate-800">

                    @yield('title')

                </h1>

                <p class="text-sm text-slate-500">

                    @yield('subtitle')

                </p>

            </div>

            <div>

                {{ now()->format('d/m/Y') }}

            </div>

        </header>

        <section class="p-8">

            @yield('content')

        </section>

    </main>

</body>

</html>
