@extends('layouts.publico')

@section('titulo', 'Elegir contraseña')

@section('contenido')
    <section class="container py-5">
        <div class="card shadow-sm mx-auto web-acceso">
            <div class="card-body p-4 p-md-5">
                <h1 class="h4 mb-2">Elige tu contraseña</h1>
                <p class="text-muted small">Al menos 10 caracteres, con letras y números.</p>

                @include('partials.alertas', ['sinOk' => true])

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
            </div>
        </div>
    </section>
@endsection
