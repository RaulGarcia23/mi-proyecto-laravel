@extends('layouts.portal')

@section('titulo', 'Mis datos')

@section('pagina')
    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="{{ route('portal.datos.guardar') }}" class="card">
                @csrf
                @method('put')
                <div class="card-header fw-semibold"><i class="bi bi-person-vcard me-1"></i> Datos personales</div>
                <div class="card-body row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="nombre">Nombre *</label>
                        <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" maxlength="100" required value="{{ old('nombre', $hermano->nombre) }}" autocomplete="given-name">
                        @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="apellido1">Primer apellido *</label>
                        <input class="form-control @error('apellido1') is-invalid @enderror" id="apellido1" name="apellido1" maxlength="100" required value="{{ old('apellido1', $hermano->apellido1) }}" autocomplete="family-name">
                        @error('apellido1')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="apellido2">Segundo apellido</label>
                        <input class="form-control @error('apellido2') is-invalid @enderror" id="apellido2" name="apellido2" maxlength="100" value="{{ old('apellido2', $hermano->apellido2) }}">
                        @error('apellido2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="dni">DNI / NIE</label>
                        <input class="form-control text-uppercase @error('dni') is-invalid @enderror" id="dni" name="dni" maxlength="12" value="{{ old('dni', $hermano->dni) }}" autocomplete="off">
                        @error('dni')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="fecha_nacimiento">Fecha de nacimiento *</label>
                        <input type="date" class="form-control @error('fecha_nacimiento') is-invalid @enderror" id="fecha_nacimiento" name="fecha_nacimiento" required max="{{ now()->toDateString() }}" value="{{ old('fecha_nacimiento', $hermano->fecha_nacimiento?->toDateString()) }}" autocomplete="bday">
                        @error('fecha_nacimiento')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sexo">Sexo *</label>
                        <select class="form-select @error('sexo') is-invalid @enderror" id="sexo" name="sexo" required>
                            @foreach (\App\Models\Hermano::SEXOS as $clave => $etiqueta)
                                <option value="{{ $clave }}" @selected(old('sexo', $hermano->sexo) === $clave)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        @error('sexo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="card-header fw-semibold border-top"><i class="bi bi-house me-1"></i> Contacto y domicilio</div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="telefono">Teléfono</label>
                        <input type="tel" class="form-control @error('telefono') is-invalid @enderror" id="telefono" name="telefono" maxlength="20" value="{{ old('telefono', $hermano->telefono) }}" autocomplete="tel">
                        @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="domicilio">Domicilio *</label>
                        <input class="form-control @error('domicilio') is-invalid @enderror" id="domicilio" name="domicilio" maxlength="255" required value="{{ old('domicilio', $hermano->domicilio) }}" autocomplete="street-address">
                        @error('domicilio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="codigo_postal">Código postal</label>
                        <input class="form-control @error('codigo_postal') is-invalid @enderror" id="codigo_postal" name="codigo_postal" maxlength="5" inputmode="numeric" value="{{ old('codigo_postal', $hermano->codigo_postal) }}" autocomplete="postal-code">
                        @error('codigo_postal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="localidad">Localidad *</label>
                        <input class="form-control @error('localidad') is-invalid @enderror" id="localidad" name="localidad" maxlength="100" required value="{{ old('localidad', $hermano->localidad) }}" autocomplete="address-level2">
                        @error('localidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="provincia">Provincia *</label>
                        <input class="form-control @error('provincia') is-invalid @enderror" id="provincia" name="provincia" maxlength="100" required value="{{ old('provincia', $hermano->provincia) }}" autocomplete="address-level1">
                        @error('provincia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="card-header fw-semibold border-top"><i class="bi bi-bank me-1"></i> Domiciliación de las cuotas</div>
                <div class="card-body row g-3">
                    <div class="col-12">
                        <label class="form-label" for="iban">Cuenta bancaria (IBAN)</label>
                        <input class="form-control text-uppercase @error('iban') is-invalid @enderror" id="iban" name="iban" maxlength="34" value="{{ old('iban') }}" placeholder="{{ $hermano->iban_oculto ?? 'ES00 0000 0000 0000 0000 0000' }}" autocomplete="off">
                        <div class="form-text">{{ $hermano->iban ? 'Déjalo en blanco para seguir usando la cuenta actual.' : 'Si quieres domiciliar tus cuotas, escribe aquí tu IBAN.' }}</div>
                        @error('iban')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="titular_nombre">Titular de la cuenta</label>
                        <input class="form-control @error('titular_nombre') is-invalid @enderror" id="titular_nombre" name="titular_nombre" maxlength="150" value="{{ old('titular_nombre', $hermano->titular_nombre) }}" placeholder="Si eres tú, déjalo en blanco">
                        @error('titular_nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="titular_dni">DNI del titular</label>
                        <input class="form-control text-uppercase @error('titular_dni') is-invalid @enderror" id="titular_dni" name="titular_dni" maxlength="12" value="{{ old('titular_dni', $hermano->titular_dni) }}" autocomplete="off">
                        @error('titular_dni')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="card-header fw-semibold border-top"><i class="bi bi-shield-check me-1"></i> Privacidad</div>
                <div class="card-body row g-3">
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="consentimiento_comunicaciones" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="consentimiento_comunicaciones" name="consentimiento_comunicaciones" value="1" @checked(old('consentimiento_comunicaciones', $hermano->consentimiento_comunicaciones))>
                            <label class="form-check-label" for="consentimiento_comunicaciones">Quiero recibir comunicaciones de la Hermandad (cultos, convocatorias, avisos)</label>
                        </div>
                        <div class="form-check form-switch mt-2">
                            <input type="hidden" name="consentimiento_imagen" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="consentimiento_imagen" name="consentimiento_imagen" value="1" @checked(old('consentimiento_imagen', $hermano->consentimiento_imagen))>
                            <label class="form-check-label" for="consentimiento_imagen">Autorizo el uso de mi imagen en fotografías y publicaciones de la Hermandad</label>
                        </div>
                    </div>
                </div>
                <div class="card-footer border-0 pt-0 pb-4">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar cambios</button>
                </div>
            </form>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-envelope-at me-1"></i> Correo y contraseña</div>
                <div class="card-body">
                    <p class="small mb-3">Tu correo actual es <strong class="text-break">{{ $hermano->email }}</strong>. Es el que usas para entrar.</p>
                    <details @if ($errors->hasAny(['email', 'password_actual'])) open @endif>
                        <summary class="small fw-semibold mb-2">Cambiar el correo</summary>
                        <form method="post" action="{{ route('portal.datos.correo') }}">
                            @csrf
                            @method('put')
                            <div class="mb-2">
                                <label class="form-label small" for="email">Nuevo correo</label>
                                <input type="email" class="form-control form-control-sm @error('email') is-invalid @enderror" id="email" name="email" maxlength="255" required value="{{ old('email') }}" autocomplete="email">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-2">
                                <label class="form-label small" for="email_confirmation">Repite el nuevo correo</label>
                                <input type="email" class="form-control form-control-sm" id="email_confirmation" name="email_confirmation" maxlength="255" required autocomplete="off">
                            </div>
                            @if ($cuentaPortal->password)
                                <div class="mb-2">
                                    <label class="form-label small" for="password_actual">Tu contraseña actual</label>
                                    <input type="password" class="form-control form-control-sm @error('password_actual') is-invalid @enderror" id="password_actual" name="password_actual" required autocomplete="current-password">
                                    @error('password_actual')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif
                            <button class="btn btn-sm btn-primary">Cambiar correo</button>
                        </form>
                    </details>
                    <hr>
                    <a href="{{ route('portal.contrasena') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-key me-1"></i> {{ $cuentaPortal->password ? 'Cambiar la contraseña' : 'Crear una contraseña' }}</a>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header fw-semibold"><i class="bi bi-lock me-1"></i> Datos que gestiona secretaría</div>
                <div class="card-body">
                    <dl class="dato mb-2">
                        <dt>Nº de hermano</dt><dd>{{ $hermano->numero }}</dd>
                        <dt>Fecha de alta</dt><dd>{{ $hermano->fecha_alta?->format('d/m/Y') ?? '—' }}</dd>
                    </dl>
                    <p class="small text-muted mb-0">Si alguno de estos datos no es correcto, ponte en contacto con la secretaría de la Hermandad.</p>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header fw-semibold"><i class="bi bi-shield-check me-1"></i> Tus datos personales</div>
                <div class="card-body">
                    <p class="small">Descarga en PDF todo lo que la Hermandad guarda sobre ti: ficha, cuotas, papeletas, asistencias…</p>
                    <a href="{{ route('portal.datos.descargar') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i> Descargar mis datos</a>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header fw-semibold"><i class="bi bi-door-open me-1"></i> Baja en la hermandad</div>
                <div class="card-body small">
                    @if ($solicitudBaja)
                        <p>Solicitaste la baja el {{ $solicitudBaja->created_at?->format('d/m/Y') }}. Secretaría la tramitará en breve.</p>
                        <form method="post" action="{{ route('portal.baja.anular') }}" data-confirmar="¿Anular tu solicitud de baja?">
                            @csrf
                            @method('delete')
                            <button class="btn btn-sm btn-outline-secondary">Anular la solicitud</button>
                        </form>
                    @else
                        <details>
                            <summary class="text-danger">Quiero solicitar la baja</summary>
                            <form method="post" action="{{ route('portal.baja') }}" class="mt-3">
                                @csrf
                                <label class="form-label" for="motivo-baja">Motivo (opcional)</label>
                                <textarea class="form-control form-control-sm mb-2" id="motivo-baja" name="motivo" rows="2" maxlength="2000">{{ old('motivo') }}</textarea>
                                <div class="form-check mb-2">
                                    <input class="form-check-input @error('confirmar') is-invalid @enderror" type="checkbox" id="confirmar-baja" name="confirmar" value="1">
                                    <label class="form-check-label" for="confirmar-baja">Confirmo que quiero darme de baja como hermano de {{ config('resucitado.nombre') }}.</label>
                                </div>
                                <button class="btn btn-sm btn-outline-danger">Enviar solicitud de baja</button>
                            </form>
                        </details>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
