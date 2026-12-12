@extends('layouts.acceso')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    @include('partials.alertas')

    @if ($proveedores !== [])
        <div class="d-grid gap-2 mb-3">
            @isset($proveedores['google'])
                <a href="{{ route('portal.oauth', 'google') }}" class="btn btn-outline-secondary py-2"><i class="bi bi-google me-2"></i>Continuar con Google</a>
            @endisset
            @isset($proveedores['microsoft'])
                <a href="{{ route('portal.oauth', 'microsoft') }}" class="btn btn-outline-secondary py-2"><i class="bi bi-microsoft me-2"></i>Continuar con Microsoft</a>
            @endisset
        </div>
        <div class="web-separador small text-muted my-3"><span>o con tu contraseña</span></div>
    @endif

    <form method="post" action="{{ route('login.entrar') }}" novalidate>
        @csrf
        <div class="form-floating mb-3">
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="correo@ejemplo.com" required autofocus autocomplete="username">
            <label for="email">Correo electrónico</label>
        </div>
        <div class="form-floating mb-3">
            <input type="password" class="form-control" id="password" name="password" placeholder="Contraseña" required autocomplete="current-password">
            <label for="password">Contraseña</label>
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="recordar" value="1" id="recordar">
            <label class="form-check-label" for="recordar">Recordarme en este dispositivo</label>
        </div>
        <button class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i> Entrar</button>
    </form>

    <div class="d-grid gap-2 text-center small mt-4">
        <a href="{{ route('portal.enlace') }}">¿Es tu primera vez o has olvidado la contraseña?</a>
        <a href="{{ route('portal.registro') }}">¿Eres hermano y nunca diste tu correo?</a>
        <a href="{{ route('web.inicio') }}" class="link-secondary mt-2"><i class="bi bi-arrow-left"></i> Volver a la web</a>
    </div>
@endsection
