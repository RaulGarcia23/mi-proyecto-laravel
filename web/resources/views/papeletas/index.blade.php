@extends('layouts.app')

@section('titulo', 'Papeletas de sitio')
@section('migas', 'Estación de penitencia '.$anio->nombre.($estacion->fecha ? ' · '.$estacion->fecha->translatedFormat('l j \d\e F') : ''))

@section('acciones')
    <form method="get" class="d-flex gap-2">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $a)
                <option value="{{ $a->id }}" @selected($a->id === $anio->id)>{{ $a->nombre }}{{ $a->actual ? ' (actual)' : '' }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('papeletas.cortejo', ['anio_cofrade_id' => $anio->id]) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-diagram-3 me-1"></i> Cortejo PDF</a>
    <a href="{{ route('papeletas.cortejo', ['anio_cofrade_id' => $anio->id, 'formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    <a href="{{ route('papeletas.imprimir', ['anio_cofrade_id' => $anio->id] + array_filter(['sitio' => $filtro['sitio'], 'trono' => $filtro['trono'], 'pagada' => $filtro['pagada'] === null ? null : (int) $filtro['pagada'], 'q' => $filtro['texto']], fn ($v) => $v !== null)) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i> Imprimir papeletas</a>
@endsection

@section('contenido')
    @php
        $totalPapeletas = array_sum(array_column($resumen, 'papeletas'));
        $totalImporte = array_sum(array_column($resumen, 'importe'));
        $totalCobrado = array_sum(array_column($resumen, 'cobrado'));
    @endphp
    <div class="row g-4">
        <div class="col-xl-4 d-flex flex-column gap-4">
            @can('papeletas.editar')
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-ticket-perforated me-1"></i> Sacar papeleta</div>
                    <div class="card-body">
                        <form method="post" action="{{ route('papeletas.store') }}" class="row g-3">
                            @csrf
                            <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                            <div class="col-4">
                                <label class="form-label" for="numero">Nº hermano</label>
                                <input type="number" min="1" class="form-control @error('numero') is-invalid @enderror" id="numero" name="numero" required autofocus value="{{ old('numero') }}">
                            </div>
                            <div class="col-8">
                                <label class="form-label" for="sitio_cortejo_id">Sitio</label>
                                <select class="form-select" id="sitio_cortejo_id" name="sitio_cortejo_id" required>
                                    @foreach ($sitios as $sitio)
                                        <option value="{{ $sitio->id }}" @selected((int) old('sitio_cortejo_id') === $sitio->id)>{{ $sitio->nombre }}{{ (float) $sitio->precio > 0 ? ' · '.\App\Support\Moneda::formatear($sitio->precio) : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-7">
                                <label class="form-label" for="trono_id">Paso</label>
                                <select class="form-select" id="trono_id" name="trono_id">
                                    <option value="">—</option>
                                    @foreach ($tronos as $trono)
                                        <option value="{{ $trono->id }}" @selected((int) old('trono_id') === $trono->id)>{{ $trono->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-5">
                                <label class="form-label" for="tramo">Tramo</label>
                                <input type="number" min="1" max="99" class="form-control" id="tramo" name="tramo" value="{{ old('tramo') }}">
                            </div>
                            <div class="col-12 d-flex justify-content-between align-items-center">
                                <div class="form-check form-switch mb-0">
                                    <input type="hidden" name="pagada" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="pagada" name="pagada" value="1" checked>
                                    <label class="form-check-label" for="pagada">Pagada</label>
                                </div>
                                <button class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Emitir</button>
                            </div>
                        </form>
                        <hr>
                        <form method="post" action="{{ route('papeletas.costaleros') }}" data-confirmar="¿Crear papeleta (sin pagar) a todos los costaleros activos que aún no la tengan?">
                            @csrf
                            <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                            <button class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-people-fill me-1"></i> Crear papeletas de todos los costaleros</button>
                        </form>
                        <a href="{{ route('catalogos.listar', 'sitios-cortejo') }}" class="small d-block mt-2">Cambiar sitios, precios y plazas</a>
                    </div>
                </div>
            @endcan

            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-bar-chart me-1"></i> Resumen</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Sitio</th><th class="text-end">Papeletas</th><th class="text-end">Cobrado</th></tr></thead>
                        <tbody>
                        @forelse ($resumen as $fila)
                            <tr>
                                <td>{{ $fila['sitio'] }}</td>
                                <td class="text-end">{{ $fila['papeletas'] }}@if ($fila['pagadas'] < $fila['papeletas']) <span class="small text-danger">({{ $fila['papeletas'] - $fila['pagadas'] }} sin pagar)</span>@endif</td>
                                <td class="text-end">@euros($fila['cobrado'])</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted text-center py-3">Todavía no hay papeletas.</td></tr>
                        @endforelse
                        </tbody>
                        @if ($resumen !== [])
                            <tfoot class="fw-bold table-group-divider"><tr><td>Total</td><td class="text-end">{{ $totalPapeletas }}</td><td class="text-end">@euros($totalCobrado) <span class="small fw-normal text-muted d-block">de @euros($totalImporte)</span></td></tr></tfoot>
                        @endif
                    </table>
                </div>
                @can('tesoreria.editar')
                    <div class="card-footer bg-body">
                        @if ($estacion->movimiento_id)
                            <span class="small text-success"><i class="bi bi-check-circle me-1"></i> Recaudación registrada en tesorería.</span>
                        @elseif ($totalCobrado > 0)
                            <form method="post" action="{{ route('papeletas.ingreso') }}" class="d-flex gap-2" data-confirmar="¿Registrar {{ \App\Support\Moneda::formatear($totalCobrado) }} como ingreso en tesorería?">
                                @csrf
                                <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                                <select name="cuenta_id" class="form-select form-select-sm" aria-label="Cuenta">
                                    @foreach ($cuentas as $cuenta)
                                        <option value="{{ $cuenta->id }}">{{ $cuenta->nombre }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-success text-nowrap">Pasar a tesorería</button>
                            </form>
                        @endif
                    </div>
                @endcan
            </div>

            @can('papeletas.editar')
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-calendar-event me-1"></i> Estación de penitencia</div>
                    <div class="card-body">
                        <form method="post" action="{{ route('papeletas.estacion') }}" class="row g-2">
                            @csrf
                            @method('put')
                            <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                            <div class="col-12">
                                <label class="form-label small" for="fecha_estacion">Fecha</label>
                                <input type="date" class="form-control" id="fecha_estacion" name="fecha" value="{{ $estacion->fecha?->format('Y-m-d') }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small" for="hora_salida">Salida</label>
                                <input type="time" class="form-control" id="hora_salida" name="hora_salida" value="{{ $estacion->hora('hora_salida') }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small" for="hora_entrada">Entrada</label>
                                <input type="time" class="form-control" id="hora_entrada" name="hora_entrada" value="{{ $estacion->hora('hora_entrada') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small" for="observaciones_estacion">Indicaciones para la papeleta</label>
                                <textarea class="form-control" id="observaciones_estacion" name="observaciones" rows="2" maxlength="2000" placeholder="Ej.: Presentarse en la parroquia a las 18:30 con túnica y medalla.">{{ $estacion->observaciones }}</textarea>
                            </div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-primary">Guardar</button></div>
                        </form>
                    </div>
                </div>
            @endcan
        </div>

        <div class="col-xl-8">
            <div class="card mb-4">
                <div class="card-body">
                    <form method="get" class="row g-2 align-items-end">
                        <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                        <div class="col-md-4">
                            <label class="form-label small" for="q">Buscar</label>
                            <input class="form-control" id="q" name="q" value="{{ $filtro['texto'] }}" placeholder="Nº o nombre">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small" for="f-sitio">Sitio</label>
                            <select class="form-select" id="f-sitio" name="sitio">
                                <option value="">Todos</option>
                                @foreach ($sitios as $sitio)
                                    <option value="{{ $sitio->id }}" @selected($filtro['sitio'] === $sitio->id)>{{ $sitio->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small" for="f-trono">Paso</label>
                            <select class="form-select" id="f-trono" name="trono">
                                <option value="">Todos</option>
                                @foreach ($tronos as $trono)
                                    <option value="{{ $trono->id }}" @selected($filtro['trono'] === $trono->id)>{{ $trono->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small" for="f-pagada">Pago</label>
                            <select class="form-select" id="f-pagada" name="pagada">
                                <option value="">Todas</option>
                                <option value="1" @selected($filtro['pagada'] === true)>Pagadas</option>
                                <option value="0" @selected($filtro['pagada'] === false)>Sin pagar</option>
                            </select>
                        </div>
                        <div class="col-md-1"><button class="btn btn-primary w-100" aria-label="Filtrar"><i class="bi bi-funnel"></i></button></div>
                    </form>
                </div>
            </div>

            @can('papeletas.editar')
                <form id="pagar-masivo" method="post" action="{{ route('papeletas.pagar') }}">
                    @csrf
                    <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                </form>
            @endcan

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">{{ $papeletas->count() }} papeletas</span>
                    @can('papeletas.editar')
                        <button class="btn btn-sm btn-outline-success" form="pagar-masivo"><i class="bi bi-check2-all me-1"></i> Marcar seleccionadas como pagadas</button>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                        <tr>
                            @can('papeletas.editar')
                                <th style="width: 1%"><input class="form-check-input" type="checkbox" data-marcar-todos="ids[]" aria-label="Marcar todas"></th>
                            @endcan
                            <th>Nº</th><th>Hermano</th><th>Sitio</th><th>Paso · tramo</th><th class="text-end">Importe</th><th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($papeletas as $papeleta)
                            <tr>
                                @can('papeletas.editar')
                                    <td>
                                        @unless ($papeleta->pagada)
                                            <input class="form-check-input" type="checkbox" name="ids[]" value="{{ $papeleta->id }}" form="pagar-masivo" aria-label="Seleccionar papeleta {{ $papeleta->numero }}">
                                        @endunless
                                    </td>
                                @endcan
                                <td class="fw-semibold">{{ $papeleta->numero }}</td>
                                <td>
                                    <a href="{{ route('hermanos.show', $papeleta->hermano_id) }}" class="text-body">{{ $papeleta->hermano->nombre_listado }}</a>
                                    <div class="small text-muted">Nº {{ $papeleta->hermano->numero }}</div>
                                </td>
                                <td>{{ $papeleta->sitio->nombre }}</td>
                                <td class="small">{{ $papeleta->trono?->nombre ?? '—' }}{{ $papeleta->tramo ? ' · tramo '.$papeleta->tramo : '' }}</td>
                                <td class="text-end">
                                    @euros($papeleta->importe)
                                    <div>@if ($papeleta->pagada)<span class="badge text-bg-success">Pagada</span>@else<span class="badge text-bg-warning">Sin pagar</span>@endif</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('papeletas.pdf', $papeleta->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Imprimir"><i class="bi bi-printer"></i></a>
                                    @can('papeletas.editar')
                                        <a href="{{ route('papeletas.edit', $papeleta->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar"><i class="bi bi-pencil"></i></a>
                                        <form method="post" action="{{ route('papeletas.destroy', $papeleta->id) }}" class="d-inline" data-confirmar="¿Anular la papeleta nº {{ $papeleta->numero }}?">
                                            @csrf
                                            @method('delete')
                                            <button class="btn btn-sm btn-outline-danger" title="Anular"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-ticket-perforated fs-3 d-block mb-2"></i>No hay papeletas con esos filtros.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
