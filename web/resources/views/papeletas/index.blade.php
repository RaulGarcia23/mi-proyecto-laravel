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
    <a href="{{ route('papeletas.cortejo', $filtroQuery + ['formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    <a href="{{ route('papeletas.imprimir', $filtroQuery) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i> Imprimir papeletas</a>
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
                            <div class="col-12">
                                <label class="form-label" for="numero">Hermano</label>
                                <x-selector-hermano campo="numero" requerido autofocus />
                            </div>
                            <div class="col-12">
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
                            <div class="col-12 small fw-semibold mt-3">Solicitudes desde la zona de hermanos</div>
                            <div class="col-6">
                                <label class="form-label small" for="solicitudes_desde">Desde</label>
                                <input type="date" class="form-control" id="solicitudes_desde" name="solicitudes_desde" value="{{ $estacion->solicitudes_desde?->format('Y-m-d') }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small" for="solicitudes_hasta">Hasta</label>
                                <input type="date" class="form-control" id="solicitudes_hasta" name="solicitudes_hasta" value="{{ $estacion->solicitudes_hasta?->format('Y-m-d') }}">
                            </div>
                            <div class="col-12 form-text mt-0">Sin fecha «desde» el plazo está cerrado.@if ($estacion->solicitudesAbiertas()) <span class="text-success">Ahora mismo está abierto.</span>@endif</div>
                            <div class="col-12 mt-3">
                                <label class="form-label small" for="itinerario">Itinerario para la web</label>
                                <textarea class="form-control form-control-sm font-monospace" id="itinerario" name="itinerario" rows="6" maxlength="5000" placeholder="18:30 Salida de la parroquia&#10;19:15 Plaza Mayor&#10;20:00 Carrera oficial">{{ $estacion->itinerario }}</textarea>
                                <div class="form-text">Una línea por punto: la hora y el lugar. Sale en la página <a href="{{ route('web.semana-santa') }}" target="_blank">Semana Santa</a> de la web.</div>
                            </div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-primary">Guardar</button></div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-diagram-3 me-1"></i> Organizar el cortejo</div>
                    <div class="card-body">
                        <p class="small text-muted">Reparte automáticamente en tramos y parejas a los hermanos de un paso. Después puedes retocar cada papeleta a mano.</p>
                        <form method="post" action="{{ route('papeletas.organizar') }}" class="row g-2" data-confirmar="¿Reorganizar los tramos de ese paso? Se cambiarán el tramo y la pareja de esas papeletas.">
                            @csrf
                            <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                            <div class="col-12">
                                <label class="form-label small" for="org-trono">Paso</label>
                                <select class="form-select form-select-sm" id="org-trono" name="trono_id" required>
                                    @foreach ($tronos as $trono)
                                        <option value="{{ $trono->id }}" @selected((int) old('trono_id') === $trono->id)>{{ $trono->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <span class="form-label small d-block">Sitios que se reparten</span>
                                @foreach ($sitios->filter(fn ($s) => $s->requiere_paso) as $sitio)
                                    <div class="form-check form-check-inline small">
                                        <input class="form-check-input" type="checkbox" id="org-sitio-{{ $sitio->id }}" name="sitios[]" value="{{ $sitio->id }}" @checked($sitio->solicitable && ! str_starts_with(mb_strtolower($sitio->nombre), 'costaler'))>
                                        <label class="form-check-label" for="org-sitio-{{ $sitio->id }}">{{ $sitio->nombre }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="col-6">
                                <label class="form-label small" for="org-tramos">Nº de tramos</label>
                                <input type="number" min="1" max="50" class="form-control form-control-sm" id="org-tramos" name="tramos" value="{{ old('tramos', 4) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small" for="org-primer">Empezar en el tramo</label>
                                <input type="number" min="1" max="99" class="form-control form-control-sm" id="org-primer" name="primer_tramo" value="{{ old('primer_tramo', 1) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small" for="org-criterio">Ordenar por</label>
                                <select class="form-select form-select-sm" id="org-criterio" name="criterio">
                                    @foreach (\App\Services\EstacionService::CRITERIOS_CORTEJO as $clave => $nombre)
                                        <option value="{{ $clave }}" @selected(old('criterio') === $clave)>{{ $nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch small">
                                    <input type="hidden" name="antiguos_cerca" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="org-antiguos" name="antiguos_cerca" value="1" checked>
                                    <label class="form-check-label" for="org-antiguos">Los hermanos más antiguos, más cerca del paso</label>
                                </div>
                                <div class="form-check form-switch small">
                                    <input type="hidden" name="solo_sin_tramo" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="org-sin-tramo" name="solo_sin_tramo" value="1">
                                    <label class="form-check-label" for="org-sin-tramo">Solo las papeletas que aún no tienen tramo</label>
                                </div>
                            </div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100"><i class="bi bi-magic me-1"></i> Organizar</button></div>
                        </form>
                    </div>
                </div>
            @endcan
        </div>

        <div class="col-xl-8">
            @if ($solicitudes->isNotEmpty())
                <div class="card mb-4 border-warning">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="fw-semibold"><i class="bi bi-inbox me-1"></i> {{ $solicitudes->count() === 1 ? '1 solicitud' : $solicitudes->count().' solicitudes' }} desde la zona de hermanos</span>
                        @can('papeletas.editar')
                            <form id="aceptar-solicitudes" method="post" action="{{ route('papeletas.solicitudes.aceptar-varias') }}" data-confirmar="¿Aceptar las solicitudes marcadas? Se emitirá su papeleta sin pagar y sin tramo." data-confirmar-boton="Aceptar">
                                @csrf
                                <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                                <button class="btn btn-sm btn-outline-success"><i class="bi bi-check2-all me-1"></i> Aceptar marcadas</button>
                            </form>
                        @endcan
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr>@can('papeletas.editar')<th style="width: 1%"><input class="form-check-input" type="checkbox" data-marcar-todos="solicitudes[]" aria-label="Marcar todas las solicitudes"></th>@endcan<th>Hermano</th><th>Pide</th><th>Enviada</th>@can('papeletas.editar')<th></th>@endcan</tr></thead>
                            <tbody>
                            @foreach ($solicitudes as $solicitud)
                                <tr>
                                    @can('papeletas.editar')
                                        <td><input class="form-check-input" type="checkbox" name="solicitudes[]" value="{{ $solicitud->id }}" form="aceptar-solicitudes" aria-label="Marcar la solicitud de {{ $solicitud->hermano->nombre_completo }}"></td>
                                    @endcan
                                    <td>
                                        @can('hermanos.ver')
                                            <a href="{{ route('hermanos.show', $solicitud->hermano_id) }}" class="text-body">{{ $solicitud->hermano->nombre_listado }}</a>
                                        @else
                                            {{ $solicitud->hermano->nombre_listado }}
                                        @endcan
                                        <div class="small text-muted">Nº {{ $solicitud->hermano->numero }}</div>
                                    </td>
                                    <td>
                                        {{ $solicitud->sitio->nombre }}{{ $solicitud->trono ? ' · '.$solicitud->trono->nombre : '' }}
                                        @if ($solicitud->observaciones)<div class="small text-muted">{{ $solicitud->observaciones }}</div>@endif
                                    </td>
                                    <td class="small text-nowrap">{{ $solicitud->created_at?->format('d/m/Y H:i') }}</td>
                                    @can('papeletas.editar')
                                        <td class="text-end">
                                            <form method="post" action="{{ route('papeletas.solicitudes.aceptar', $solicitud->id) }}" class="d-inline-flex gap-1 align-items-center">
                                                @csrf
                                                <input type="number" min="1" max="99" name="tramo" class="form-control form-control-sm" style="width: 5.5rem" placeholder="Tramo" aria-label="Tramo">
                                                <button class="btn btn-sm btn-outline-success text-nowrap"><i class="bi bi-check-lg me-1"></i>Aceptar</button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Rechazar" data-bs-toggle="modal" data-bs-target="#modal-rechazar"
                                                    data-accion="{{ route('papeletas.solicitudes.rechazar', $solicitud->id) }}" data-titulo="Rechazar la solicitud de {{ $solicitud->hermano->nombre_completo }}"><i class="bi bi-x-lg"></i></button>
                                        </td>
                                    @endcan
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @can('papeletas.editar')
                    <div class="modal fade" id="modal-rechazar" tabindex="-1" aria-labelledby="titulo-modal-rechazar" aria-hidden="true" data-modal-accion>
                        <div class="modal-dialog">
                            <form class="modal-content" method="post" action="#">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title" id="titulo-modal-rechazar" data-modal-titulo>Rechazar solicitud</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                </div>
                                <div class="modal-body">
                                    <label class="form-label" for="motivo-rechazo">Motivo (lo verá el hermano)</label>
                                    <textarea class="form-control" id="motivo-rechazo" name="motivo" rows="3" maxlength="255" placeholder="Ej.: ya no quedan varas; puedes pedir cirio en el mismo tramo."></textarea>
                                    <div class="form-text">Después podrá enviar otra solicitud mientras el plazo siga abierto.</div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                                    <button class="btn btn-danger"><i class="bi bi-x-lg me-1"></i> Rechazar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif

            @if ($rechazadas->isNotEmpty())
                <details class="card mb-4">
                    <summary class="card-header fw-semibold small">{{ $rechazadas->count() === 1 ? '1 solicitud rechazada' : $rechazadas->count().' solicitudes rechazadas' }}</summary>
                    <ul class="list-group list-group-flush">
                        @foreach ($rechazadas as $rechazada)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2 small">
                                <span>
                                    <strong>{{ $rechazada->hermano->nombre_listado }}</strong> · {{ $rechazada->sitio->nombre }}{{ $rechazada->trono ? ' · '.$rechazada->trono->nombre : '' }}
                                    @if ($rechazada->motivo)<span class="text-muted d-block">{{ $rechazada->motivo }}</span>@endif
                                </span>
                                @can('papeletas.editar')
                                    <form method="post" action="{{ route('papeletas.solicitudes.recuperar', $rechazada->id) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-arrow-counterclockwise me-1"></i> Recuperar</button>
                                    </form>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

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
                        <div class="d-flex flex-wrap gap-2">
                            <form method="post" action="{{ route('papeletas.renumerar') }}" class="d-flex gap-1" data-confirmar="¿Cambiar el número de todas las papeletas de este año? Se mantiene el orden actual.">
                                @csrf
                                <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                                <input type="number" min="1" max="99999" name="desde" class="form-control form-control-sm" style="width: 6rem" value="1" aria-label="Renumerar desde el número" title="Renumerar todas desde este número">
                                <button class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-sort-numeric-down me-1"></i> Renumerar</button>
                            </form>
                            <button class="btn btn-sm btn-outline-success" form="pagar-masivo"><i class="bi bi-check2-all me-1"></i> Marcar seleccionadas como pagadas</button>
                        </div>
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
                                    @can('hermanos.ver')
                                        <a href="{{ route('hermanos.show', $papeleta->hermano_id) }}" class="text-body">{{ $papeleta->hermano->nombre_listado }}</a>
                                    @else
                                        {{ $papeleta->hermano->nombre_listado }}
                                    @endcan
                                    <div class="small text-muted">Nº {{ $papeleta->hermano->numero }}</div>
                                </td>
                                <td>{{ $papeleta->sitio->nombre }}</td>
                                <td class="small">{{ $papeleta->trono?->nombre ?? '—' }}{{ $papeleta->tramo ? ' · tramo '.$papeleta->tramo : '' }}{{ $papeleta->orden ? ' · pareja '.(int) ceil($papeleta->orden / 2) : '' }}</td>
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
