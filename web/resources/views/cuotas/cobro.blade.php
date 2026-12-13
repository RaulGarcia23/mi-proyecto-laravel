@extends('layouts.app')

@section('titulo', 'Cobro de cuotas')
@section('migas', 'Año cofrade '.$anio->nombre)

@section('acciones')
    <form method="get" class="d-flex gap-2">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $a)
                <option value="{{ $a->id }}" @selected($a->id === $anio->id)>{{ $a->nombre }}{{ $a->actual ? ' (actual)' : '' }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('cuotas.cobro.exportar', $filtro->aQuery()) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    <a href="{{ route('cuotas.morosos') }}" class="btn btn-outline-danger"><i class="bi bi-exclamation-diamond me-1"></i> Morosos</a>
    <a href="{{ route('cuotas.remesas.index') }}" class="btn btn-outline-primary"><i class="bi bi-bank me-1"></i> Remesas</a>
@endsection

@section('contenido')
    @php
        $totalRecibos = array_sum(array_column($resumen, 'recibos'));
        $iconos = ['pendiente' => 'hourglass-split', 'cobrado' => 'check-circle-fill', 'devuelto' => 'arrow-return-left', 'anulado' => 'x-circle'];
    @endphp

    @if ($totalRecibos === 0)
        <div class="card mb-4">
            <div class="card-body text-center py-5">
                <i class="bi bi-receipt fs-1 text-muted d-block mb-2"></i>
                <h5>Todavía no se han generado los recibos de {{ $anio->nombre }}</h5>
                <p class="text-muted">Se crea un recibo por cada hermano activo con el importe que le corresponde. Los que tienen IBAN quedan como domiciliados; el resto, en efectivo.</p>
                @can('cuotas.editar')
                    <form method="post" action="{{ route('cuotas.cobro.generar') }}">
                        @csrf
                        <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                        <button class="btn btn-primary btn-lg"><i class="bi bi-magic me-1"></i> Generar recibos de {{ $anio->nombre }}</button>
                    </form>
                @endcan
            </div>
        </div>
    @else
        <div class="row g-3 mb-4">
            @foreach ($resumen as $estado => $dato)
                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('cuotas.cobro', ['anio_cofrade_id' => $anio->id, 'estado' => $estado]) }}" class="card tarjeta-dato tarjeta-accion h-100 {{ $filtro->estado === $estado ? 'border-primary' : '' }}">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="icono bg-{{ \App\Models\ReciboCuota::COLORES_ESTADO[$estado] }} bg-opacity-10 text-{{ \App\Models\ReciboCuota::COLORES_ESTADO[$estado] }}"><i class="bi bi-{{ $iconos[$estado] }}"></i></div>
                            <div>
                                <div class="valor fs-4">{{ $dato['recibos'] }}</div>
                                <div class="etiqueta">{{ \App\Models\ReciboCuota::ESTADOS[$estado] }} · @euros($dato['importe'])</div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3 align-items-end">
                    <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                    <div class="col-md-4">
                        <label class="form-label" for="q">Buscar</label>
                        <input class="form-control" id="q" name="q" value="{{ $filtro->texto }}" placeholder="Nº, nombre o nº de recibo">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="estado">Estado</label>
                        <select class="form-select" id="estado" name="estado">
                            <option value="">Todos</option>
                            @foreach (\App\Models\ReciboCuota::ESTADOS as $clave => $nombre)
                                <option value="{{ $clave }}" @selected($filtro->estado === $clave)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="forma_pago">Forma de pago</label>
                        <select class="form-select" id="forma_pago" name="forma_pago">
                            <option value="">Todas</option>
                            @foreach (\App\Models\ReciboCuota::FORMAS_PAGO as $clave => $nombre)
                                <option value="{{ $clave }}" @selected($filtro->formaPago === $clave)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                        <a href="{{ route('cuotas.cobro', ['anio_cofrade_id' => $anio->id]) }}" class="btn btn-outline-secondary flex-fill" title="Limpiar"><i class="bi bi-x-lg"></i></a>
                    </div>
                </form>
            </div>
        </div>

        @can('cuotas.editar')
            <form id="cobro-masivo" method="post" action="{{ route('cuotas.cobro.cobrar') }}" class="card mb-4">
                @csrf
                <div class="card-body d-flex flex-wrap align-items-end gap-3">
                    <div>
                        <label class="form-label" for="fecha-cobro">Fecha de cobro</label>
                        <input type="date" class="form-control" id="fecha-cobro" name="fecha" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                    </div>
                    <div>
                        <label class="form-label" for="forma-cobro">Forma de pago</label>
                        <select class="form-select" id="forma-cobro" name="forma_pago">
                            <option value="">La que tenga cada recibo</option>
                            @foreach (\App\Models\ReciboCuota::FORMAS_PAGO as $clave => $nombre)
                                <option value="{{ $clave }}">{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-success"><i class="bi bi-check2-all me-1"></i> Marcar seleccionados como cobrados</button>
                    <span class="form-text ms-auto">Marca las casillas de la tabla (o la de la cabecera para toda la página).</span>
                </div>
            </form>
        @endcan

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-receipt me-1"></i> Recibos ({{ $recibos->total() }})</span>
                @can('cuotas.editar')
                    <form method="post" action="{{ route('cuotas.cobro.generar') }}">
                        @csrf
                        <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Crea los recibos de los hermanos dados de alta después de generar los del año"><i class="bi bi-plus-lg me-1"></i> Añadir recibos de altas nuevas</button>
                    </form>
                @endcan
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        @can('cuotas.editar')
                            <th class="ps-3" style="width: 1%"><input class="form-check-input" type="checkbox" data-marcar-todos="ids[]" aria-label="Marcar todos"></th>
                        @endcan
                        <th>Recibo</th>
                        <th>Hermano</th>
                        <th class="text-end">Importe</th>
                        <th>Forma de pago</th>
                        <th>Estado</th>
                        <th class="text-end pe-3"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($recibos as $recibo)
                        <tr>
                            @can('cuotas.editar')
                                <td class="ps-3">
                                    @if ($recibo->cobrable())
                                        <input class="form-check-input" type="checkbox" name="ids[]" value="{{ $recibo->id }}" form="cobro-masivo" aria-label="Seleccionar recibo {{ $recibo->numero }}">
                                    @endif
                                </td>
                            @endcan
                            <td class="font-monospace small text-nowrap">{{ $recibo->numero }}</td>
                            <td>
                                <a href="{{ route('hermanos.show', $recibo->hermano_id) }}" class="text-body fw-semibold">{{ $recibo->hermano->nombre_listado }}</a>
                                <div class="small text-muted">Nº {{ $recibo->hermano->numero }}{{ $recibo->mayor_de_edad ? '' : ' · menor' }}</div>
                            </td>
                            <td class="text-end fw-semibold text-nowrap">
                                @euros($recibo->importe)
                                @can('cuotas.editar')
                                    @if ($recibo->cobrable() && ! ($recibo->remesa_id !== null && $recibo->estado === 'pendiente'))
                                        <button type="button" class="btn btn-link btn-sm p-0 ms-1 align-baseline" title="Cambiar importe" data-bs-toggle="modal" data-bs-target="#modal-importe"
                                                data-accion="{{ route('cuotas.cobro.importe', $recibo->id) }}" data-titulo="Importe del recibo {{ $recibo->numero }}" data-campo-importe="{{ $recibo->importe }}"><i class="bi bi-pencil small"></i></button>
                                    @endif
                                @endcan
                            </td>
                            <td>
                                @if ($recibo->cobrable() && $recibo->remesa_id === null)
                                    @can('cuotas.editar')
                                        <form method="post" action="{{ route('cuotas.cobro.forma-pago', $recibo->id) }}">
                                            @csrf
                                            <select name="forma_pago" class="form-select form-select-sm" data-autoenviar aria-label="Forma de pago">
                                                @foreach (\App\Models\ReciboCuota::FORMAS_PAGO as $clave => $nombre)
                                                    <option value="{{ $clave }}" @selected($recibo->forma_pago === $clave)>{{ $nombre }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        {{ $recibo->formaPagoNombre() }}
                                    @endcan
                                @else
                                    {{ $recibo->formaPagoNombre() }}
                                @endif
                                @if ($recibo->remesa)
                                    <a href="{{ route('cuotas.remesas.show', $recibo->remesa_id) }}" class="small d-block">{{ $recibo->remesa->referencia }}</a>
                                @endif
                            </td>
                            <td>
                                <span class="badge text-bg-{{ \App\Models\ReciboCuota::COLORES_ESTADO[$recibo->estado] ?? 'secondary' }}">{{ $recibo->estadoNombre() }}</span>
                                @if ($recibo->estado === 'cobrado' && $recibo->fecha_cobro)
                                    <div class="small text-muted">{{ $recibo->fecha_cobro->format('d/m/Y') }}</div>
                                @elseif ($recibo->estado === 'devuelto')
                                    <div class="small text-danger">{{ $recibo->motivoDevolucionNombre() }} · {{ $recibo->fecha_devolucion?->format('d/m/Y') }}</div>
                                @elseif ($recibo->observaciones)
                                    <div class="small text-muted">{{ $recibo->observaciones }}</div>
                                @endif
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                @if ($recibo->estado === 'cobrado')
                                    <a href="{{ route('cuotas.cobro.justificante', $recibo->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Justificante de pago"><i class="bi bi-receipt"></i></a>
                                @endif
                                @can('cuotas.editar')
                                    <div class="d-inline-flex gap-1">
                                        @if ($recibo->cobrable())
                                            <form method="post" action="{{ route('cuotas.cobro.cobrar') }}">
                                                @csrf
                                                <input type="hidden" name="ids[]" value="{{ $recibo->id }}">
                                                <input type="hidden" name="fecha" value="{{ now()->toDateString() }}">
                                                <button class="btn btn-sm btn-outline-success" data-bs-toggle="tooltip" title="Cobrado hoy"><i class="bi bi-check-lg"></i></button>
                                            </form>
                                        @endif
                                        @if ($recibo->estado === 'cobrado' || ($recibo->estado === 'pendiente' && $recibo->remesa_id !== null))
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-devolucion" data-accion="{{ route('cuotas.cobro.devolver', $recibo->id) }}" data-titulo="Devolución del recibo {{ $recibo->numero }}" title="Registrar devolución"><i class="bi bi-arrow-return-left"></i></button>
                                        @endif
                                        @if ($recibo->estado !== 'pendiente')
                                            <form method="post" action="{{ route('cuotas.cobro.pendiente', $recibo->id) }}" data-confirmar="¿Volver a dejar el recibo {{ $recibo->numero }} como pendiente?">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Volver a pendiente"><i class="bi bi-arrow-counterclockwise"></i></button>
                                            </form>
                                        @endif
                                        @if ($recibo->cobrable())
                                            <form method="post" action="{{ route('cuotas.cobro.anular', $recibo->id) }}" data-confirmar="¿Anular el recibo {{ $recibo->numero }}? No se cobrará ni contará como deuda.">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Anular"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No hay recibos con esos filtros.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($recibos->hasPages())
                <div class="card-footer bg-body">{{ $recibos->links() }}</div>
            @endif
        </div>

        @can('cuotas.editar')
            @include('cuotas._modal-devolucion')
            <div class="modal fade" id="modal-importe" tabindex="-1" aria-labelledby="titulo-modal-importe" aria-hidden="true" data-modal-accion>
                <div class="modal-dialog modal-sm">
                    <form class="modal-content" method="post" action="#">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="titulo-modal-importe" data-modal-titulo>Cambiar importe</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label" for="importe-recibo">Importe (€)</label>
                            <input type="number" step="0.01" min="0" class="form-control mb-3" id="importe-recibo" name="importe" required>
                            <label class="form-label" for="importe-motivo">Motivo (opcional)</label>
                            <input class="form-control" id="importe-motivo" name="observaciones" maxlength="255" placeholder="Ej.: descuento familiar">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button class="btn btn-primary">Guardar</button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan
    @endif
@endsection
