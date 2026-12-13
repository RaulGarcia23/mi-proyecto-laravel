@extends('layouts.app')

@section('titulo', 'Hermanos')
@section('migas', $hermanos->total().' resultados')

@section('acciones')
    @can('listados.ver')
        <a href="{{ route('listados.mostrar', ['tipo' => 'personalizado'] + $filtro->aQuery()) }}" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Elegir columnas, uno por domicilio, emails…"><i class="bi bi-sliders me-1"></i> Exportar con opciones</a>
        <a href="{{ route('listados.mostrar', ['tipo' => 'personalizado'] + $filtro->aQuery() + ['formato' => 'pdf']) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
        <a href="{{ route('listados.mostrar', ['tipo' => 'personalizado'] + $filtro->aQuery() + ['formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @endcan
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-printer me-1"></i> Impresos</button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modal-fichas"><i class="bi bi-files me-2"></i>Fichas desde–hasta nº…</button></li>
            <li><a class="dropdown-item" target="_blank" href="{{ route('hermanos.solicitud') }}"><i class="bi bi-file-earmark-text me-2"></i>Hoja de alta en blanco</a></li>
            <li><a class="dropdown-item" target="_blank" href="{{ route('hermanos.libro-registro') }}"><i class="bi bi-journal-bookmark me-2"></i>Libro registro de hermanos</a></li>
        </ul>
    </div>
    @can('hermanos.editar')
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-tools me-1"></i> Herramientas</button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('hermanos.excel', $filtro->aQuery()) }}"><i class="bi bi-arrow-left-right me-2"></i>Editar en Excel</a></li>
                <li><a class="dropdown-item" href="{{ route('hermanos.duplicados') }}"><i class="bi bi-intersect me-2"></i>Buscar duplicados</a></li>
                <li><a class="dropdown-item" href="{{ route('hermanos.incompletas') }}"><i class="bi bi-clipboard-x me-2"></i>Fichas incompletas</a></li>
            </ul>
        </div>
        <a href="{{ route('hermanos.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Nuevo hermano</a>
    @endcan
@endsection

@section('contenido')
    <div class="card mb-3 no-imprimir">
        <div class="card-body">
            <form method="get" action="{{ route('hermanos.index') }}">
                @include('hermanos._filtros', ['campos' => ['q', 'estado', 'sexo', 'edad', 'costalero', 'trono', 'anio', 'orden']])
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i> Filtrar</button>
                    <a href="{{ route('hermanos.index') }}" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th class="ps-3">@include('partials.th-ordenable', ['orden' => 'numerico', 'texto' => 'Nº'])</th>
                    <th>@include('partials.th-ordenable', ['orden' => 'alfabetico', 'texto' => 'Hermano'])</th>
                    <th class="d-none d-lg-table-cell">@include('partials.th-ordenable', ['orden' => 'domicilio', 'texto' => 'Domicilio'])</th>
                    <th class="d-none d-md-table-cell">Teléfono</th>
                    <th class="text-center">@include('partials.th-ordenable', ['orden' => 'edad', 'texto' => 'Edad'])</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($hermanos as $hermano)
                    <tr>
                        <td class="ps-3 fw-semibold text-primary">{{ $hermano->numero }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar">{{ mb_substr($hermano->nombre, 0, 1) }}{{ mb_substr($hermano->apellido1, 0, 1) }}</span>
                                <div>
                                    <a href="{{ route('hermanos.show', $hermano->id) }}" class="fw-semibold text-body">{{ $hermano->nombre_listado }}</a>
                                    <div class="small text-muted">
                                        {{ $hermano->dni }}
                                        @if ($hermano->costalero)
                                            <span class="badge text-bg-warning ms-1">Costalero · {{ $hermano->trono?->nombre }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-lg-table-cell small">{{ $hermano->domicilio }}<div class="text-muted">{{ $hermano->direccion_completa }}</div></td>
                        <td class="d-none d-md-table-cell small">{{ $hermano->telefono }}</td>
                        <td class="text-center">{{ $hermano->edad ?? '—' }}</td>
                        <td>
                            @if ($hermano->baja)
                                <span class="badge text-bg-secondary">Baja</span>
                            @else
                                <span class="badge text-bg-success">Activo</span>
                            @endif
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('hermanos.show', $hermano->id) }}" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="Ver ficha"><i class="bi bi-eye"></i></a>
                            @can('hermanos.editar')
                                <a href="{{ route('hermanos.edit', $hermano->id) }}" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Editar"><i class="bi bi-pencil"></i></a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-search fs-3 d-block mb-2"></i>No hay hermanos que coincidan con la búsqueda.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($hermanos->hasPages())
            <div class="card-footer bg-body">{{ $hermanos->links() }}</div>
        @endif
    </div>

    <div class="modal fade" id="modal-fichas" tabindex="-1" aria-labelledby="titulo-modal-fichas" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="get" action="{{ route('hermanos.fichas') }}" target="_blank">
                <div class="modal-header">
                    <h5 class="modal-title" id="titulo-modal-fichas">Imprimir fichas por número</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label" for="fichas-desde">Desde el nº</label>
                            <input type="number" min="1" class="form-control" id="fichas-desde" name="desde" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="fichas-hasta">Hasta el nº</label>
                            <input type="number" min="1" class="form-control" id="fichas-hasta" name="hasta" required>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="fichas-bajas" name="bajas" value="1">
                                <label class="form-check-label" for="fichas-bajas">Incluir hermanos de baja</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-primary"><i class="bi bi-printer me-1"></i> Generar PDF</button>
                </div>
            </form>
        </div>
    </div>
@endsection
