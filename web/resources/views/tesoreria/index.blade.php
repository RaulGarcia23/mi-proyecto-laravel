@extends('layouts.app')

@section('titulo', 'Resumen económico')
@section('migas', 'Año cofrade '.$anio->nombre)

@section('acciones')
    <form method="get" class="d-flex gap-2">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $a)
                <option value="{{ $a->id }}" @selected($a->id === $anio->id)>{{ $a->nombre }}{{ $a->actual ? ' (actual)' : '' }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('tesoreria.informe', ['anio_cofrade_id' => $anio->id]) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> Informe de cuentas</a>
    @can('tesoreria.editar')
        <a href="{{ route('tesoreria.movimientos.excel') }}" class="btn btn-outline-secondary"><i class="bi bi-upload me-1"></i> Subir Excel</a>
        <a href="{{ route('tesoreria.movimientos.create', ['tipo' => 'ingreso']) }}" class="btn btn-outline-success"><i class="bi bi-plus-lg me-1"></i> Ingreso</a>
        <a href="{{ route('tesoreria.movimientos.create', ['tipo' => 'gasto']) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Gasto</a>
    @endcan
@endsection

@section('contenido')
    @php
        $tarjetas = [
            ['Ingresos', $totales['ingresos'], 'arrow-down-left-circle-fill', 'success', 'ingreso'],
            ['Gastos', $totales['gastos'], 'arrow-up-right-circle-fill', 'danger', 'gasto'],
            ['Balance', $balance, 'piggy-bank-fill', $balance >= 0 ? 'primary' : 'danger', null],
            ['Pendiente de pago', $totales['pendiente_pago'], 'hourglass-split', 'warning', 'gasto'],
        ];
        $graficoMeses = [
            'etiquetas' => $porMes['etiquetas'],
            'series' => [
                ['nombre' => 'Ingresos', 'valores' => $porMes['ingresos'], 'color' => '#2e7d5b'],
                ['nombre' => 'Gastos', 'valores' => $porMes['gastos'], 'color' => '#b3261e'],
            ],
        ];
        $graficoEvolucion = [
            'etiquetas' => array_keys($evolucion),
            'series' => [
                ['nombre' => 'Ingresos', 'valores' => array_column($evolucion, 'ingresos'), 'color' => '#2e7d5b'],
                ['nombre' => 'Gastos', 'valores' => array_column($evolucion, 'gastos'), 'color' => '#b3261e'],
            ],
        ];
        $graficoCategorias = collect($gastosPorCategoria)->pluck('total', 'categoria');
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($tarjetas as [$etiqueta, $valor, $icono, $color, $tipo])
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('tesoreria.movimientos.index', array_filter(['anio_cofrade_id' => $anio->id, 'tipo' => $tipo, 'estado' => $etiqueta === 'Pendiente de pago' ? 'pendiente' : null])) }}" class="card tarjeta-dato tarjeta-accion h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icono bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icono }}"></i></div>
                        <div>
                            <div class="valor fs-4">@euros($valor)</div>
                            <div class="etiqueta">{{ $etiqueta }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-bar-chart me-1"></i> Ingresos y gastos por mes</div>
                <div class="card-body" style="height: 320px">
                    <canvas data-grafico-series="bar" data-valores='@json($graficoMeses)'></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-pie-chart me-1"></i> ¿En qué se ha gastado?</div>
                <div class="card-body" style="height: 320px">
                    @if ($gastosPorCategoria)
                        <canvas data-grafico="doughnut" data-moneda data-valores='@json($graficoCategorias)'></canvas>
                    @else
                        <div class="h-100 d-grid text-center text-muted" style="place-items:center">Sin gastos registrados.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-list-ol me-1"></i> Gastos por categoría</div>
                <div class="card-body">
                    @php
                        $maxGasto = max(array_column($gastosPorCategoria, 'total') ?: [1]);
                    @endphp
                    @forelse ($gastosPorCategoria as $fila)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>{{ $fila['categoria'] }} <span class="text-muted">({{ $fila['movimientos'] }})</span></span>
                                <strong>@euros($fila['total'])</strong>
                            </div>
                            <div class="progress" style="height: 6px">
                                <div class="progress-bar bg-danger" style="width: {{ round($fila['total'] * 100 / $maxGasto) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Sin gastos en este año cofrade.</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-list-ol me-1"></i> Ingresos por categoría</div>
                <div class="card-body">
                    @php
                        $maxIngreso = max(array_column($ingresosPorCategoria, 'total') ?: [1]);
                    @endphp
                    @forelse ($ingresosPorCategoria as $fila)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>{{ $fila['categoria'] }} <span class="text-muted">({{ $fila['movimientos'] }})</span></span>
                                <strong>@euros($fila['total'])</strong>
                            </div>
                            <div class="progress" style="height: 6px">
                                <div class="progress-bar bg-success" style="width: {{ round($fila['total'] * 100 / $maxIngreso) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Sin ingresos en este año cofrade.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-wallet2 me-1"></i> Saldo de cuentas</div>
                <ul class="list-group list-group-flush">
                    @foreach ($cuentas as $fila)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-{{ $fila['cuenta']->tipo === 'caja' ? 'cash-stack' : 'bank' }} me-2 text-muted"></i>{{ $fila['cuenta']->nombre }}</span>
                            <strong @class(['text-danger' => $fila['saldo'] < 0])>@euros($fila['saldo'])</strong>
                        </li>
                    @endforeach
                    <li class="list-group-item d-flex justify-content-between bg-body-tertiary fw-bold">
                        <span>Total</span><span>@euros(array_sum(array_column($cuentas, 'saldo')))</span>
                    </li>
                </ul>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-shop me-1"></i> Principales proveedores</div>
                <ul class="list-group list-group-flush">
                    @forelse ($proveedores as $fila)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ $fila['proveedor'] }} <span class="text-muted small">({{ $fila['movimientos'] }})</span></span>
                            <strong>@euros($fila['total'])</strong>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Sin gastos con proveedor asignado.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-graph-up me-1"></i> Evolución por año cofrade</div>
                <div class="card-body" style="height: 260px">
                    @if ($evolucion)
                        <canvas data-grafico-series="line" data-valores='@json($graficoEvolucion)'></canvas>
                    @else
                        <div class="h-100 d-grid text-center text-muted" style="place-items:center">Todavía no hay datos.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($totales['iva_soportado'] > 0 || $totales['pendiente_cobro'] > 0)
        <div class="d-flex flex-wrap gap-4 small text-muted mt-3">
            @if ($totales['iva_soportado'] > 0)
                <span><i class="bi bi-percent me-1"></i>IVA soportado en el año: <strong>@euros($totales['iva_soportado'])</strong></span>
            @endif
            @if ($totales['pendiente_cobro'] > 0)
                <span><i class="bi bi-hourglass me-1"></i>Pendiente de cobro: <strong>@euros($totales['pendiente_cobro'])</strong></span>
            @endif
        </div>
    @endif
@endsection
