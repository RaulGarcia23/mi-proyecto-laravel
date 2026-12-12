@extends('layouts.app')

@section('titulo', 'Túnica '.$tunica->codigo)
@section('migas')
    <a href="{{ route('tunicas.index') }}">Túnicas</a>
@endsection

@section('acciones')
    @can('enseres.editar')
        <a href="{{ route('tunicas.edit', $tunica->id) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i> Editar</a>
    @endcan
@endsection

@section('contenido')
    @php($activo = $tunica->prestamoActivo)
    <div class="row g-4">
        <div class="col-lg-5 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5 text-muted fw-normal">Talla</dt><dd class="col-7 fw-semibold">{{ $tunica->talla }}</dd>
                        <dt class="col-5 text-muted fw-normal">Tipo</dt><dd class="col-7">{{ $tunica->tipo ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Estado</dt><dd class="col-7"><span class="badge text-bg-{{ \App\Models\Tunica::COLORES_ESTADO[$tunica->estado] ?? 'secondary' }}">{{ $tunica->estadoNombre() }}</span></dd>
                        @if ($tunica->observaciones)
                            <dt class="col-5 text-muted fw-normal">Observaciones</dt><dd class="col-7 mb-0">{{ $tunica->observaciones }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            @if ($activo)
                <div class="card border-primary">
                    <div class="card-header fw-semibold"><i class="bi bi-person-check me-1"></i> La tiene</div>
                    <div class="card-body">
                        <a href="{{ route('hermanos.show', $activo->hermano_id) }}" class="fw-semibold fs-5 text-body">{{ $activo->hermano->nombre_completo }}</a>
                        <div class="small text-muted mb-3">nº {{ $activo->hermano->numero }} · {{ $activo->hermano->telefono }} · entregada el {{ $activo->fecha_entrega->format('d/m/Y') }}@if ((float) $activo->fianza > 0) · fianza @euros($activo->fianza)@endif</div>
                        @can('enseres.editar')
                            <form method="post" action="{{ route('tunicas.devolver', $activo->id) }}" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-sm-6">
                                    <label class="form-label small" for="fecha_devolucion">Fecha de devolución</label>
                                    <input type="date" class="form-control form-control-sm" id="fecha_devolucion" name="fecha_devolucion" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                                </div>
                                <div class="col-sm-6">
                                    @if ((float) $activo->fianza > 0)
                                        <div class="form-check mb-1">
                                            <input type="hidden" name="fianza_devuelta" value="0">
                                            <input class="form-check-input" type="checkbox" id="fianza_devuelta" name="fianza_devuelta" value="1" checked>
                                            <label class="form-check-label small" for="fianza_devuelta">Devolver la fianza</label>
                                        </div>
                                    @endif
                                </div>
                                <div class="col-12">
                                    <input class="form-control form-control-sm" name="observaciones" maxlength="500" placeholder="Observaciones (manchas, arreglos…)" aria-label="Observaciones">
                                </div>
                                <div class="col-12"><button class="btn btn-sm btn-success"><i class="bi bi-box-arrow-in-down me-1"></i> Registrar devolución</button></div>
                            </form>
                        @endcan
                    </div>
                </div>
            @elseif ($tunica->estado !== 'baja')
                @can('enseres.editar')
                    <div class="card">
                        <div class="card-header fw-semibold"><i class="bi bi-box-arrow-up-right me-1"></i> Entregar a un hermano</div>
                        <div class="card-body">
                            <form method="post" action="{{ route('tunicas.prestar', $tunica->id) }}" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-12">
                                    <label class="form-label small" for="numero">Hermano</label>
                                    <x-selector-hermano campo="numero" requerido autofocus />
                                </div>
                                <div class="col-6">
                                    <label class="form-label small" for="fecha_entrega">Fecha</label>
                                    <input type="date" class="form-control" id="fecha_entrega" name="fecha_entrega" value="{{ old('fecha_entrega', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small" for="fianza">Fianza (€)</label>
                                    <input type="number" step="0.01" min="0" class="form-control" id="fianza" name="fianza" value="{{ old('fianza', 0) }}">
                                </div>
                                <div class="col-12">
                                    <input class="form-control form-control-sm" name="observaciones" maxlength="500" placeholder="Observaciones" aria-label="Observaciones" value="{{ old('observaciones') }}">
                                </div>
                                <div class="col-12"><button class="btn btn-primary btn-sm">Entregar</button></div>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Historial</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Año</th><th>Hermano</th><th>Entrega</th><th>Devolución</th><th class="text-end">Fianza</th>@can('enseres.editar')<th></th>@endcan</tr></thead>
                        <tbody>
                        @forelse ($tunica->prestamos as $prestamo)
                            <tr>
                                <td>{{ $prestamo->anioCofrade->nombre }}</td>
                                <td><a href="{{ route('hermanos.show', $prestamo->hermano_id) }}" class="text-body">{{ $prestamo->hermano->nombre_listado }}</a>@if ($prestamo->observaciones)<div class="small text-muted">{{ $prestamo->observaciones }}</div>@endif</td>
                                <td>{{ $prestamo->fecha_entrega->format('d/m/Y') }}</td>
                                <td>{!! $prestamo->fecha_devolucion ? e($prestamo->fecha_devolucion->format('d/m/Y')) : '<span class="badge text-bg-primary">Prestada</span>' !!}</td>
                                <td class="text-end text-nowrap">
                                    @if ((float) $prestamo->fianza > 0)
                                        @euros($prestamo->fianza)
                                        @if ($prestamo->fianza_devuelta)
                                            <i class="bi bi-check2-circle text-success" title="Devuelta"></i>
                                        @elseif ($prestamo->fecha_devolucion)
                                            @can('enseres.editar')
                                                <form method="post" action="{{ route('tunicas.fianza', $prestamo->id) }}" class="d-inline">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-warning py-0" title="Marcar fianza como devuelta">Devolver</button>
                                                </form>
                                            @endcan
                                        @endif
                                    @endif
                                </td>
                                @can('enseres.editar')
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0" title="Corregir" data-bs-toggle="modal" data-bs-target="#modal-prestamo-tunica"
                                                data-accion="{{ route('tunicas.prestamos.update', $prestamo->id) }}" data-titulo="Corregir el préstamo a {{ $prestamo->hermano->nombre_completo }}"
                                                data-campo-fecha_entrega="{{ $prestamo->fecha_entrega->format('Y-m-d') }}" data-campo-fecha_devolucion="{{ $prestamo->fecha_devolucion?->format('Y-m-d') }}"
                                                data-campo-fianza="{{ $prestamo->fianza }}" data-campo-fianza_devuelta="{{ $prestamo->fianza_devuelta ? '1' : '0' }}" data-campo-observaciones="{{ $prestamo->observaciones }}"><i class="bi bi-pencil"></i></button>
                                        <form method="post" action="{{ route('tunicas.prestamos.destroy', $prestamo->id) }}" class="d-inline" data-confirmar="¿Eliminar este préstamo del historial? Si la túnica sigue prestada, quedará disponible.">
                                            @csrf
                                            @method('delete')
                                            <button class="btn btn-sm btn-outline-danger py-0" title="Eliminar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Todavía no se ha prestado.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @can('enseres.editar')
        <div class="modal fade" id="modal-prestamo-tunica" tabindex="-1" aria-labelledby="titulo-modal-prestamo-tunica" aria-hidden="true" data-modal-accion>
            <div class="modal-dialog">
                <form class="modal-content" method="post" action="#">
                    @csrf
                    @method('put')
                    <div class="modal-header">
                        <h5 class="modal-title" id="titulo-modal-prestamo-tunica" data-modal-titulo>Corregir préstamo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-6">
                            <label class="form-label" for="pt-fecha_entrega">Entregada el</label>
                            <input type="date" class="form-control" id="pt-fecha_entrega" name="fecha_entrega" max="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="pt-fecha_devolucion">Devuelta el</label>
                            <input type="date" class="form-control" id="pt-fecha_devolucion" name="fecha_devolucion" max="{{ now()->toDateString() }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="pt-fianza">Fianza (€)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="pt-fianza" name="fianza">
                        </div>
                        <div class="col-6 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input type="hidden" name="fianza_devuelta" value="0">
                                <input class="form-check-input" type="checkbox" id="pt-fianza_devuelta" name="fianza_devuelta" value="1">
                                <label class="form-check-label" for="pt-fianza_devuelta">Fianza devuelta</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="pt-observaciones">Observaciones</label>
                            <input class="form-control" id="pt-observaciones" name="observaciones" maxlength="500">
                            <div class="form-text">Deja «Devuelta el» vacío si la sigue teniendo. Si te equivocaste de hermano, elimina el préstamo y vuelve a entregarla.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection
