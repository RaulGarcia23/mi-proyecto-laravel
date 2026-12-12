@extends('layouts.acceso')

@section('titulo', 'Elegir contraseña')

@section('contenido')
    <h2 class="h5 text-center mb-2">Elige tu contraseña</h2>
    <p class="text-muted small text-center">Al menos 10 caracteres, con letras y números.</p>

    @include('partials.alertas')

    <form method="post" action="{{ route('portal.contrasena.guardar') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="form-floating mb-3">
            <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $email) }}" placeholder="correo@ejemplo.com" required autocomplete="username">
            <label for="email">Correo electrónico</label>
        </div>
        <div class="form-floating mb-3">
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Contraseña" required autocomplete="new-password">
            <label for="password">Nueva contraseña</label>
        </div>
        <div class="form-floating mb-4">
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Repite la contraseña" required autocomplete="new-password">
            <label for="password_confirmation">Repite la contraseña</label>
        </div>
        <button class="btn btn-primary w-100 py-2"><i class="bi bi-check-lg me-1"></i> Guardar y entrar</button>
    </form>
@endsection
