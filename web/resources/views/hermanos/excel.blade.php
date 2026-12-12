@extends('layouts.app')

@section('titulo', 'Editar hermanos en Excel')
@section('migas')
    <a href="{{ route('hermanos.index') }}">Hermanos</a>
@endsection

@section('contenido')
    @if ($pendiente)
        <div class="alert alert-info d-flex align-items-center gap-2">
            <i class="bi bi-hourglass-split"></i>
            <span>Tienes un fichero subido sin confirmar.</span>
            <a href="{{ route('hermanos.excel.revisar') }}" class="alert-link ms-auto">Revisar los cambios</a>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header fw-semibold"><span class="badge text-bg-primary me-2">1</span> Descarga el Excel con los datos que quieras cambiar</div>
                <div class="card-body">
                    <form method="get" action="{{ route('hermanos.excel.descargar') }}">
                        @include('hermanos._filtros', ['campos' => ['q', 'estado', 'sexo', 'costalero', 'trono', 'anio']])
                        <hr>
                        @error('campos')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                        <div class="row g-3">
                            @foreach (collect(\App\Services\HojaHermanosService::CAMPOS)->groupBy(fn ($d) => $d[2], true) as $grupo => $campos)
                                <div class="col-sm-6 col-lg-4">
                                    <div class="fw-semibold small text-muted text-uppercase mb-1">{{ $grupo }}</div>
                                    @foreach ($campos as $clave => $datos)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="campos[]" value="{{ $clave }}" id="campo-{{ $clave }}" @checked(in_array($clave, old('campos', \App\Services\HojaHermanosService::POR_DEFECTO), true))>
                                            <label class="form-check-label" for="campo-{{ $clave }}">{{ $datos[0] }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="marcar-campos" data-marcar-todos="campos[]">
                                <label class="form-check-label small" for="marcar-campos">Marcar todos</label>
                            </div>
                            <button class="btn btn-success ms-auto"><i class="bi bi-file-earmark-excel me-1"></i> Descargar Excel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-5 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header fw-semibold"><span class="badge text-bg-primary me-2">2</span> Cámbialo y vuelve a subirlo</div>
                <div class="card-body">
                    <form method="post" action="{{ route('hermanos.excel.subir') }}" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                        @csrf
                        <div>
                            <label class="form-label" for="fichero">Fichero Excel (.xlsx)</label>
                            <input type="file" class="form-control @error('fichero') is-invalid @enderror" id="fichero" name="fichero" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                            @error('fichero')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="altas" name="altas" value="1" @checked(old('altas'))>
                            <label class="form-check-label" for="altas">Dar de alta las filas nuevas</label>
                            <div class="form-text">Filas con el «Nº» vacío (se numeran solas) o con un número que no existe. <a href="{{ route('hermanos.excel.plantilla') }}">Descargar plantilla para altas</a></div>
                        </div>
                        <button class="btn btn-primary align-self-start"><i class="bi bi-upload me-1"></i> Subir y revisar</button>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Cómo funciona</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3">
                        <li class="mb-1">No cambies la columna <strong>Nº</strong> ni los títulos de la primera fila: así se sabe qué hermano es cada fila.</li>
                        <li class="mb-1">Puedes borrar filas o columnas: lo que no esté en el fichero no se toca.</li>
                        <li class="mb-1">Si vacías una celda, ese dato se borra de la ficha.</li>
                        <li class="mb-1">Para <strong>altas nuevas</strong>, añade filas sin número y marca «Dar de alta las filas nuevas». Obligatorios: nombre, primer apellido, sexo, fecha de nacimiento, domicilio, localidad y provincia. Si ya existe alguien con el mismo DNI, o con el mismo nombre y fecha de nacimiento, la fila no se da de alta.</li>
                        <li class="mb-1">Las fechas, como dd/mm/aaaa; las casillas, Sí o No. En la hoja «Instrucciones» del Excel tienes los valores válidos.</li>
                        <li>Antes de guardar verás <strong>todos los cambios</strong> y los errores. Nada se modifica hasta que pulses «Aplicar».</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
