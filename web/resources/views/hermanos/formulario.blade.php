@extends('layouts.app')

@php($editando = $hermano->exists)

@section('titulo', $editando ? 'Editar hermano nº '.$hermano->numero : 'Alta de hermano')
@section('migas')
    <a href="{{ route('hermanos.index') }}">Hermanos</a> / {{ $editando ? $hermano->nombre_completo : 'Nuevo' }}
@endsection

@section('contenido')
    <form method="post" action="{{ $editando ? route('hermanos.update', $hermano->id) : route('hermanos.store') }}" novalidate>
        @csrf
        @if ($editando)
            @method('put')
        @endif
        @if (! $editando && ($solicitudAlta ?? null))
            <input type="hidden" name="solicitud_alta_id" value="{{ $solicitudAlta->id }}">
            <div class="alert alert-info d-flex align-items-center gap-2">
                <i class="bi bi-globe2"></i>
                <div>Datos tomados de la solicitud enviada por la web el {{ $solicitudAlta->created_at?->format('d/m/Y') }}. Revísalos, completa lo que falte (domiciliación, año de alta…) y guarda para darlo de alta.</div>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-person me-1"></i> Datos personales</div>
                    <div class="card-body row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="numero">Nº de hermano</label>
                            <input type="number" min="1" class="form-control @error('numero') is-invalid @enderror" id="numero" name="numero" value="{{ old('numero', $hermano->numero) }}" placeholder="{{ $siguienteNumero }}" @required($editando)>
                            @unless ($editando)<div class="form-text">Vacío = siguiente ({{ $siguienteNumero }})</div>@endunless
                            @error('numero')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-9"></div>
                        <div class="col-md-4">
                            <label class="form-label" for="nombre">Nombre *</label>
                            <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" value="{{ old('nombre', $hermano->nombre) }}" required maxlength="100">
                            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="apellido1">Primer apellido *</label>
                            <input class="form-control @error('apellido1') is-invalid @enderror" id="apellido1" name="apellido1" value="{{ old('apellido1', $hermano->apellido1) }}" required maxlength="100">
                            @error('apellido1')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="apellido2">Segundo apellido</label>
                            <input class="form-control @error('apellido2') is-invalid @enderror" id="apellido2" name="apellido2" value="{{ old('apellido2', $hermano->apellido2) }}" maxlength="100">
                            @error('apellido2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="dni">DNI / NIE</label>
                            <input class="form-control text-uppercase @error('dni') is-invalid @enderror" id="dni" name="dni" value="{{ old('dni', $hermano->dni) }}" maxlength="12">
                            @error('dni')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="fecha_nacimiento">Fecha de nacimiento *</label>
                            <input type="date" class="form-control @error('fecha_nacimiento') is-invalid @enderror" id="fecha_nacimiento" name="fecha_nacimiento" value="{{ old('fecha_nacimiento', $hermano->fecha_nacimiento?->format('Y-m-d')) }}" required>
                            @error('fecha_nacimiento')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label d-block">Sexo *</label>
                            @foreach (\App\Models\Hermano::SEXOS as $valor => $texto)
                                <div class="form-check form-check-inline mt-1">
                                    <input class="form-check-input" type="radio" name="sexo" id="sexo-{{ $valor }}" value="{{ $valor }}" @checked(old('sexo', $hermano->sexo) === $valor)>
                                    <label class="form-check-label" for="sexo-{{ $valor }}">{{ $texto }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="telefono">Teléfono</label>
                            <input type="tel" class="form-control @error('telefono') is-invalid @enderror" id="telefono" name="telefono" value="{{ old('telefono', $hermano->telefono) }}" maxlength="20">
                            @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="telefono_fijo">Teléfono fijo</label>
                            <input type="tel" class="form-control @error('telefono_fijo') is-invalid @enderror" id="telefono_fijo" name="telefono_fijo" value="{{ old('telefono_fijo', $hermano->telefono_fijo) }}" maxlength="20">
                            @error('telefono_fijo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-9">
                            <label class="form-label" for="email">Correo electrónico</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $hermano->email) }}" maxlength="255">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-12">
                            <label class="form-label" for="cabeza_familia">Cabeza de familia</label>
                            <input class="form-control @error('cabeza_familia') is-invalid @enderror" id="cabeza_familia" name="cabeza_familia" list="lista-cabezas" value="{{ old('cabeza_familia', $hermano->cabeza_familia) }}" maxlength="255">
                            <datalist id="lista-cabezas">
                                @foreach ($cabezasFamilia as $cabeza)
                                    <option value="{{ $cabeza }}">
                                @endforeach
                            </datalist>
                            @error('cabeza_familia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-house me-1"></i> Domicilio</div>
                    <div class="card-body row g-3">
                        <div class="col-12">
                            <label class="form-label" for="domicilio">Dirección *</label>
                            <input class="form-control @error('domicilio') is-invalid @enderror" id="domicilio" name="domicilio" value="{{ old('domicilio', $hermano->domicilio) }}" required maxlength="255">
                            @error('domicilio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="codigo_postal">Código postal</label>
                            <input class="form-control @error('codigo_postal') is-invalid @enderror" id="codigo_postal" name="codigo_postal" value="{{ old('codigo_postal', $hermano->codigo_postal) }}" maxlength="5" inputmode="numeric">
                            @error('codigo_postal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="localidad">Localidad *</label>
                            <input class="form-control @error('localidad') is-invalid @enderror" id="localidad" name="localidad" value="{{ old('localidad', $hermano->localidad) }}" required maxlength="100">
                            @error('localidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="provincia">Provincia *</label>
                            <input class="form-control @error('provincia') is-invalid @enderror" id="provincia" name="provincia" value="{{ old('provincia', $hermano->provincia) }}" required maxlength="100">
                            @error('provincia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-droplet me-1"></i> Bautismo</div>
                    <div class="card-body row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="bautismo_parroquia">Bautizado/a en</label>
                            <input class="form-control @error('bautismo_parroquia') is-invalid @enderror" id="bautismo_parroquia" name="bautismo_parroquia" value="{{ old('bautismo_parroquia', $hermano->bautismo_parroquia) }}" maxlength="150" placeholder="Parroquia y localidad">
                            @error('bautismo_parroquia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bautismo_fecha">El día</label>
                            <input type="date" class="form-control @error('bautismo_fecha') is-invalid @enderror" id="bautismo_fecha" name="bautismo_fecha" value="{{ old('bautismo_fecha', $hermano->bautismo_fecha?->format('Y-m-d')) }}">
                            @error('bautismo_fecha')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @foreach (['bautismo_libro' => 'Libro', 'bautismo_folio' => 'Folio', 'bautismo_numero' => 'Número'] as $campo => $texto)
                            <div class="col-md-4">
                                <label class="form-label" for="{{ $campo }}">{{ $texto }}</label>
                                <input class="form-control @error($campo) is-invalid @enderror" id="{{ $campo }}" name="{{ $campo }}" value="{{ old($campo, $hermano->{$campo}) }}" maxlength="20">
                                @error($campo)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-bank me-1"></i> Datos de pago</div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="entidad_pago_id">Domicilio de pago</label>
                            <select class="form-select @error('entidad_pago_id') is-invalid @enderror" id="entidad_pago_id" name="entidad_pago_id">
                                <option value="">—</option>
                                @foreach ($entidadesPago as $entidad)
                                    <option value="{{ $entidad->id }}" @selected((int) old('entidad_pago_id', $hermano->entidad_pago_id) === $entidad->id)>{{ $entidad->descripcion }}</option>
                                @endforeach
                            </select>
                            @error('entidad_pago_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="titular_dni">DNI del titular de la cuenta</label>
                            <input class="form-control text-uppercase @error('titular_dni') is-invalid @enderror" id="titular_dni" name="titular_dni" value="{{ old('titular_dni', $hermano->titular_dni) }}" maxlength="12">
                            @error('titular_dni')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="iban">IBAN</label>
                            <input class="form-control font-monospace text-uppercase @error('iban') is-invalid @enderror" id="iban" name="iban" value="{{ old('iban', \App\Support\Iban::formatear($hermano->iban)) }}" maxlength="42" placeholder="ES00 0000 0000 0000 0000 0000">
                            @error('iban')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bic">BIC</label>
                            <input class="form-control font-monospace text-uppercase @error('bic') is-invalid @enderror" id="bic" name="bic" value="{{ old('bic', $hermano->bic) }}" maxlength="11">
                            @error('bic')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="titular_nombre">Titular de la cuenta</label>
                            <input class="form-control @error('titular_nombre') is-invalid @enderror" id="titular_nombre" name="titular_nombre" value="{{ old('titular_nombre', $hermano->titular_nombre) }}" maxlength="150" placeholder="Si se deja vacío, el propio hermano">
                            @error('titular_nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="fecha_mandato">Fecha de la orden de domiciliación</label>
                            <input type="date" class="form-control @error('fecha_mandato') is-invalid @enderror" id="fecha_mandato" name="fecha_mandato" value="{{ old('fecha_mandato', $hermano->fecha_mandato?->format('Y-m-d')) }}">
                            @error('fecha_mandato')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-bookmark-star me-1"></i> Hermandad</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="anio_alta_id">Año cofrade de alta *</label>
                            <select class="form-select @error('anio_alta_id') is-invalid @enderror" id="anio_alta_id" name="anio_alta_id" required>
                                @foreach ($anios as $anio)
                                    <option value="{{ $anio->id }}" @selected((int) old('anio_alta_id', $hermano->anio_alta_id) === $anio->id)>{{ $anio->nombre }}</option>
                                @endforeach
                            </select>
                            @error('anio_alta_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="fecha_alta">Fecha de alta</label>
                            <input type="date" class="form-control @error('fecha_alta') is-invalid @enderror" id="fecha_alta" name="fecha_alta" value="{{ old('fecha_alta', $hermano->fecha_alta?->format('Y-m-d')) }}">
                            @error('fecha_alta')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="costalero" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="costalero" name="costalero" value="1" @checked(old('costalero', $hermano->costalero))>
                            <label class="form-check-label" for="costalero">Costalero/a</label>
                        </div>
                        <div class="mb-3" data-bloque-trono>
                            <label class="form-label" for="trono_id">Trono</label>
                            <select class="form-select @error('trono_id') is-invalid @enderror" id="trono_id" name="trono_id">
                                <option value="">—</option>
                                @foreach ($tronos as $trono)
                                    <option value="{{ $trono->id }}" @selected((int) old('trono_id', $hermano->trono_id) === $trono->id)>{{ $trono->nombre }}</option>
                                @endforeach
                            </select>
                            @error('trono_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="row g-2 mt-1">
                                <div class="col-4">
                                    <label class="form-label small" for="altura_cm">Altura (cm)</label>
                                    <input type="number" min="100" max="230" class="form-control @error('altura_cm') is-invalid @enderror" id="altura_cm" name="altura_cm" value="{{ old('altura_cm', $hermano->altura_cm) }}">
                                </div>
                                <div class="col-4">
                                    <label class="form-label small" for="trabajadera">Trabajadera</label>
                                    <input type="number" min="1" max="20" class="form-control @error('trabajadera') is-invalid @enderror" id="trabajadera" name="trabajadera" value="{{ old('trabajadera', $hermano->trabajadera) }}">
                                </div>
                                <div class="col-4">
                                    <label class="form-label small" for="puesto_costalero">Puesto</label>
                                    <select class="form-select" id="puesto_costalero" name="puesto_costalero">
                                        <option value="">—</option>
                                        @foreach (\App\Models\Hermano::PUESTOS_COSTALERO as $clave => $nombre)
                                            <option value="{{ $clave }}" @selected(old('puesto_costalero', $hermano->puesto_costalero) === $clave)>{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="observaciones">Observaciones</label>
                            <textarea class="form-control @error('observaciones') is-invalid @enderror" id="observaciones" name="observaciones" rows="5" maxlength="5000">{{ old('observaciones', $hermano->observaciones) }}</textarea>
                            @error('observaciones')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-shield-check me-1"></i> Protección de datos</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="consentimiento_fecha">Firmó la cláusula de datos el</label>
                            <input type="date" class="form-control @error('consentimiento_fecha') is-invalid @enderror" id="consentimiento_fecha" name="consentimiento_fecha" value="{{ old('consentimiento_fecha', $hermano->consentimiento_fecha?->format('Y-m-d')) }}">
                            @error('consentimiento_fecha')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-check mb-2">
                            <input type="hidden" name="consentimiento_imagen" value="0">
                            <input class="form-check-input" type="checkbox" id="consentimiento_imagen" name="consentimiento_imagen" value="1" @checked(old('consentimiento_imagen', $hermano->consentimiento_imagen))>
                            <label class="form-check-label" for="consentimiento_imagen">Autoriza fotos y vídeos en redes y publicaciones</label>
                        </div>
                        <div class="form-check">
                            <input type="hidden" name="consentimiento_comunicaciones" value="0">
                            <input class="form-check-input" type="checkbox" id="consentimiento_comunicaciones" name="consentimiento_comunicaciones" value="1" @checked(old('consentimiento_comunicaciones', $hermano->consentimiento_comunicaciones))>
                            <label class="form-check-label" for="consentimiento_comunicaciones">Acepta recibir comunicaciones por correo o WhatsApp</label>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button class="btn btn-primary btn-lg"><i class="bi bi-check-lg me-1"></i> {{ $editando ? 'Guardar cambios' : 'Dar de alta' }}</button>
                    <a href="{{ $editando ? route('hermanos.show', $hermano->id) : route('hermanos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </form>
@endsection
