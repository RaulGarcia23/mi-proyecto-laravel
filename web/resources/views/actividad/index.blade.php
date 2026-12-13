@extends('layouts.app')

@section('titulo', 'Registro de actividad')
@section('migas', number_format($actividades->total(), 0, ',', '.').' anotaciones')

@section('contenido')
    <div class="card mb-3">
        <div class="card-body">
            <form method="get" class="rejilla-filtros">
                <div class="ancho-2">
                    <label class="form-label small mb-1" for="f-q">Buscar en la descripción</label>
                    <input type="search" id="f-q" name="q" value="{{ $filtro['texto'] }}" class="form-control form-control-sm" placeholder="Ej.: baja, copia, acceso…">
                </div>
                <div>
                    <label class="form-label small mb-1" for="f-modulo">Módulo</label>
                    <select id="f-modulo" name="modulo" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach ($modulos as $clave => $nombre)
                            <option value="{{ $clave }}" @selected($filtro['modulo'] === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label small mb-1" for="f-usuario">Usuario</label>
                    <select id="f-usuario" name="usuario" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach ($usuarios as $usuario)
                            <option value="{{ $usuario->id }}" @selected($filtro['usuario'] === $usuario->id)>{{ $usuario->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="ancho-2">
                    <label class="form-label small mb-1">Entre fechas</label>
                    <div class="input-group input-group-sm">
                        <input type="date" name="desde" value="{{ $filtro['desde'] }}" class="form-control" aria-label="Desde">
                        <input type="date" name="hasta" value="{{ $filtro['hasta'] }}" class="form-control" aria-label="Hasta">
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-primary px-3"><i class="bi bi-funnel me-1"></i> Filtrar</button>
                    <a href="{{ route('actividad.index') }}" class="btn btn-sm btn-outline-secondary px-3">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th class="ps-3">Cuándo</th><th>Quién</th><th>Módulo</th><th>Qué</th><th>Cambios</th></tr></thead>
                <tbody>
                @forelse ($actividades as $actividad)
                    <tr>
                        <td class="ps-3 small text-nowrap">{{ $actividad->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="small">{{ \App\Services\RegistroActividadService::quien($actividad) }}</td>
                        <td class="small"><span class="badge text-bg-light border">{{ \App\Services\RegistroActividadService::nombreModulo($actividad->log_name) }}</span></td>
                        <td class="small">
                            {{ \App\Services\RegistroActividadService::EVENTOS[$actividad->description] ?? $actividad->description }}
                            @if ($sobre = \App\Services\RegistroActividadService::sobre($actividad))
                                <div class="text-muted">
                                    @if ($actividad->subject_type === (new \App\Models\Hermano)->getMorphClass())
                                        <a href="{{ route('hermanos.show', $actividad->subject_id) }}">{{ $sobre }}</a>
                                    @else
                                        {{ $sobre }}
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="small text-muted">
                            @if ($actividad->event === 'updated')
                                @foreach (($actividad->attribute_changes['attributes'] ?? []) as $campo => $valor)
                                    <span class="d-inline-block me-2">{{ str_replace('_', ' ', $campo) }}: <s>{{ is_scalar($actividad->attribute_changes['old'][$campo] ?? null) ? $actividad->attribute_changes['old'][$campo] : '—' }}</s> → {{ is_scalar($valor) ? $valor : '—' }}</span>
                                @endforeach
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-clock-history fs-3 d-block mb-2"></i>No hay actividad con esos filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($actividades->hasPages())
            <div class="card-footer bg-body">{{ $actividades->links() }}</div>
        @endif
    </div>
@endsection
