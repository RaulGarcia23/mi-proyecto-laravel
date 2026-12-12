@extends('layouts.app')

@section('titulo', $enser->nombre)
@section('migas')
    <a href="{{ route('enseres.index') }}">Inventario</a> / {{ $enser->codigo }}
@endsection

@section('acciones')
    @can('enseres.editar')
        <a href="{{ route('enseres.edit', $enser->id) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> Editar</a>
        <form method="post" action="{{ route('enseres.destroy', $enser->id) }}" data-confirmar="¿Eliminar «{{ $enser->nombre }}» del inventario? Si solo ya no se usa, mejor cámbialo a «De baja».">
            @csrf
            @method('delete')
            <button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
        </form>
    @endcan
@endsection

@section('contenido')
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                @if ($enser->foto)
                    <img src="{{ route('enseres.foto', $enser->id) }}" alt="{{ $enser->nombre }}" class="card-img-top">
                @else
                    <div class="card-img-top bg-body-tertiary d-grid text-muted" style="height: 220px; place-items: center"><i class="bi bi-box-seam fs-1"></i></div>
                @endif
                <div class="card-body">
                    <span class="badge text-bg-{{ \App\Models\Enser::COLORES_ESTADO[$enser->estado] ?? 'secondary' }} mb-2">{{ $enser->estadoNombre() }}</span>
                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted fw-normal">Código</dt><dd class="col-7 font-monospace">{{ $enser->codigo }}</dd>
                        <dt class="col-5 text-muted fw-normal">Categoría</dt><dd class="col-7">{{ $enser->categoria ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Ubicación</dt><dd class="col-7">{{ $enser->ubicacion ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Cantidad</dt><dd class="col-7">{{ $enser->cantidad }}</dd>
                        <dt class="col-5 text-muted fw-normal">Adquisición</dt><dd class="col-7">{{ $enser->fecha_adquisicion?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Valor</dt><dd class="col-7">{{ $enser->valor !== null ? \App\Support\Moneda::formatear($enser->valor).($enser->cantidad > 1 ? ' / ud.' : '') : '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Procedencia</dt><dd class="col-7 mb-0">{{ $enser->procedencia ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-8 d-flex flex-column gap-4">
            @if ($enser->descripcion || $enser->observaciones)
                <div class="card">
                    <div class="card-body">
                        @if ($enser->descripcion)
                            <h6 class="fw-semibold">Descripción</h6>
                            <p style="white-space: pre-line">{{ $enser->descripcion }}</p>
                        @endif
                        @if ($enser->observaciones)
                            <h6 class="fw-semibold">Observaciones</h6>
                            <p class="mb-0" style="white-space: pre-line">{{ $enser->observaciones }}</p>
                        @endif
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-box-arrow-up-right me-1"></i> Préstamos</div>
                <div class="card-body">
                    @if ($enser->prestamoActivo)
                        @php($prestamo = $enser->prestamoActivo)
                        <div class="alert {{ $prestamo->retrasado() ? 'alert-danger' : 'alert-warning' }}">
                            Prestado a <strong>{{ $prestamo->prestado_a }}</strong> desde el {{ $prestamo->fecha_salida->format('d/m/Y') }}{{ $prestamo->contacto ? ' ('.$prestamo->contacto.')' : '' }}.
                            @if ($prestamo->fecha_prevista)
                                Devolución prevista: {{ $prestamo->fecha_prevista->format('d/m/Y') }}{{ $prestamo->retrasado() ? ' — ¡retrasado!' : '' }}.
                            @endif
                        </div>
                        @can('enseres.editar')
                            <form method="post" action="{{ route('enseres.devolver', $enser->id) }}" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-sm-4">
                                    <label class="form-label" for="fecha_devolucion">Devuelto el</label>
                                    <input type="date" class="form-control" id="fecha_devolucion" name="fecha_devolucion" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                                </div>
                                <div class="col-sm-5">
                                    <label class="form-label" for="observaciones_devolucion">Observaciones</label>
                                    <input class="form-control" id="observaciones_devolucion" name="observaciones" maxlength="500" placeholder="Estado en que vuelve…">
                                </div>
                                <div class="col-sm-3">
                                    <button class="btn btn-success w-100"><i class="bi bi-box-arrow-in-down-left me-1"></i> Devuelto</button>
                                </div>
                            </form>
                        @endcan
                    @elseif ($enser->estado !== 'baja')
                        @can('enseres.editar')
                            <form method="post" action="{{ route('enseres.prestar', $enser->id) }}" class="row g-2">
                                @csrf
                                <div class="col-md-6">
                                    <label class="form-label" for="prestado_a">Prestar a</label>
                                    <input class="form-control" id="prestado_a" name="prestado_a" maxlength="150" required placeholder="Hermandad, parroquia, persona…">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="contacto">Contacto</label>
                                    <input class="form-control" id="contacto" name="contacto" maxlength="150" placeholder="Teléfono o persona responsable">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="fecha_salida">Fecha de salida</label>
                                    <input type="date" class="form-control" id="fecha_salida" name="fecha_salida" value="{{ now()->toDateString() }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="fecha_prevista">Devolución prevista</label>
                                    <input type="date" class="form-control" id="fecha_prevista" name="fecha_prevista">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button class="btn btn-warning w-100"><i class="bi bi-box-arrow-up-right me-1"></i> Registrar préstamo</button>
                                </div>
                                <div class="col-12">
                                    <input class="form-control" name="observaciones" maxlength="500" placeholder="Observaciones (opcional)" aria-label="Observaciones del préstamo">
                                </div>
                            </form>
                        @else
                            <p class="text-muted mb-0">Disponible.</p>
                        @endcan
                    @endif
                </div>
                @if ($enser->prestamos->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th class="ps-3">Prestado a</th><th>Salida</th><th>Prevista</th><th>Devuelto</th><th>Observaciones</th>@can('enseres.editar')<th class="pe-3"></th>@endcan</tr></thead>
                            <tbody>
                            @foreach ($enser->prestamos as $historico)
                                <tr>
                                    <td class="ps-3">{{ $historico->prestado_a }}<div class="small text-muted">{{ $historico->contacto }}</div></td>
                                    <td>{{ $historico->fecha_salida->format('d/m/Y') }}</td>
                                    <td>{{ $historico->fecha_prevista?->format('d/m/Y') ?? '—' }}</td>
                                    <td>{!! $historico->fecha_devolucion ? e($historico->fecha_devolucion->format('d/m/Y')) : '<span class="badge text-bg-warning">Fuera</span>' !!}</td>
                                    <td class="small">{{ $historico->observaciones }}</td>
                                    @can('enseres.editar')
                                        <td class="pe-3 text-end text-nowrap">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" title="Corregir" data-bs-toggle="modal" data-bs-target="#modal-prestamo-enser"
                                                    data-accion="{{ route('enseres.prestamos.update', $historico->id) }}" data-titulo="Corregir el préstamo a {{ $historico->prestado_a }}"
                                                    data-campo-prestado_a="{{ $historico->prestado_a }}" data-campo-contacto="{{ $historico->contacto }}"
                                                    data-campo-fecha_salida="{{ $historico->fecha_salida->format('Y-m-d') }}" data-campo-fecha_prevista="{{ $historico->fecha_prevista?->format('Y-m-d') }}"
                                                    data-campo-fecha_devolucion="{{ $historico->fecha_devolucion?->format('Y-m-d') }}" data-campo-observaciones="{{ $historico->observaciones }}"><i class="bi bi-pencil"></i></button>
                                            <form method="post" action="{{ route('enseres.prestamos.destroy', $historico->id) }}" class="d-inline" data-confirmar="¿Eliminar este préstamo del historial?">
                                                @csrf
                                                @method('delete')
                                                <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    @endcan
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @can('enseres.editar')
        <div class="modal fade" id="modal-prestamo-enser" tabindex="-1" aria-labelledby="titulo-modal-prestamo-enser" aria-hidden="true" data-modal-accion>
            <div class="modal-dialog">
                <form class="modal-content" method="post" action="#">
                    @csrf
                    @method('put')
                    <div class="modal-header">
                        <h5 class="modal-title" id="titulo-modal-prestamo-enser" data-modal-titulo>Corregir préstamo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="pe-prestado_a">Prestado a</label>
                            <input class="form-control" id="pe-prestado_a" name="prestado_a" maxlength="150" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="pe-contacto">Contacto</label>
                            <input class="form-control" id="pe-contacto" name="contacto" maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="pe-fecha_salida">Salida</label>
                            <input type="date" class="form-control" id="pe-fecha_salida" name="fecha_salida" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="pe-fecha_prevista">Prevista</label>
                            <input type="date" class="form-control" id="pe-fecha_prevista" name="fecha_prevista">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="pe-fecha_devolucion">Devuelto el</label>
                            <input type="date" class="form-control" id="pe-fecha_devolucion" name="fecha_devolucion" max="{{ now()->toDateString() }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="pe-observaciones">Observaciones</label>
                            <input class="form-control" id="pe-observaciones" name="observaciones" maxlength="500">
                            <div class="form-text">Deja «Devuelto el» vacío si todavía no ha vuelto.</div>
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
