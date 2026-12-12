@extends('layouts.app')

@section('titulo', $reunion->titulo)
@section('migas')
    <a href="{{ route('reuniones.index') }}">Reuniones</a> / {{ $reunion->fecha->format('d/m/Y') }} · {{ $reunion->anioCofrade?->nombre }}
@endsection

@section('acciones')
    <a href="{{ route('reuniones.listado', ['id' => $reunion->id, 'orden' => $orden]) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> Asistentes PDF</a>
    <a href="{{ route('reuniones.listado', ['id' => $reunion->id, 'orden' => $orden, 'formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Asistentes Excel</a>
    @can('reuniones.editar')
        @unless ($reunion->actaAprobada())
            <a href="{{ route('reuniones.edit', $reunion->id) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i> Editar</a>
            <form method="post" action="{{ route('reuniones.destroy', $reunion->id) }}" data-confirmar="¿Eliminar la reunión, su acta y su lista de asistentes?">
                @csrf
                @method('delete')
                <button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
        @endunless
    @endcan
@endsection

@section('contenido')
    <div class="row g-4">
        <div class="col-lg-4 d-flex flex-column gap-4">
            @can('reuniones.editar')
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-person-check me-1"></i> Registrar asistencia</div>
                    <div class="card-body">
                        <form method="post" action="{{ route('reuniones.asistentes.store', $reunion->id) }}">
                            @csrf
                            <label class="form-label" for="numero">Nº de hermano</label>
                            <div class="input-group">
                                <input type="number" min="1" class="form-control form-control-lg" id="numero" name="numero" required autofocus>
                                <button class="btn btn-primary"><i class="bi bi-plus-lg"></i></button>
                            </div>
                            <div class="form-text">Introduce el número y pulsa Intro para registrar rápidamente.</div>
                        </form>
                        @if ($reunion->observaciones)
                            <hr>
                            <div class="small text-muted mb-1">Observaciones internas</div>
                            <div class="small" style="white-space: pre-line">{{ $reunion->observaciones }}</div>
                        @endif
                    </div>
                </div>
            @endcan
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-journal-text me-1"></i> Convocatoria y acta</span>
                    <span @class(['badge', 'text-bg-success' => $reunion->actaAprobada(), 'text-bg-warning' => $reunion->estado_acta === 'pendiente', 'text-bg-secondary' => $reunion->estado_acta === 'borrador'])>{{ $reunion->estadoActaNombre() }}</span>
                </div>
                <div class="card-body">
                    <dl class="row small mb-3">
                        <dt class="col-5 text-muted fw-normal">Tipo</dt><dd class="col-7">{{ $reunion->tipoNombre() }}</dd>
                        <dt class="col-5 text-muted fw-normal">Acta nº</dt><dd class="col-7">{{ $reunion->numero_acta ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Lugar</dt><dd class="col-7">{{ $reunion->lugar ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">Convocatorias</dt>
                        <dd class="col-7">
                            @if ($reunion->hora('hora_primera'))
                                1ª {{ $reunion->hora('hora_primera') }} h{{ $reunion->hora('hora_segunda') ? ' · 2ª '.$reunion->hora('hora_segunda').' h' : '' }}
                            @else
                                —
                            @endif
                        </dd>
                    </dl>
                    <div class="small text-muted mb-1">Orden del día</div>
                    @if ($reunion->puntos->isEmpty())
                        <p class="small text-muted fst-italic">Sin puntos. Añádelos desde «Editar».</p>
                    @else
                        <ol class="small ps-3 mb-3">
                            @foreach ($reunion->puntos as $punto)
                                <li>{{ $punto->titulo }}</li>
                            @endforeach
                        </ol>
                    @endif
                    <div class="d-grid gap-2">
                        <div class="btn-group">
                            <a href="{{ route('reuniones.convocatoria', $reunion->id) }}" target="_blank" class="btn btn-outline-primary"><i class="bi bi-envelope-paper me-1"></i> Convocatoria</a>
                            @if ($reunion->esCabildo())
                                <a href="{{ route('reuniones.convocatoria', ['id' => $reunion->id, 'modo' => 'domicilio']) }}" target="_blank" class="btn btn-outline-primary" data-bs-toggle="tooltip" title="Una carta personalizada por domicilio, con la dirección para sobre de ventana"><i class="bi bi-mailbox"></i> Por domicilio</a>
                            @endif
                        </div>
                        @can('reuniones.editar')
                            <a href="{{ route('reuniones.acta.edit', $reunion->id) }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i> {{ $reunion->actaAprobada() ? 'Ver acta' : 'Redactar acta' }}</a>
                        @endcan
                        <a href="{{ route('reuniones.acta.pdf', $reunion->id) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> Acta en PDF</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-people me-1"></i> Asistentes ({{ $asistentes->count() }})</span>
                    <div class="btn-group btn-group-sm">
                        <a href="{{ route('reuniones.show', ['id' => $reunion->id, 'orden' => 'alfabetico']) }}" @class(['btn', 'btn-primary' => $orden === 'alfabetico', 'btn-outline-primary' => $orden !== 'alfabetico'])>A-Z</a>
                        <a href="{{ route('reuniones.show', ['id' => $reunion->id, 'orden' => 'numerico']) }}" @class(['btn', 'btn-primary' => $orden === 'numerico', 'btn-outline-primary' => $orden !== 'numerico'])>Nº</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th class="ps-3">Nº</th><th>Hermano</th><th>DNI</th><th class="text-center">Edad</th><th class="text-center">Sorteo</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($asistentes as $hermano)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $hermano->numero }}</td>
                                <td>{{ $hermano->nombre_listado }}</td>
                                <td class="small">{{ $hermano->dni }}</td>
                                <td class="text-center">{{ $hermano->pivot->edad }}</td>
                                <td class="text-center">
                                    @can('reuniones.editar')
                                        <form method="post" action="{{ route('reuniones.asistentes.sorteo', [$reunion->id, $hermano->id]) }}">
                                            @csrf
                                            @method('patch')
                                            <input type="hidden" name="sorteo" value="0">
                                            <input class="form-check-input" type="checkbox" name="sorteo" value="1" data-autoenviar @checked($hermano->pivot->sorteo) aria-label="Sorteo">
                                        </form>
                                    @else
                                        {!! $hermano->pivot->sorteo ? '<i class="bi bi-check-lg text-success"></i>' : '' !!}
                                    @endcan
                                </td>
                                <td class="text-end pe-3">
                                    @can('reuniones.editar')
                                        <form method="post" action="{{ route('reuniones.asistentes.destroy', [$reunion->id, $hermano->id]) }}" data-confirmar="¿Quitar a este asistente?">
                                            @csrf
                                            @method('delete')
                                            <button class="btn btn-sm btn-link text-danger p-0" title="Quitar"><i class="bi bi-x-circle"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">Todavía no hay asistentes registrados.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
