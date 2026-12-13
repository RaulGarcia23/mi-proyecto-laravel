@extends('layouts.app')

@section('titulo', 'Bienhechores · '.$anio->nombre)

@section('acciones')
    <form method="get" class="d-flex">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $opcion)
                <option value="{{ $opcion->id }}" @selected($opcion->id === $anio->id)>{{ $opcion->nombre }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('donativos.exportar', array_filter(['anio_cofrade_id' => $anio->id, 'tipo' => $tipo, 'q' => $texto])) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @can('donativos.editar')
        <a href="{{ route('donativos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nuevo donativo</a>
    @endcan
@endsection

@section('contenido')
    @php
        $tarjetas = [
            ['En dinero', \App\Support\Moneda::formatear($resumen['dinero']), 'cash-coin', 'success'],
            ['En especie (valor)', \App\Support\Moneda::formatear($resumen['especie']), 'gift', 'info'],
            ['Donantes', $resumen['donantes'], 'people', 'primary'],
            ['Sin agradecer', $resumen['sin_agradecer'], 'envelope-heart', $resumen['sin_agradecer'] > 0 ? 'warning' : 'secondary'],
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
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-award me-1"></i> Principales bienhechores</div>
                <ul class="list-group list-group-flush">
                    @forelse ($resumen['principales'] as $fila)
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <span class="min-w-0 text-truncate">{{ $fila['nombre'] }} <span class="small text-muted">({{ $fila['numero'] }})</span></span>
                            <span class="fw-semibold text-nowrap">@euros($fila['importe'])</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted small">Sin donativos este año.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <form method="get" class="d-flex gap-2">
                        <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                        <select name="tipo" class="form-select form-select-sm" style="max-width: 160px" aria-label="Tipo">
                            <option value="">Todos</option>
                            @foreach (\App\Models\Donativo::TIPOS as $clave => $nombre)
                                <option value="{{ $clave }}" @selected($tipo === $clave)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                        <input type="search" name="q" value="{{ $texto }}" class="form-control form-control-sm" placeholder="Buscar donante, concepto, destino…" aria-label="Buscar">
                        <button class="btn btn-sm btn-primary" aria-label="Buscar"><i class="bi bi-search"></i></button>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Fecha</th><th>Donante</th><th>Donativo</th><th class="text-end">Importe</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($donativos as $donativo)
                            <tr>
                                <td class="text-nowrap">{{ $donativo->fecha->format('d/m/Y') }}</td>
                                <td>
                                    {{ $donativo->nombreDonante() }}
                                    @if ($donativo->anonimo)
                                        <span class="badge text-bg-secondary ms-1" title="No aparece en la memoria">Anónimo</span>
                                    @endif
                                    @if ($donativo->hermano)
                                        <div class="small text-muted">Hermano nº {{ $donativo->hermano->numero }}</div>
                                    @endif
                                </td>
                                <td>
                                    {{ $donativo->concepto }}
                                    <div class="small text-muted">{{ \App\Models\Donativo::TIPOS[$donativo->tipo] ?? $donativo->tipo }}{{ $donativo->destino ? ' · '.$donativo->destino : '' }}</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    {{ $donativo->importe === null ? '—' : \App\Support\Moneda::formatear($donativo->importe) }}
                                    @if ($donativo->movimiento_id)
                                        <i class="bi bi-journal-check text-success ms-1" title="Apuntado en tesorería"></i>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('donativos.editar')
                                        <a href="{{ route('donativos.agradecimiento', $donativo->id) }}" target="_blank" class="btn btn-sm {{ $donativo->agradecido_en ? 'btn-outline-secondary' : 'btn-outline-warning' }}" title="{{ $donativo->agradecido_en ? 'Agradecido el '.$donativo->agradecido_en->format('d/m/Y') : 'Carta de agradecimiento' }}"><i class="bi bi-envelope-heart"></i></a>
                                        <a href="{{ route('donativos.edit', $donativo->id) }}" class="btn btn-sm btn-outline-secondary" aria-label="Editar"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-gift fs-3 d-block mb-2"></i>No hay donativos{{ $tipo || $texto ? ' con estos filtros' : ' en '.$anio->nombre }}.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
