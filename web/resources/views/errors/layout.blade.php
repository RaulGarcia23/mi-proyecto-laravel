<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('codigo') · {{ config('resucitado.nombre') }}</title>
    @include('partials.cabecera-comun')
    @vite(['resources/scss/app.scss'])
</head>
<body>
<div class="login p-3">
    <div class="card shadow-lg text-center">
        <div class="card-body p-5">
            <img src="{{ asset('img/escudo.jpg') }}" alt="" class="escudo-marco escudo-login mb-3">
            <div class="display-4 fw-bold text-primary">@yield('codigo')</div>
            <p class="lead mb-4">@yield('mensaje')</p>
            <a href="{{ url('/') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i> Volver al inicio</a>
        </div>
    </div>
</div>
</body>
</html>
