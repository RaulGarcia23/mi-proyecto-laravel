@extends('layouts.publico')

@section('titulo', 'Primer acceso')

@section('contenido')
    <section class="container py-5">
        <div class="card shadow-sm mx-auto web-acceso">
            <div class="card-body p-4 p-md-5">
                <h1 class="h4 mb-2">Primer acceso o contraseña olvidada</h1>
                <p class="text-muted small">Escribe el correo electrónico que diste al hacerte hermano. Si está en nuestra base de datos, te enviaremos un enlace para elegir tu contraseña.</p>

                @include('partials.alertas')

                <form method="post" action="{{ route('portal.enlace.enviar') }}" novalidate>
                    @csrf
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="correo@ejemplo.com" required autofocus autocomplete="email">
                        <label for="email">Correo electrónico</label>
                    </div>
                    <button class="btn btn-primary w-100 py-2"><i class="bi bi-envelope me-1"></i> Enviarme el enlace</button>
                </form>

                <p class="text-center small mt-4 mb-0"><a href="{{ route('portal.registro') }}">¿No diste tu correo al inscribirte? Regístralo aquí</a></p>
                <p class="text-center small mt-2 mb-0"><a href="{{ route('portal.login') }}"><i class="bi bi-arrow-left"></i> Volver a iniciar sesión</a></p>
            </div>
        </div>
    </section>
@endsection
