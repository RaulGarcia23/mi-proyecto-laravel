@extends('layouts.app')

@section('titulo', 'Inventario de enseres')
@section('migas', $enseres->total().' resultados')

@section('acciones')
    <a href="{{ route('enseres.exportar', $filtro->aQuery() + ['formato' => 'pdf']) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
    <a href="{{ route('enseres.exportar', $filtro->aQuery()) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @can('enseres.editar')
        <a href="{{ route('enseres.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nuevo enser</a>
    @endcan
@endsection

@section('contenido')
    @php
        $tarjetas = [
            ['Enseres', number_format($contadores['total'], 0, ',', '.'), 'box-seam', 'primary', route('enseres.index')],
            ['Prestados ahora', $contadores['prestados'], 'box-arrow-up-right', 'warning', route('enseres.index', ['prestados' => 1])],
            ['En restauración', $contadores['restauracion'], 'tools', 'info', route('enseres.index', ['estado' => 'restauracion'])],
            ['Valor estimado', \App\Support\Moneda::formatear($contadores['valor']), 'gem', 'success', null],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($tarjetas as [$etiqueta, $valor, $icono, $color, $enlace])
            <div class="col-sm-6 col-xl-3">
                <a @if ($enlace) href="{{ $enlace }}" @endif class="card tarjeta-dato {{ $enlace ? 'tarjeta-accion' : '' }} h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icono bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icono }}"></i></div>
                        <div>
                            <div class="valor fs-4">{{ $valor }}</div>
                            <div class="etiqueta">{{ $etiqueta }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="q">Buscar</label>
                    <input class="form-control" id="q" name="q" value="{{ $filtro->texto }}" placeholder="Nombre, código, ubicación…">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="categoria">Categoría</label>
                    <select class="form-select" id="categoria" name="categoria">
                        <option value="">Todas</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria }}" @selected($filtro->categoria === $categoria)>{{ $categoria }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="estado">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">Activos</option>
                        @foreach (\App\Models\Enser::ESTADOS as $clave => $nombre)
                            <option value="{{ $clave }}" @selected($filtro->estado === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="prestados" name="prestados" value="1" @checked($filtro->soloPrestados)>
                        <label class="form-check-label" for="prestados">Prestados</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('enseres.index') }}" class="btn btn-outline-secondary flex-fill" title="Limpiar"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-3">Código</th><th>Enser</th><th>Categoría</th><th>Ubicación</th><th>Estado</th><th class="text-end">Valor</th><th></th></tr></thead>
                <tbody>
                @forelse ($enseres as $enser)
                    <tr>
                        <td class="ps-3 font-monospace small">{{ $enser->codigo }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($enser->foto)
                                    <img src="{{ route('enseres.foto', $enser->id) }}" alt="" class="rounded" style="width: 40px; height: 40px; object-fit: cover">
                                @else
                                    <span class="avatar"><i class="bi bi-box-seam"></i></span>
                                @endif
                                <div>
                                    <a href="{{ route('enseres.show', $enser->id) }}" class="fw-semibold text-body">{{ $enser->nombre }}</a>
                                    @if ($enser->cantidad > 1)<span class="small text-muted">× {{ $enser->cantidad }}</span>@endif
                                    @if ($enser->prestamoActivo)
                                        <div class="small {{ $enser->prestamoActivo->retrasado() ? 'text-danger' : 'text-warning-emphasis' }}"><i class="bi bi-box-arrow-up-right me-1"></i>Prestado a {{ $enser->prestamoActivo->prestado_a }}{{ $enser->prestamoActivo->retrasado() ? ' (retrasado)' : '' }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="small">{{ $enser->categoria }}</td>
                        <td class="small">{{ $enser->ubicacion }}</td>
                        <td><span class="badge text-bg-{{ \App\Models\Enser::COLORES_ESTADO[$enser->estado] ?? 'secondary' }}">{{ $enser->estadoNombre() }}</span></td>
                        <td class="text-end">{{ $enser->valor !== null ? \App\Support\Moneda::formatear((float) $enser->valor * $enser->cantidad) : '—' }}</td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('enseres.show', $enser->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            @can('enseres.editar')
                                <a href="{{ route('enseres.edit', $enser->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-box-seam fs-3 d-block mb-2"></i>No hay enseres que coincidan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($enseres->hasPages())
            <div class="card-footer bg-body">{{ $enseres->links() }}</div>
        @endif
    </div>
@endsection
