@extends('layouts.app')

@section('titulo', $listado->titulo)
@section('migas')
    <a href="{{ route('listados.index') }}">Listados</a> / {{ $listado->total }} hermanos
@endsection

@section('acciones')
    @php
        $parametros = ['tipo' => $tipo] + $filtro->aQuery() + $opciones->aQuery();
    @endphp
    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modal-emails" @disabled(! $emails)>
        <i class="bi bi-envelope me-1"></i> Emails ({{ count($emails) }})
    </button>
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Imprimir</button>
    <a href="{{ route('listados.mostrar', $parametros + ['formato' => 'pdf']) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
    <a href="{{ route('listados.mostrar', $parametros + ['formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
@endsection

@section('contenido')
    @php
        $campos = match ($tipo) {
            'edades' => ['edad', 'sexo', 'orden'],
            'nuevos' => ['anio'],
            'costaleros' => ['trono', 'sexo', 'edad'],
            'bajas' => ['q', 'orden'],
            'personalizado' => ['q', 'estado', 'sexo', 'edad', 'costalero', 'trono', 'anio', 'entidad', 'orden'],
            default => ['sexo', 'edad', 'costalero', 'anio'],
        };
    @endphp
    <div class="card mb-3 no-imprimir">
        <div class="card-body">
            <form method="get">
                @include('hermanos._filtros', ['campos' => $campos])
                <hr>
                <div class="row gx-4 gy-3 align-items-center">
                    <div class="col-auto">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                <i class="bi bi-layout-three-columns me-1"></i> Columnas ({{ count($columnasSeleccionadas) }})
                            </button>
                            <div class="dropdown-menu p-3 shadow" style="min-width: 300px; max-height: 60vh; overflow-y: auto">
                                @foreach (\App\Services\ListadoService::COLUMNAS as $clave => $texto)
                                    @continue($clave === 'miembros_domicilio')
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="col[]" value="{{ $clave }}" id="col-{{ $clave }}" @checked(in_array($clave, $columnasSeleccionadas, true))>
                                        <label class="form-check-label" for="col-{{ $clave }}">{{ $texto }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="col-auto">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="por_domicilio" value="1" id="por_domicilio" @checked($opciones->unoPorDomicilio)>
                            <label class="form-check-label" for="por_domicilio" data-bs-toggle="tooltip" title="Para cartas y envíos: una sola fila por dirección, aunque vivan varios hermanos">
                                Uno por domicilio <i class="bi bi-info-circle small text-muted"></i>
                            </label>
                        </div>
                    </div>
                    <div class="col-auto">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="con_email" value="1" id="con_email" @checked($opciones->soloConEmail)>
                            <label class="form-check-label" for="con_email">Solo con email</label>
                        </div>
                    </div>
                    <div class="col-auto">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="con_telefono" value="1" id="con_telefono" @checked($opciones->soloConTelefono)>
                            <label class="form-check-label" for="con_telefono">Solo con teléfono</label>
                        </div>
                    </div>
                    <div class="col-auto ms-auto d-flex gap-2">
                        <button class="btn btn-sm btn-primary px-3"><i class="bi bi-funnel me-1"></i> Aplicar</button>
                        <a href="{{ route('listados.mostrar', $tipo) }}" class="btn btn-sm btn-outline-secondary px-3">Restablecer</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modal-emails" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-envelope me-1"></i> {{ count($emails) }} direcciones de correo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Pégalas en el campo <strong>CCO</strong> de tu correo para no mostrar las direcciones a todos los destinatarios.</p>
                    <textarea id="lista-emails" class="form-control font-monospace small" rows="8" readonly>{{ implode('; ', $emails) }}</textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-copiar="#lista-emails"><i class="bi bi-clipboard me-1"></i> Copiar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead>
                <tr>
                    @foreach ($listado->cabeceras as $cabecera)
                        <th @class(['ps-3' => $loop->first])>{{ $cabecera }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody>
                @forelse ($listado->grupos as $grupo => $filas)
                    @if ($listado->agrupado())
                        <tr class="fila-grupo"><td colspan="{{ count($listado->cabeceras) }}" class="ps-3">{{ $grupo }} <span class="text-muted fw-normal">({{ count($filas) }})</span></td></tr>
                    @endif
                    @foreach ($filas as $fila)
                        <tr>
                            @foreach ($fila as $valor)
                                <td @class(['ps-3 fw-semibold' => $loop->first])>{{ $valor }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="{{ count($listado->cabeceras) }}" class="text-center text-muted py-5">No hay hermanos con estos criterios.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-body small text-muted">Total: {{ $listado->total }} · Generado el {{ now()->format('d/m/Y H:i') }}</div>
    </div>
@endsection
