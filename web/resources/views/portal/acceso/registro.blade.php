@extends('layouts.publico')

@section('titulo', 'Registrarme como hermano')

@section('contenido')
    <section class="container py-5">
        <div class="card shadow-sm mx-auto web-acceso" style="max-width: 560px">
            <div class="card-body p-4 p-md-5">
                <h1 class="h4 mb-2">¿Eres hermano y no tienes correo registrado?</h1>
                <p class="text-muted small">Escribe tus datos tal y como los diste al inscribirte. Si coinciden con tu ficha, te enviaremos un correo para confirmar la dirección y podrás entrar en la zona de hermanos.</p>

                @include('partials.alertas')

                <form method="post" action="{{ route('portal.registro.enviar') }}" class="row g-3" novalidate>
                    @csrf
                    <div class="col-12">
                        <label class="form-label" for="nombre">Nombre</label>
                        <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" maxlength="100" required value="{{ old('nombre') }}" autocomplete="given-name">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="apellido1">Primer apellido</label>
                        <input class="form-control @error('apellido1') is-invalid @enderror" id="apellido1" name="apellido1" maxlength="100" required value="{{ old('apellido1') }}" autocomplete="family-name">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="apellido2">Segundo apellido</label>
                        <input class="form-control @error('apellido2') is-invalid @enderror" id="apellido2" name="apellido2" maxlength="100" value="{{ old('apellido2') }}">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="fecha_nacimiento">Fecha de nacimiento</label>
                        <input type="date" class="form-control @error('fecha_nacimiento') is-invalid @enderror" id="fecha_nacimiento" name="fecha_nacimiento" required max="{{ now()->toDateString() }}" value="{{ old('fecha_nacimiento') }}" autocomplete="bday">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="dni">DNI</label>
                        <input class="form-control @error('dni') is-invalid @enderror" id="dni" name="dni" maxlength="20" value="{{ old('dni') }}">
                        <div class="form-text">Si lo diste al inscribirte, te lo pediremos.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="email">Tu correo electrónico</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" maxlength="255" required value="{{ old('email') }}" autocomplete="email">
                        <div class="form-text">Si es de Gmail o de Outlook/Hotmail, después podrás entrar también con Google o Microsoft.</div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary w-100 py-2"><i class="bi bi-envelope-check me-1"></i> Comprobar y enviarme el correo</button>
                    </div>
                </form>

                <p class="text-center small mt-4 mb-0"><a href="{{ route('portal.login') }}"><i class="bi bi-arrow-left"></i> Volver a iniciar sesión</a></p>
            </div>
        </div>
    </section>
@endsection
