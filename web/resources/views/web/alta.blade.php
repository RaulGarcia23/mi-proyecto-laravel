@extends('layouts.publico')

@section('titulo', 'Hazte hermano')

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-1">Hazte hermano</h1>
            <p class="mb-0 opacity-75">Rellena la solicitud y la secretaría se pondrá en contacto contigo para completar la inscripción</p>
        </div>
    </header>

    <section class="container py-5" style="max-width: 900px">
        @include('partials.alertas', ['sinOk' => true])

        <form method="post" action="{{ route('web.alta.enviar') }}" class="card" novalidate>
            @csrf
            <div class="d-none" aria-hidden="true">
                <label for="web">No rellenes este campo</label>
                <input id="web" name="web" tabindex="-1" autocomplete="off">
            </div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="nombre">Nombre *</label>
                    <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" maxlength="100" required value="{{ old('nombre') }}" autocomplete="given-name">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="apellido1">Primer apellido *</label>
                    <input class="form-control @error('apellido1') is-invalid @enderror" id="apellido1" name="apellido1" maxlength="100" required value="{{ old('apellido1') }}" autocomplete="family-name">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="apellido2">Segundo apellido *</label>
                    <input class="form-control @error('apellido2') is-invalid @enderror" id="apellido2" name="apellido2" maxlength="100" required value="{{ old('apellido2') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="fecha_nacimiento">Fecha de nacimiento *</label>
                    <input type="date" class="form-control @error('fecha_nacimiento') is-invalid @enderror" id="fecha_nacimiento" name="fecha_nacimiento" required max="{{ now()->toDateString() }}" value="{{ old('fecha_nacimiento') }}" autocomplete="bday">
                </div>
                <div class="col-md-4">
                    <span class="form-label d-block">Sexo *</span>
                    <div class="btn-group w-100" role="group" aria-label="Sexo">
                        @foreach (\App\Models\Hermano::SEXOS as $clave => $nombre)
                            <input type="radio" class="btn-check" name="sexo" id="sexo-{{ $clave }}" value="{{ $clave }}" @checked(old('sexo') === $clave) required>
                            <label class="btn btn-outline-primary" for="sexo-{{ $clave }}">{{ $nombre }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="dni">DNI *</label>
                    <input class="form-control @error('dni') is-invalid @enderror" id="dni" name="dni" maxlength="12" value="{{ old('dni') }}">
                    <div class="form-text">Puede quedar vacío solo en menores de 14 años.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="tutor">Padre, madre o tutor que autoriza</label>
                    <input class="form-control @error('tutor') is-invalid @enderror" id="tutor" name="tutor" maxlength="150" value="{{ old('tutor') }}">
                    <div class="form-text">Obligatorio si el nuevo hermano tiene menos de 14 años.</div>
                </div>

                <h2 class="col-12 h6 text-uppercase text-muted mt-4 mb-0">Bautismo</h2>
                <div class="col-md-8">
                    <label class="form-label" for="bautismo_parroquia">Bautizado/a en *</label>
                    <input class="form-control @error('bautismo_parroquia') is-invalid @enderror" id="bautismo_parroquia" name="bautismo_parroquia" maxlength="150" required value="{{ old('bautismo_parroquia') }}" placeholder="Parroquia y localidad">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="bautismo_fecha">El día *</label>
                    <input type="date" class="form-control @error('bautismo_fecha') is-invalid @enderror" id="bautismo_fecha" name="bautismo_fecha" required max="{{ now()->toDateString() }}" value="{{ old('bautismo_fecha') }}">
                </div>
                @foreach (['bautismo_libro' => 'Libro', 'bautismo_folio' => 'Folio', 'bautismo_numero' => 'Número'] as $campo => $texto)
                    <div class="col-md-4">
                        <label class="form-label" for="{{ $campo }}">{{ $texto }} *</label>
                        <input class="form-control @error($campo) is-invalid @enderror" id="{{ $campo }}" name="{{ $campo }}" maxlength="20" required value="{{ old($campo) }}">
                    </div>
                @endforeach
                <div class="col-12 form-text mt-1">Vienen en la partida de bautismo; si no los sabes, pregunta en la parroquia donde te bautizaron.</div>

                <h2 class="col-12 h6 text-uppercase text-muted mt-4 mb-0">Contacto y domicilio</h2>
                <div class="col-md-6">
                    <label class="form-label" for="telefono">Teléfono móvil *</label>
                    <input type="tel" class="form-control @error('telefono') is-invalid @enderror" id="telefono" name="telefono" maxlength="20" required value="{{ old('telefono') }}" autocomplete="tel">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="telefono_fijo">Teléfono fijo</label>
                    <input type="tel" class="form-control @error('telefono_fijo') is-invalid @enderror" id="telefono_fijo" name="telefono_fijo" maxlength="20" value="{{ old('telefono_fijo') }}">
                </div>
                <div class="col-12">
                    <label class="form-label" for="domicilio">Plaza, calle o avenida, número y piso *</label>
                    <input class="form-control @error('domicilio') is-invalid @enderror" id="domicilio" name="domicilio" maxlength="255" required value="{{ old('domicilio') }}" autocomplete="street-address">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="codigo_postal">Código postal *</label>
                    <input class="form-control @error('codigo_postal') is-invalid @enderror" id="codigo_postal" name="codigo_postal" maxlength="5" inputmode="numeric" required value="{{ old('codigo_postal') }}" autocomplete="postal-code">
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="localidad">Localidad *</label>
                    <input class="form-control @error('localidad') is-invalid @enderror" id="localidad" name="localidad" maxlength="100" required value="{{ old('localidad', $localidad) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="provincia">Provincia *</label>
                    <input class="form-control @error('provincia') is-invalid @enderror" id="provincia" name="provincia" maxlength="100" required value="{{ old('provincia', $provincia) }}">
                </div>

                <h2 class="col-12 h6 text-uppercase text-muted mt-4 mb-0">Acceso a la zona de hermanos</h2>
                <div class="col-12">
                    <label class="form-label" for="email">Correo electrónico *</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" maxlength="255" required value="{{ old('email') }}" autocomplete="email">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">Contraseña *</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required minlength="10" autocomplete="new-password">
                    <div class="form-text">Mínimo 10 caracteres, con letras y números.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirmation">Repite la contraseña *</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required minlength="10" autocomplete="new-password">
                </div>
                <div class="col-12 form-text mt-1">Cuando la secretaría te dé de alta podrás entrar en la zona de hermanos con este correo y esta contraseña.</div>

                <h2 class="col-12 h6 text-uppercase text-muted mt-4 mb-0">Domiciliación bancaria</h2>
                <div class="col-md-7">
                    <label class="form-label" for="iban">IBAN <span class="text-muted">(opcional)</span></label>
                    <input class="form-control font-monospace text-uppercase @error('iban') is-invalid @enderror" id="iban" name="iban" maxlength="42" value="{{ old('iban') }}" placeholder="ES00 0000 0000 0000 0000 0000">
                    <div class="form-text">El primer año el pago será en efectivo.</div>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="titular_nombre">Titular de la cuenta</label>
                    <input class="form-control @error('titular_nombre') is-invalid @enderror" id="titular_nombre" name="titular_nombre" maxlength="150" value="{{ old('titular_nombre') }}">
                    <div class="form-text">Obligatorio si indicas el IBAN.</div>
                </div>

                <div class="col-12 mt-4">
                    <label class="form-label" for="observaciones">¿Algo que quieras contarnos?</label>
                    <textarea class="form-control" id="observaciones" name="observaciones" rows="2" maxlength="2000" placeholder="Ej.: mis padres ya son hermanos, quiero salir de costalero…">{{ old('observaciones') }}</textarea>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="consentimiento_comunicaciones" name="consentimiento_comunicaciones" value="1" @checked(old('consentimiento_comunicaciones'))>
                        <label class="form-check-label" for="consentimiento_comunicaciones">Quiero recibir comunicaciones de la Hermandad (cultos, convocatorias, avisos)</label>
                    </div>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="consentimiento_imagen" name="consentimiento_imagen" value="1" @checked(old('consentimiento_imagen'))>
                        <label class="form-check-label" for="consentimiento_imagen">Autorizo el uso de mi imagen en fotografías y publicaciones de la Hermandad</label>
                    </div>
                    <div class="form-check mt-3">
                        <input class="form-check-input @error('acepto_privacidad') is-invalid @enderror" type="checkbox" id="acepto_privacidad" name="acepto_privacidad" value="1" required @checked(old('acepto_privacidad'))>
                        <label class="form-check-label" for="acepto_privacidad">He leído y acepto la <a href="{{ route('web.privacidad') }}" target="_blank">política de privacidad</a> *</label>
                    </div>
                </div>
            </div>
            <div class="card-footer border-0 pt-0 pb-4">
                <button class="btn btn-primary px-4"><i class="bi bi-send me-1"></i> Enviar solicitud</button>
            </div>
        </form>
    </section>
@endsection
