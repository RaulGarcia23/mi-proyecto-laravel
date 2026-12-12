@extends('layouts.app')

@section('titulo', 'Ajustes de la hermandad')

@section('contenido')
    <form method="post" action="{{ route('ajustes.update') }}" style="max-width: 920px">
        @csrf
        @method('put')
        <div class="card mb-4">
            <div class="card-header fw-semibold"><i class="bi bi-building me-1"></i> Datos de la hermandad</div>
            <div class="card-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="nombre_oficial">Nombre oficial</label>
                    <input class="form-control @error('nombre_oficial') is-invalid @enderror" id="nombre_oficial" name="nombre_oficial" maxlength="200" required value="{{ old('nombre_oficial', $valores['nombre_oficial']) }}">
                    <div class="form-text">Aparece en actas, convocatorias, solicitudes y en el pie de los documentos.</div>
                    @error('nombre_oficial')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="localidad">Localidad</label>
                    <input class="form-control @error('localidad') is-invalid @enderror" id="localidad" name="localidad" maxlength="100" required value="{{ old('localidad', $valores['localidad']) }}">
                    @error('localidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="cif">CIF</label>
                    <input class="form-control text-uppercase font-monospace @error('cif') is-invalid @enderror" id="cif" name="cif" maxlength="12" value="{{ old('cif', $valores['cif']) }}" placeholder="G23123456">
                    @error('cif')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header fw-semibold"><i class="bi bi-bank me-1"></i> Remesas SEPA (cobro por domiciliación)</div>
            <div class="card-body row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="sepa_acreedor_nombre">Nombre del acreedor</label>
                    <input class="form-control @error('sepa_acreedor_nombre') is-invalid @enderror" id="sepa_acreedor_nombre" name="sepa_acreedor_nombre" maxlength="70" value="{{ old('sepa_acreedor_nombre', $valores['sepa_acreedor_nombre']) }}" placeholder="{{ $nombreAcreedor }}">
                    <div class="form-text">Es lo que verá el hermano en su extracto. Máximo 70 caracteres; si se deja vacío se usa el nombre oficial recortado.</div>
                    @error('sepa_acreedor_nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="sepa_sufijo">Sufijo</label>
                    <input class="form-control text-uppercase font-monospace @error('sepa_sufijo') is-invalid @enderror" id="sepa_sufijo" name="sepa_sufijo" maxlength="3" value="{{ old('sepa_sufijo', $valores['sepa_sufijo'] ?? '000') }}">
                    <div class="form-text">Normalmente 000. Pregunta al banco si os dieron otro.</div>
                    @error('sepa_sufijo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <div class="alert {{ $idAcreedor ? 'alert-success' : 'alert-warning' }} mb-0 d-flex gap-2 align-items-center">
                        <i class="bi {{ $idAcreedor ? 'bi-check-circle' : 'bi-exclamation-triangle' }} fs-5"></i>
                        <div>
                            @if ($idAcreedor)
                                Identificador de acreedor SEPA: <strong class="font-monospace">{{ $idAcreedor }}</strong>.
                                Compruébalo con el que figura en el contrato de domiciliaciones del banco.
                            @else
                                Indica el CIF para poder generar remesas. El identificador de acreedor se calcula solo a partir del CIF y el sufijo.
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-12 small text-muted">
                    La cuenta en la que se abonan los cobros se elige al crear cada remesa, entre las cuentas de tesorería que tengan IBAN.
                </div>
            </div>
        </div>

        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar ajustes</button>
    </form>

    @if ($pasosOmitidos > 0)
        <div class="card mt-4" style="max-width: 920px">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
                <i class="bi bi-rocket-takeoff fs-5 text-muted"></i>
                <span class="flex-grow-1">{{ $pasosOmitidos === 1 ? 'Hay 1 primer paso marcado' : "Hay {$pasosOmitidos} primeros pasos marcados" }} como «no hace falta».</span>
                <form method="post" action="{{ route('primeros-pasos.restaurar') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i> Volver a mostrarlos en el Inicio</button>
                </form>
            </div>
        </div>
    @endif
@endsection
