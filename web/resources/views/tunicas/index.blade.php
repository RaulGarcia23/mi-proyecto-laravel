@extends('layouts.app')

@section('titulo', 'Túnicas')
@section('migas', $tunicas->count().' túnicas')

@section('acciones')
    <a href="{{ route('tunicas.prestadas') }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> Prestadas</a>
    <a href="{{ route('tunicas.prestadas', ['formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @can('enseres.editar')
        <a href="{{ route('tunicas.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Añadir túnicas</a>
    @endcan
@endsection

@section('contenido')
    @if ($solicitudes->isNotEmpty())
        <div class="card mb-4 border-primary">
            <div class="card-header fw-semibold"><i class="bi bi-inbox me-1"></i> Peticiones de túnica desde la zona de hermanos ({{ $solicitudes->count() }})</div>
            <ul class="list-group list-group-flush">
                @foreach ($solicitudes as $peticion)
                    <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span>
                            <span class="fw-semibold">nº {{ $peticion->hermano->numero }} · {{ $peticion->hermano->nombre_listado }}</span>
                            <span class="small text-muted d-block">
                                {{ $peticion->created_at?->format('d/m/Y') }}
                                · talla {{ $peticion->talla ?? 'sin indicar' }}{{ $peticion->altura_cm ? ' · '.$peticion->altura_cm.' cm' : '' }}{{ $peticion->observaciones ? ' · «'.$peticion->observaciones.'»' : '' }}
                            </span>
                        </span>
                        @can('enseres.editar')
                            <span class="d-flex gap-1">
                                @if ($peticion->talla)
                                    <a href="{{ route('tunicas.index', ['talla' => $peticion->talla, 'prestadas' => 0]) }}" class="btn btn-sm btn-outline-primary">Ver libres de su talla</a>
                                @endif
                                <form method="post" action="{{ route('tunicas.solicitudes.cerrar', [$peticion->id, 'atendida']) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="tooltip" title="Ya está preparada o prestada"><i class="bi bi-check-lg"></i></button>
                                </form>
                                <form method="post" action="{{ route('tunicas.solicitudes.cerrar', [$peticion->id, 'descartada']) }}" data-confirmar="¿Descartar esta petición de túnica?">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary" title="Descartar"><i class="bi bi-x-lg"></i></button>
                                </form>
                            </span>
                        @endcan
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="row g-4">
        <div class="col-xl-4 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-rulers me-1"></i> Por tallas</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Talla</th><th class="text-center">Total</th><th class="text-center">Libres</th><th class="text-center">Prestadas</th><th class="text-center" title="Necesitan arreglo">Arreglo</th></tr></thead>
                        <tbody>
                        @forelse ($resumen as $fila)
                            <tr>
                                <td><a href="{{ route('tunicas.index', ['talla' => $fila['talla']]) }}" class="fw-semibold text-body">{{ $fila['talla'] }}</a></td>
                                <td class="text-center">{{ $fila['total'] }}</td>
                                <td class="text-center"><span class="badge text-bg-{{ $fila['disponibles'] > 0 ? 'success' : 'secondary' }}">{{ $fila['disponibles'] }}</span></td>
                                <td class="text-center">{{ $fila['prestadas'] }}</td>
                                <td class="text-center">{{ $fila['arreglar'] ?: '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Sin túnicas.</td></tr>
                        @endforelse
                        </tbody>
                        @if (count($resumen) > 1)
                            <tfoot class="fw-semibold">
                                <tr>
                                    <td>Total</td>
                                    <td class="text-center">{{ array_sum(array_column($resumen, 'total')) }}</td>
                                    <td class="text-center">{{ array_sum(array_column($resumen, 'disponibles')) }}</td>
                                    <td class="text-center">{{ array_sum(array_column($resumen, 'prestadas')) }}</td>
                                    <td class="text-center">{{ array_sum(array_column($resumen, 'arreglar')) ?: '' }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
            @if ($fianzas > 0)
                <div class="alert alert-warning d-flex align-items-center gap-2 mb-0">
                    <i class="bi bi-cash-coin fs-5"></i>
                    <div>Fianzas cobradas pendientes de devolver: <strong>@euros($fianzas)</strong></div>
                </div>
            @endif
        </div>

        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-body">
                    <form method="get" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small" for="q">Buscar</label>
                            <input type="search" class="form-control form-control-sm" id="q" name="q" value="{{ $filtro['texto'] }}" placeholder="Código, tipo, hermano…">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small" for="talla">Talla</label>
                            <select class="form-select form-select-sm" id="talla" name="talla">
                                <option value="">Todas</option>
                                @foreach ($tallas as $talla)
                                    <option value="{{ $talla }}" @selected($filtro['talla'] === $talla)>{{ $talla }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small" for="prestadas">Situación</label>
                            <select class="form-select form-select-sm" id="prestadas" name="prestadas">
                                <option value="">Todas</option>
                                <option value="0" @selected($filtro['prestadas'] === false)>Libres</option>
                                <option value="1" @selected($filtro['prestadas'] === true)>Prestadas</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small" for="estado">Estado</label>
                            <select class="form-select form-select-sm" id="estado" name="estado">
                                <option value="">En uso</option>
                                @foreach (\App\Models\Tunica::ESTADOS as $clave => $texto)
                                    <option value="{{ $clave }}" @selected($filtro['estado'] === $clave)>{{ $texto }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2 d-flex gap-1">
                            <button class="btn btn-sm btn-primary flex-fill" aria-label="Filtrar"><i class="bi bi-funnel"></i></button>
                            <a href="{{ route('tunicas.index') }}" class="btn btn-sm btn-outline-secondary" aria-label="Limpiar"><i class="bi bi-x-lg"></i></a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Túnica</th><th>Talla</th><th>Tipo</th><th>Estado</th><th>La tiene</th></tr></thead>
                        <tbody>
                        @forelse ($tunicas as $tunica)
                            <tr>
                                <td><a href="{{ route('tunicas.show', $tunica->id) }}" class="fw-semibold text-body font-monospace">{{ $tunica->codigo }}</a></td>
                                <td>{{ $tunica->talla }}</td>
                                <td class="small">{{ $tunica->tipo }}</td>
                                <td><span class="badge text-bg-{{ \App\Models\Tunica::COLORES_ESTADO[$tunica->estado] ?? 'secondary' }}">{{ $tunica->estadoNombre() }}</span></td>
                                <td>
                                    @if ($tunica->prestamoActivo)
                                        <a href="{{ route('hermanos.show', $tunica->prestamoActivo->hermano_id) }}" class="text-body">{{ $tunica->prestamoActivo->hermano->nombre_listado }}</a>
                                        <div class="small text-muted">nº {{ $tunica->prestamoActivo->hermano->numero }} · desde {{ $tunica->prestamoActivo->fecha_entrega->format('d/m/Y') }}</div>
                                    @else
                                        <span class="text-muted small">Libre</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-person-standing-dress fs-3 d-block mb-2"></i>No hay túnicas con estos filtros.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
