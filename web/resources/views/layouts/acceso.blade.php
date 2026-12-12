<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('titulo') @yield('titulo') · @endif {{ config('resucitado.nombre') }}</title>
    @include('partials.cabecera-comun')
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
<button type="button" class="boton-tema-flotante" data-alternar-tema aria-label="Cambiar entre modo claro y oscuro" title="Modo claro / oscuro"><i class="bi bi-moon-stars"></i></button>
<div class="login p-3">
    <div class="card shadow-lg @yield('clase-tarjeta')">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <a href="{{ route('web.inicio') }}" title="Volver a la web">
                    <img src="{{ asset('img/escudo.jpg') }}" alt="Escudo de la Hermandad" class="escudo-marco escudo-login mb-3" width="120" height="120">
                </a>
                <h1 class="h4 mb-1">{{ config('resucitado.nombre') }}</h1>
                <p class="text-muted small mb-0 fst-italic">Resurrexit sicut dixit, alleluia</p>
            </div>

            @yield('contenido')
        </div>
    </div>
</div>
</body>
</html>
