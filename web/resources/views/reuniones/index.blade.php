@extends('layouts.app')

@section('titulo', 'Reuniones y cabildos')

@section('acciones')
    <form method="get" class="d-flex gap-2">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            <option value="">Todos los años</option>
            @foreach ($anios as $a)
                <option value="{{ $a->id }}" @selected(request()->integer('anio_cofrade_id') === $a->id)>{{ $a->nombre }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('reuniones.exportar', array_filter(['anio_cofrade_id' => request()->integer('anio_cofrade_id') ?: null])) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    <div class="dropdown">
        <button class="btn btn-outline-danger dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-book me-1"></i> Libro de actas</button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><h6 class="dropdown-header">{{ request()->integer('anio_cofrade_id') ? 'Año seleccionado' : 'Año cofrade actual' }}</h6></li>
            @foreach (\App\Models\Reunion::LIBROS as $clave => $nombre)
                <li><a class="dropdown-item" target="_blank" href="{{ route('reuniones.libro', array_filter(['libro' => $clave, 'anio_cofrade_id' => request()->integer('anio_cofrade_id') ?: null])) }}">{{ $nombre }}</a></li>
            @endforeach
        </ul>
    </div>
    @can('reuniones.editar')
        <a href="{{ route('reuniones.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nueva reunión</a>
    @endcan
@endsection

@section('contenido')
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th class="ps-3">Fecha</th><th>Reunión</th><th>Año cofrade</th><th>Acta</th><th class="text-center">Asistentes</th><th></th></tr></thead>
                <tbody>
                @forelse ($reuniones as $reunion)
                    <tr>
                        <td class="ps-3 fw-semibold">{{ $reunion->fecha->format('d/m/Y') }}</td>
                        <td><a href="{{ route('reuniones.show', $reunion->id) }}" class="text-body fw-semibold">{{ $reunion->titulo }}</a><div class="small text-muted">{{ $reunion->tipoNombre() }}{{ $reunion->lugar ? ' · '.$reunion->lugar : '' }}</div></td>
                        <td>{{ $reunion->anioCofrade?->nombre }}</td>
                        <td class="text-nowrap">
                            <span class="small text-muted me-1">{{ $reunion->numero_acta ? 'Nº '.$reunion->numero_acta : '' }}</span>
                            <span @class(['badge', 'text-bg-success' => $reunion->actaAprobada(), 'text-bg-warning' => $reunion->estado_acta === 'pendiente', 'text-bg-secondary' => $reunion->estado_acta === 'borrador'])>{{ $reunion->estadoActaNombre() }}</span>
                        </td>
                        <td class="text-center"><span class="badge text-bg-primary">{{ $reunion->asistentes_count }}</span></td>
                        <td class="text-end pe-3"><a href="{{ route('reuniones.show', $reunion->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-calendar-x fs-3 d-block mb-2"></i>No hay reuniones registradas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($reuniones->hasPages())
            <div class="card-footer bg-body">{{ $reuniones->links() }}</div>
        @endif
    </div>
@endsection
