@extends('layouts.app')

@section('titulo', 'Ventas de recuerdos · '.$anio->nombre)

@section('acciones')
    <form method="get" class="d-flex">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $opcion)
                <option value="{{ $opcion->id }}" @selected($opcion->id === $anio->id)>{{ $opcion->nombre }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('ventas.exportar', ['anio_cofrade_id' => $anio->id]) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @can('ventas.editar')
        <a href="{{ route('ventas.productos.create') }}" class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i> Producto</a>
    @endcan
@endsection

@section('contenido')
    @php
        $activos = $productos->where('activo', true);
        $tarjetas = [
            ['Vendido', \App\Support\Moneda::formatear($resumen['total']), 'cash-coin', 'success'],
            ['Unidades', $resumen['unidades'], 'box-seam', 'primary'],
            ['Por liquidar', \App\Support\Moneda::formatear($resumen['sin_liquidar']), 'hourglass-split', $resumen['sin_liquidar'] > 0 ? 'warning' : 'secondary'],
            ['Con poco stock', $activos->filter(fn ($p) => $p->stock <= \App\Models\Producto::STOCK_BAJO)->count(), 'exclamation-triangle', 'danger'],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($tarjetas as [$etiqueta, $valor, $icono, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="card tarjeta-dato h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icono bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icono }}"></i></div>
                        <div>
                            <div class="valor fs-4">{{ $valor }}</div>
                            <div class="etiqueta">{{ $etiqueta }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-xl-5 d-flex flex-column gap-4">
            @can('ventas.editar')
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-bag-plus me-1"></i> Registrar venta</div>
                    <div class="card-body">
                        @if ($activos->isEmpty())
                            <p class="text-muted mb-0">Primero añade los productos que vendéis (medallas, estampas…).</p>
                        @else
                            <form method="post" action="{{ route('ventas.store') }}" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-8">
                                    <label class="form-label small" for="producto_id">Producto</label>
                                    <select class="form-select" id="producto_id" name="producto_id" required>
                                        @foreach ($activos as $producto)
                                            <option value="{{ $producto->id }}" @disabled($producto->stock < 1)>{{ $producto->nombre }} · @euros($producto->precio){{ $producto->stock < 1 ? ' · agotado' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small" for="cantidad">Cantidad</label>
                                    <input type="number" min="1" class="form-control" id="cantidad" name="cantidad" value="1" required>
                                </div>
                                <div class="col-8">
                                    <label class="form-label small" for="comprador">Comprador (opcional)</label>
                                    <input class="form-control" id="comprador" name="comprador" maxlength="150">
                                </div>
                                <div class="col-4">
                                    <label class="form-label small" for="precio">Precio (€)</label>
                                    <input type="number" step="0.01" min="0" class="form-control" id="precio" name="precio" placeholder="El suyo">
                                </div>
                                <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i> Vender</button></div>
                            </form>
                        @endif
                    </div>
                </div>
            @endcan

            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-box-seam me-1"></i> Productos y stock</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Producto</th><th class="text-end">Precio</th><th class="text-center">Stock</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($productos as $producto)
                            <tr @class(['text-muted' => ! $producto->activo])>
                                <td>{{ $producto->nombre }}@if (! $producto->activo) <span class="badge text-bg-secondary">No se vende</span>@endif</td>
                                <td class="text-end">@euros($producto->precio)</td>
                                <td class="text-center"><span class="badge text-bg-{{ $producto->stock <= \App\Models\Producto::STOCK_BAJO ? 'danger' : 'success' }}">{{ $producto->stock }}</span></td>
                                <td class="text-end text-nowrap">
                                    @can('ventas.editar')
                                        <form method="post" action="{{ route('ventas.productos.stock', $producto->id) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            <input type="number" name="cantidad" class="form-control form-control-sm" style="width: 70px" placeholder="+/-" aria-label="Unidades que entran o salen" required>
                                            <button class="btn btn-sm btn-outline-secondary" title="Sumar o restar al stock"><i class="bi bi-plus-slash-minus"></i></button>
                                        </form>
                                        <a href="{{ route('ventas.productos.edit', $producto->id) }}" class="btn btn-sm btn-outline-secondary" aria-label="Editar"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Sin productos.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-7 d-flex flex-column gap-4">
            @if ($resumen['sin_liquidar'] > 0)
                @can('tesoreria.editar')
                    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 mb-0">
                        <i class="bi bi-hourglass-split"></i>
                        <span class="me-auto">Hay @euros($resumen['sin_liquidar']) de ventas sin pasar a tesorería.</span>
                        <form method="post" action="{{ route('ventas.liquidar') }}" class="d-flex gap-2" data-confirmar="¿Apuntar {{ \App\Support\Moneda::formatear($resumen['sin_liquidar']) }} como ingreso en tesorería?">
                            @csrf
                            <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                            <select name="cuenta_id" class="form-select form-select-sm" aria-label="Cuenta">
                                @foreach ($cuentas as $cuenta)
                                    <option value="{{ $cuenta->id }}">{{ $cuenta->nombre }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-warning text-nowrap">Pasar a tesorería</button>
                        </form>
                    </div>
                @endcan
            @endif

            @if ($resumen['por_producto'] !== [])
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-bar-chart me-1"></i> Por producto</div>
                    <ul class="list-group list-group-flush">
                        @foreach ($resumen['por_producto'] as $fila)
                            <li class="list-group-item d-flex justify-content-between"><span>{{ $fila['producto'] }} <span class="small text-muted">× {{ $fila['unidades'] }}</span></span><span class="fw-semibold">@euros($fila['importe'])</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-receipt me-1"></i> Ventas de {{ $anio->nombre }}</div>
                <div class="table-responsive" style="max-height: 480px">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Fecha</th><th>Producto</th><th class="text-center">Uds.</th><th class="text-end">Importe</th><th>Comprador</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($ventas as $venta)
                            <tr>
                                <td class="text-nowrap">{{ $venta->fecha->format('d/m/Y') }}</td>
                                <td>{{ $venta->producto->nombre }}</td>
                                <td class="text-center">{{ $venta->cantidad }}</td>
                                <td class="text-end text-nowrap">@euros($venta->importe)@if ($venta->movimiento_id) <i class="bi bi-journal-check text-success" title="En tesorería"></i>@endif</td>
                                <td class="small">{{ $venta->comprador }}</td>
                                <td class="text-end">
                                    @can('ventas.editar')
                                        @unless ($venta->movimiento_id)
                                            <form method="post" action="{{ route('ventas.destroy', $venta->id) }}" data-confirmar="¿Anular esta venta? Las unidades vuelven al stock.">
                                                @csrf
                                                @method('delete')
                                                <button class="btn btn-sm btn-outline-danger" aria-label="Anular"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        @endunless
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Sin ventas en {{ $anio->nombre }}.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
