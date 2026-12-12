@extends('layouts.portal')

@section('titulo', 'Mis datos')

@section('pagina')
    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="{{ route('portal.datos.guardar') }}" class="card">
                @csrf
                @method('put')
                <div class="card-header fw-semibold"><i class="bi bi-person-vcard me-1"></i> Datos de contacto</div>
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
                <div class="card-header fw-semibold"><i class="bi bi-lock me-1"></i> Datos que gestiona secretaría</div>
                <div class="card-body">
                    <dl class="dato mb-2">
                        <dt>Nombre</dt><dd>{{ $hermano->nombre_completo }}</dd>
                        <dt>Nº de hermano</dt><dd>{{ $hermano->numero }}</dd>
                        <dt>DNI</dt><dd>{{ $hermano->dni ? '••••'.substr($hermano->dni, -4) : '—' }}</dd>
                        <dt>Fecha de nacimiento</dt><dd>{{ $hermano->fecha_nacimiento?->format('d/m/Y') ?? '—' }}</dd>
                        <dt>Correo electrónico</dt><dd>{{ $hermano->email }}</dd>
                        <dt>Cuenta de domiciliación</dt><dd>{{ $hermano->iban_oculto ?? '—' }}</dd>
                    </dl>
                    <p class="small text-muted mb-0">Para cambiar alguno de estos datos (por ejemplo el correo o la cuenta bancaria) ponte en contacto con la secretaría de la Hermandad.</p>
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
