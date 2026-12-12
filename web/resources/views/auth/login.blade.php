<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso · {{ config('resucitado.nombre') }}</title>
    @include('partials.cabecera-comun')
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
<div class="login p-3">
    <div class="card shadow-lg">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('img/escudo.jpg') }}" alt="Escudo de la Hermandad" class="escudo-marco escudo-login mb-3">
                <h1 class="h4 mb-1">{{ config('resucitado.nombre') }}</h1>
                <p class="text-muted small mb-0 fst-italic">Resurrexit sicut dixit, alleluia</p>
            </div>

            @include('partials.alertas')

            <form method="post" action="{{ route('login.entrar') }}" novalidate>
                @csrf
                <div class="form-floating mb-3">
                    <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="correo@ejemplo.com" required autofocus autocomplete="username">
                    <label for="email">Correo electrónico</label>
                </div>
                <div class="form-floating mb-3">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Contraseña" required autocomplete="current-password">
                    <label for="password">Contraseña</label>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="recordar" value="1" id="recordar">
                    <label class="form-check-label" for="recordar">Recordarme en este equipo</label>
                </div>
                <button class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i> Entrar</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
