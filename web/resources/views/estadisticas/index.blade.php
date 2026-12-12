@extends('layouts.app')

@section('titulo', 'Estadísticas de hermanos')
@section('migas', 'Evolución por año cofrade')

@section('acciones')
    <a href="{{ route('estadisticas.exportar') }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
@endsection

@section('contenido')
    @php
        $ultimo = end($anios) ?: null;
        $tarjetas = [
            ['Censo actual', $ultimo['censo'] ?? 0, 'people-fill', 'primary', $ultimo && $ultimo['variacion'] !== null ? ($ultimo['variacion'] >= 0 ? '+' : '').number_format($ultimo['variacion'], 1, ',', '.').' % frente al año anterior' : null],
            ['Altas este año', $ultimo['altas'] ?? 0, 'person-plus-fill', 'success', $ultimo ? $ultimo['altas_hombres'].' hombres · '.$ultimo['altas_mujeres'].' mujeres' : null],
            ['Bajas este año', $ultimo['bajas'] ?? 0, 'person-dash-fill', 'danger', $ultimo && $ultimo['tasa_bajas'] !== null ? number_format($ultimo['tasa_bajas'], 1, ',', '.').' % del censo' : null],
            ['Saldo del año', $ultimo['saldo'] ?? 0, 'arrow-left-right', ($ultimo['saldo'] ?? 0) >= 0 ? 'info' : 'warning', null],
        ];
        $etiquetas = array_column($anios, 'nombre');
        $inicial = collect($anios)->firstWhere('inicial', true);
        $graficoAltasBajas = [
            'etiquetas' => $etiquetas,
            'series' => [
                ['nombre' => 'Altas', 'valores' => array_map(fn (array $f) => $f['inicial'] ? null : $f['altas'], $anios), 'color' => '#2e7d5b'],
                ['nombre' => 'Bajas', 'valores' => array_column($anios, 'bajas'), 'color' => '#b3261e'],
            ],
        ];
        $graficoCenso = [
            'etiquetas' => $etiquetas,
            'series' => [['nombre' => 'Hermanos al cierre', 'valores' => array_column($anios, 'censo'), 'color' => '#861117']],
        ];
        $formato = fn (?float $valor, string $sufijo = '') => $valor === null ? '—' : number_format($valor, 1, ',', '.').$sufijo;
    @endphp

    <div class="row g-4 mb-4">
        @foreach ($tarjetas as [$etiqueta, $valor, $icono, $color, $detalle])
            <div class="col-sm-6 col-xl-3">
                <div class="card tarjeta-dato h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icono bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icono }}"></i></div>
                        <div>
                            <div class="valor">{{ $etiqueta === 'Saldo del año' && $valor > 0 ? '+' : '' }}{{ number_format($valor, 0, ',', '.') }}</div>
                            <div class="etiqueta">{{ $etiqueta }}</div>
                            @if ($detalle)
                                <div class="small text-muted">{{ $detalle }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-bar-chart me-1"></i> Altas y bajas por año cofrade</div>
                <div class="card-body" style="height: 320px">
                    <canvas data-grafico-series="bar" data-enteros data-valores='@json($graficoAltasBajas)'></canvas>
                </div>
                @if ($inicial)
                    <div class="card-footer bg-body small text-muted">{{ $inicial['nombre'] }} no muestra altas: es el censo inicial ({{ $inicial['altas'] }} hermanos) cuando se empezó a llevar el registro.</div>
                @endif
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-graph-up me-1"></i> Evolución del censo</div>
                <div class="card-body" style="height: 320px">
                    <canvas data-grafico-series="line" data-enteros data-valores='@json($graficoCenso)'></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-pie-chart me-1"></i> Motivos de baja (histórico)</div>
                <div class="card-body" style="height: 300px">
                    @if ($bajasPorCausa)
                        <canvas data-grafico="doughnut" data-valores='@json($bajasPorCausa)'></canvas>
                    @else
                        <div class="h-100 d-grid text-center text-muted" style="place-items:center">Sin bajas registradas.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-hourglass-split me-1"></i> Antigüedad de los hermanos activos</div>
                <div class="card-body" style="height: 300px">
                    <canvas data-grafico="bar" data-etiqueta="Hermanos" data-valores='@json($antiguedad)'></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold"><i class="bi bi-table me-1"></i> Detalle por año cofrade</div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 text-end">
                <thead>
                <tr>
                    <th class="text-start">Año cofrade</th>
                    <th>Altas</th>
                    <th class="d-none d-md-table-cell">Hombres</th>
                    <th class="d-none d-md-table-cell">Mujeres</th>
                    <th>Bajas</th>
                    <th>Saldo</th>
                    <th>Censo al cierre</th>
                    <th class="d-none d-lg-table-cell">Variación</th>
                    <th class="d-none d-lg-table-cell">Tasa de bajas</th>
                    <th class="d-none d-lg-table-cell">Edad media al alta</th>
                </tr>
                </thead>
                <tbody>
                @foreach (array_reverse($anios) as $fila)
                    <tr>
                        <td class="text-start fw-semibold">{{ $fila['nombre'] }}@if ($fila['inicial']) <span class="badge text-bg-secondary fw-normal ms-1">Censo inicial</span>@endif</td>
                        <td class="text-success">{{ $fila['altas'] }}</td>
                        <td class="d-none d-md-table-cell text-muted">{{ $fila['altas_hombres'] }}</td>
                        <td class="d-none d-md-table-cell text-muted">{{ $fila['altas_mujeres'] }}</td>
                        <td class="text-danger">{{ $fila['bajas'] }}</td>
                        <td @class(['fw-semibold', 'text-success' => $fila['saldo'] > 0, 'text-danger' => $fila['saldo'] < 0])>{{ $fila['saldo'] > 0 ? '+' : '' }}{{ $fila['saldo'] }}</td>
                        <td class="fw-semibold">{{ $fila['censo'] }}</td>
                        <td class="d-none d-lg-table-cell">{{ $formato($fila['variacion'], ' %') }}</td>
                        <td class="d-none d-lg-table-cell">{{ $formato($fila['tasa_bajas'], ' %') }}</td>
                        <td class="d-none d-lg-table-cell">{{ $formato($fila['edad_media_alta'], ' años') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-body small text-muted">
            El censo al cierre cuenta a quienes estaban de alta al terminar cada año cofrade. La tasa de bajas se calcula sobre el censo del año anterior.
        </div>
    </div>
@endsection
