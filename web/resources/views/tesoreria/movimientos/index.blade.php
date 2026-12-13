@extends('layouts.app')

@section('titulo', 'Ingresos y gastos')
@section('migas', $movimientos->total().' movimientos')

@section('acciones')
    <a href="{{ route('tesoreria.movimientos.exportar', $filtro->aQuery() + ['formato' => 'pdf']) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
    <a href="{{ route('tesoreria.movimientos.exportar', $filtro->aQuery() + ['formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @can('tesoreria.editar')
        <a href="{{ route('tesoreria.movimientos.excel') }}" class="btn btn-outline-secondary"><i class="bi bi-upload me-1"></i> Subir Excel</a>
        <a href="{{ route('tesoreria.movimientos.create', ['tipo' => 'ingreso']) }}" class="btn btn-outline-success"><i class="bi bi-plus-lg me-1"></i> Ingreso</a>
        <a href="{{ route('tesoreria.movimientos.create', ['tipo' => 'gasto']) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Gasto</a>
    @endcan
@endsection

@section('contenido')
    <div class="card mb-3 no-imprimir">
        <div class="card-body">
            <form method="get" class="rejilla-filtros">
                <div class="ancho-2">
                    <label class="form-label small mb-1" for="f-q">Buscar</label>
                    <input type="search" id="f-q" name="q" value="{{ $filtro->texto }}" class="form-control form-control-sm" placeholder="Concepto, nº factura…">
                </div>
                <div>
                    <label class="form-label small mb-1" for="f-anio">Año cofrade</label>
                    <select id="f-anio" name="anio_cofrade_id" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach ($anios as $a)
                            <option value="{{ $a->id }}" @selected($filtro->anioCofradeId === $a->id)>{{ $a->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label small mb-1" for="f-tipo">Tipo</label>
                    <select id="f-tipo" name="tipo" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach (\App\Models\Movimiento::TIPOS as $valor => $texto)
                            <option value="{{ $valor }}" @selected($filtro->tipo === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label small mb-1" for="f-categoria">Categoría</label>
                    <select id="f-categoria" name="categoria_id" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        @foreach ($categorias->groupBy('tipo') as $tipo => $grupo)
                            <optgroup label="{{ \App\Models\Movimiento::TIPOS[$tipo] ?? $tipo }}">
                                @foreach ($grupo as $categoria)
                                    <option value="{{ $categoria->id }}" @selected($filtro->categoriaId === $categoria->id)>{{ $categoria->nombre }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label small mb-1" for="f-cuenta">Cuenta</label>
                    <select id="f-cuenta" name="cuenta_id" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        @foreach ($cuentas as $cuenta)
                            <option value="{{ $cuenta->id }}" @selected($filtro->cuentaId === $cuenta->id)>{{ $cuenta->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label small mb-1" for="f-proveedor">Proveedor</label>
                    <select id="f-proveedor" name="proveedor_id" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach ($proveedores as $proveedor)
                            <option value="{{ $proveedor->id }}" @selected($filtro->proveedorId === $proveedor->id)>{{ $proveedor->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label small mb-1" for="f-estado">Estado</label>
                    <select id="f-estado" name="estado" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach (\App\Models\Movimiento::ESTADOS as $valor => $texto)
                            <option value="{{ $valor }}" @selected($filtro->estado === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label small mb-1" for="f-factura">Factura</label>
                    <select id="f-factura" name="con_factura" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <option value="1" @selected($filtro->conFactura === true)>Con factura</option>
                        <option value="0" @selected($filtro->conFactura === false)>Sin factura</option>
                    </select>
                </div>
                <div class="ancho-2">
                    <label class="form-label small mb-1">Entre fechas</label>
                    <div class="input-group input-group-sm">
                        <input type="date" name="desde" value="{{ $filtro->desde?->toDateString() }}" class="form-control" aria-label="Desde">
                        <input type="date" name="hasta" value="{{ $filtro->hasta?->toDateString() }}" class="form-control" aria-label="Hasta">
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-primary px-3"><i class="bi bi-funnel me-1"></i> Filtrar</button>
                    <a href="{{ route('tesoreria.movimientos.index') }}" class="btn btn-sm btn-outline-secondary px-3">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="small text-muted">Ingresos</div><div class="fs-5 fw-bold text-success">@euros($totales['ingresos'])</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-2"><div class="small text-muted">Gastos</div><div class="fs-5 fw-bold text-danger">@euros($totales['gastos'])</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-2"><div class="small text-muted">Balance</div><div class="fs-5 fw-bold">@euros($totales['ingresos'] - $totales['gastos'])</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-2"><div class="small text-muted">Pendiente pago / cobro</div><div class="fs-5 fw-bold text-warning">@euros($totales['pendiente_pago']) / @euros($totales['pendiente_cobro'])</div></div></div></div>
    </div>

    <div class="card">
        @can('tesoreria.editar')
            @if ($movimientos->contains('estado', 'pendiente'))
                <div class="card-header d-flex justify-content-end">
                    <form id="pagar-movimientos" method="post" action="{{ route('tesoreria.movimientos.pagados') }}" data-confirmar="¿Marcar los movimientos seleccionados como pagados / cobrados?" data-confirmar-boton="Marcar">
                        @csrf
                        <button class="btn btn-sm btn-outline-success"><i class="bi bi-check2-all me-1"></i> Marcar seleccionados como pagados / cobrados</button>
                    </form>
                </div>
            @endif
        @endcan
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                <tr>
                    @can('tesoreria.editar')
                        <th class="ps-3" style="width: 1%"><input class="form-check-input" type="checkbox" data-marcar-todos="ids[]" aria-label="Marcar todos los pendientes"></th>
                    @endcan
                    <th class="ps-3">Fecha</th>
                    <th>Concepto</th>
                    <th class="d-none d-md-table-cell">Categoría</th>
                    <th class="d-none d-lg-table-cell">Cuenta</th>
                    <th class="text-center">Factura</th>
                    <th class="text-end">Importe</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($movimientos as $movimiento)
                    <tr>
                        @can('tesoreria.editar')
                            <td class="ps-3">
                                @if ($movimiento->estado === 'pendiente')
                                    <input class="form-check-input" type="checkbox" name="ids[]" value="{{ $movimiento->id }}" form="pagar-movimientos" aria-label="Marcar {{ $movimiento->concepto }}">
                                @endif
                            </td>
                        @endcan
                        <td class="ps-3 text-nowrap">{{ $movimiento->fecha->format('d/m/Y') }}</td>
                        <td>
                            <a href="{{ route('tesoreria.movimientos.show', $movimiento->id) }}" class="fw-semibold text-body">{{ $movimiento->concepto }}</a>
                            <div class="small text-muted">
                                {{ $movimiento->proveedor?->nombre }}
                                @if ($movimiento->estado === 'pendiente')
                                    <span class="badge text-bg-warning">Pendiente</span>
                                @endif
                                @if ($movimiento->con_iva)
                                    <span class="badge text-bg-light border">IVA {{ rtrim(rtrim((string) $movimiento->iva_porcentaje, '0'), '.') }}%</span>
                                @endif
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell small">{{ $movimiento->categoria->nombre }}</td>
                        <td class="d-none d-lg-table-cell small">{{ $movimiento->cuenta->nombre }}</td>
                        <td class="text-center">
                            @if ($movimiento->factura_ruta)
                                <a href="{{ route('tesoreria.movimientos.factura', $movimiento->id) }}" target="_blank" class="text-primary" data-bs-toggle="tooltip" title="Ver factura"><i class="bi bi-paperclip fs-5"></i></a>
                            @endif
                        </td>
                        <td @class(['text-end fw-semibold text-nowrap', 'text-danger' => $movimiento->esGasto(), 'text-success' => ! $movimiento->esGasto()])>@euros($movimiento->importeConSigno())</td>
                        <td class="text-end pe-3 text-nowrap">
                            @can('tesoreria.editar')
                                <a href="{{ route('tesoreria.movimientos.edit', $movimiento->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar"><i class="bi bi-pencil"></i></a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-journal-x fs-3 d-block mb-2"></i>No hay movimientos con estos filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($movimientos->hasPages())
            <div class="card-footer bg-body">{{ $movimientos->links() }}</div>
        @endif
    </div>
@endsection
