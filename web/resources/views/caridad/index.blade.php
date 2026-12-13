@extends('layouts.app')

@section('titulo', 'Caridad · '.$anio->nombre)

@section('acciones')
    <form method="get" class="d-flex">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $opcion)
                <option value="{{ $opcion->id }}" @selected($opcion->id === $anio->id)>{{ $opcion->nombre }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('caridad.memoria', ['anio_cofrade_id' => $anio->id]) }}" target="_blank" class="btn btn-outline-danger" data-bs-toggle="tooltip" title="Para el cabildo: totales por tipo y entidad, sin nombres"><i class="bi bi-file-earmark-pdf me-1"></i> Memoria</a>
    <a href="{{ route('caridad.memoria', ['anio_cofrade_id' => $anio->id, 'detalle' => 1]) }}" target="_blank" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Con destinatarios y descripciones. Solo para uso interno"><i class="bi bi-file-earmark-lock me-1"></i> Detallada</a>
    <a href="{{ route('caridad.memoria', array_filter(['anio_cofrade_id' => $anio->id, 'tipo' => $tipo, 'q' => $texto, 'formato' => 'xlsx'])) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @can('caridad.editar')
        <a href="{{ route('caridad.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nueva ayuda</a>
    @endcan
@endsection

@section('contenido')
    @php
        $tarjetas = [
            ['Total en ayudas', \App\Support\Moneda::formatear($resumen['total']), 'heart', 'danger'],
            ['Ayudas', $resumen['numero'], 'hand-thumbs-up', 'primary'],
            ['Destinatarios', $resumen['destinatarios'], 'people', 'info'],
            ['Entidades', count($resumen['por_entidad']), 'building', 'success'],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($tarjetas as [$etiqueta, $valor, $icono, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="card tarjeta-dato h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icono bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icono }}"></i></div>
                        <div>
                            <div class="valor fs-4">{{ $valor }}</div>
                            <div class="etiqueta">{{ $etiqueta }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-xl-4 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-pie-chart me-1"></i> Por tipo</div>
                <ul class="list-group list-group-flush">
                    @forelse ($resumen['por_tipo'] as $fila)
                        <a href="{{ route('caridad.index', ['anio_cofrade_id' => $anio->id, 'tipo' => $tipo === $fila['tipo'] ? null : $fila['tipo']]) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $tipo === $fila['tipo'] ? 'active' : '' }}">
                            <span><span class="badge text-bg-{{ \App\Models\Ayuda::COLORES[$fila['tipo']] ?? 'secondary' }} me-2">{{ $fila['numero'] }}</span>{{ $fila['nombre'] }}</span>
                            <span class="fw-semibold">@euros($fila['importe'])</span>
                        </a>
                    @empty
                        <li class="list-group-item text-muted small">Sin ayudas este año.</li>
                    @endforelse
                </ul>
            </div>
            @if ($resumen['por_entidad'] !== [])
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-building me-1"></i> Por entidad</div>
                    <ul class="list-group list-group-flush">
                        @foreach ($resumen['por_entidad'] as $fila)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ $fila['entidad'] }} <span class="small text-muted">({{ $fila['numero'] }})</span></span>
                                <span class="fw-semibold">@euros($fila['importe'])</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="alert alert-secondary small mb-0"><i class="bi bi-shield-lock me-1"></i> Los datos de las personas atendidas son confidenciales. Usa iniciales o una referencia («Familia 3») y no los compartas fuera de la diputación de caridad.</div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <form method="get" class="d-flex gap-2">
                        <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                        @if ($tipo)
                            <input type="hidden" name="tipo" value="{{ $tipo }}">
                        @endif
                        <input type="search" name="q" value="{{ $texto }}" class="form-control form-control-sm" placeholder="Buscar destinatario, entidad, descripción…" aria-label="Buscar">
                        <button class="btn btn-sm btn-primary" aria-label="Buscar"><i class="bi bi-search"></i></button>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Fecha</th><th>Tipo</th><th>Destinatario</th><th class="text-end">Importe</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($ayudas as $ayuda)
                            <tr>
                                <td class="text-nowrap">{{ $ayuda->fecha->format('d/m/Y') }}</td>
                                <td><span class="badge text-bg-{{ \App\Models\Ayuda::COLORES[$ayuda->tipo] ?? 'secondary' }}">{{ $ayuda->tipoNombre() }}</span></td>
                                <td>
                                    {{ $ayuda->destinatario }}
                                    <div class="small text-muted">{{ $ayuda->entidad }}{{ $ayuda->entidad && $ayuda->descripcion ? ' · ' : '' }}{{ \Illuminate\Support\Str::limit((string) $ayuda->descripcion, 80) }}</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    {{ $ayuda->importe === null ? '—' : \App\Support\Moneda::formatear($ayuda->importe) }}
                                    @if ($ayuda->movimiento_id)
                                        <i class="bi bi-journal-check text-success ms-1" title="Apuntada en tesorería"></i>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @can('caridad.editar')
                                        <a href="{{ route('caridad.edit', $ayuda->id) }}" class="btn btn-sm btn-outline-secondary" aria-label="Editar"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-heart fs-3 d-block mb-2"></i>No hay ayudas registradas{{ $tipo || $texto ? ' con estos filtros' : ' en '.$anio->nombre }}.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
