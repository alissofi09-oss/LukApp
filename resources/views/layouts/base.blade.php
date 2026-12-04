<!DOCTYPE html>
<html lang="{{ auth()->user()?->settings?->language ?? str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @hasSection('description')
        <meta name="description" content="@yield('description')">
    @endif

    <title>@yield('title', 'LukApp')</title>

    {{-- Datos de arranque para los módulos JS (sin localStorage) --}}
    <script>
        window.LUKAPP = @json($lukappBoot);

        // Si el navegador restaura la página desde su memoria (botón "Atrás"),
        // se vuelve a pedir al servidor para comprobar que la sesión sigue activa.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>

    {{-- Versiones de los módulos JS: evita que el navegador mezcle archivos nuevos con copias viejas --}}
    <script type="importmap">{!! \App\Support\Asset::importMap() !!}</script>

    @stack('head')

    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/estilos.css') }}">
    @stack('styles')
    {{-- Propuesta de diseño más llamativo (capa encima de todos los estilos) --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/llamativo.css') }}">
</head>
<body>
    @yield('body')

    @stack('scripts')
</body>
</html>
