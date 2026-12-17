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

</head>

<body>

    @yield('content')

</body>

</html>
