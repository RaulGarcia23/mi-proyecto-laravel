@extends('layouts.publico')

@section('titulo', 'Zona de hermanos')

@section('contenido')
    <section class="container py-5">
        <div class="card shadow-sm mx-auto web-acceso">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <img src="{{ asset('img/escudo.jpg') }}" alt="" class="web-escudo-portada web-escudo-acceso mb-3">
                    <h1 class="h4 mb-1">Zona de hermanos</h1>
                    <p class="text-muted small mb-0">Entra con el correo electrónico que diste al hacerte hermano.</p>
                </div>

                @include('partials.alertas', ['sinOk' => true])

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

                <form method="post" action="{{ route('portal.entrar') }}" novalidate>
                    @csrf
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="correo@ejemplo.com" required autocomplete="username">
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

                <p class="text-center small mt-4 mb-0">
                    ¿Es tu primera vez o no recuerdas la contraseña?<br>
                    <a href="{{ route('portal.enlace') }}">Recibe un enlace en tu correo</a>
                </p>
                <div class="alert alert-light small text-center mt-3 mb-0">
                    ¿Eres hermano pero nunca diste tu correo?<br>
                    <a href="{{ route('portal.registro') }}" class="fw-semibold">Regístralo con tu nombre y fecha de nacimiento</a>
                </div>
            </div>
        </div>
    </section>
@endsection
