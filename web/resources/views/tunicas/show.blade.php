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
                                <div class="col-4">
                                    <label class="form-label small" for="numero">Nº hermano</label>
                                    <input type="number" min="1" class="form-control @error('numero') is-invalid @enderror" id="numero" name="numero" required value="{{ old('numero') }}" autofocus>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small" for="fecha_entrega">Fecha</label>
                                    <input type="date" class="form-control" id="fecha_entrega" name="fecha_entrega" value="{{ old('fecha_entrega', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
                                </div>
                                <div class="col-4">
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
                        <thead><tr><th>Año</th><th>Hermano</th><th>Entrega</th><th>Devolución</th><th class="text-end">Fianza</th></tr></thead>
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
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Todavía no se ha prestado.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
