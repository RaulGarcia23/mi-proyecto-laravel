@extends('layouts.app')

@section('titulo', 'Presupuesto '.$anio->nombre)
@section('migas')
    <a href="{{ route('tesoreria.index') }}">Tesorería</a>
@endsection

@section('acciones')
    <form method="get" class="d-flex">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $opcion)
                <option value="{{ $opcion->id }}" @selected($opcion->id === $anio->id)>{{ $opcion->nombre }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('tesoreria.presupuesto.exportar', ['anio_cofrade_id' => $anio->id]) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
    <a href="{{ route('tesoreria.presupuesto.exportar', ['anio_cofrade_id' => $anio->id, 'formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @can('tesoreria.editar')
        @unless ($editando)
            <a href="{{ route('tesoreria.presupuesto', ['anio_cofrade_id' => $anio->id, 'editar' => 1]) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> {{ $informe['hay_presupuesto'] ? 'Editar previsto' : 'Hacer el presupuesto' }}</a>
        @endunless
    @endcan
@endsection

@section('contenido')
    @php
        $t = $informe['totales'];
        $tarjetas = [
            ['Ingresos', $t['ingresos_reales'], $t['ingresos_previstos'], 'arrow-down-circle', 'success'],
            ['Gastos', $t['gastos_reales'], $t['gastos_previstos'], 'arrow-up-circle', 'danger'],
            ['Resultado', $t['resultado_real'], $t['resultado_previsto'], 'piggy-bank', $t['resultado_real'] >= 0 ? 'primary' : 'warning'],
        ];
        $secciones = ['ingresos' => ['Ingresos', 'arrow-down-circle', 'success'], 'gastos' => ['Gastos', 'arrow-up-circle', 'danger']];
    @endphp

    @if (! $informe['hay_presupuesto'] && ! $editando)
        <div class="alert alert-info d-flex flex-wrap align-items-center gap-2">
            <i class="bi bi-info-circle"></i>
            <span>Todavía no hay presupuesto para {{ $anio->nombre }}. Abajo ves lo real de cada partida.</span>
        </div>
    @endif

    <div class="row g-3 mb-4">
        @foreach ($tarjetas as [$etiqueta, $real, $previsto, $icono, $color])
            <div class="col-md-4">
                <div class="card tarjeta-dato h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icono bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icono }}"></i></div>
                        <div>
                            <div class="valor fs-4">@euros($real)</div>
                            <div class="etiqueta">{{ $etiqueta }} · previsto @euros($previsto)</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($editando)
        @can('tesoreria.editar')
            @if ($anterior)
                <div class="card mb-4">
                    <div class="card-body d-flex flex-wrap align-items-center gap-2">
                        <span class="small text-muted me-auto"><i class="bi bi-magic me-1"></i> Rellenar a partir de {{ $anterior->nombre }}:</span>
                        <form method="post" action="{{ route('tesoreria.presupuesto.copiar') }}" data-confirmar="Se sustituyen los importes de las partidas que tengan dato en {{ $anterior->nombre }}. ¿Seguir?">
                            @csrf
                            <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                            <input type="hidden" name="origen" value="presupuesto">
                            <button class="btn btn-sm btn-outline-secondary">Su presupuesto</button>
                        </form>
                        <form method="post" action="{{ route('tesoreria.presupuesto.copiar') }}" data-confirmar="Se sustituyen los importes de las partidas que tuvieron movimientos en {{ $anterior->nombre }}. ¿Seguir?">
                            @csrf
                            <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                            <input type="hidden" name="origen" value="real">
                            <button class="btn btn-sm btn-outline-secondary">Lo que se gastó e ingresó de verdad</button>
                        </form>
                    </div>
                </div>
            @endif
            <form method="post" action="{{ route('tesoreria.presupuesto.update') }}" id="form-presupuesto">
                @csrf
                @method('put')
                <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
            </form>
        @endcan
    @endif

    <div class="row g-4">
        @foreach ($secciones as $clave => [$titulo, $icono, $color])
            <div class="col-xxl-6">
                <div class="card h-100">
                    <div class="card-header fw-semibold"><i class="bi bi-{{ $icono }} text-{{ $color }} me-1"></i> {{ $titulo }}</div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Partida</th><th class="text-end" style="width: 9.5rem">Previsto</th><th class="text-end">Real</th>@if ($informe['anterior'])<th class="text-end text-muted fw-normal">Real {{ $informe['anterior']->nombre }}</th>@endif<th style="width: 30%">Ejecutado</th></tr></thead>
                            <tbody>
                            @forelse ($informe[$clave] as $fila)
                                @php
                                    $excedido = $clave === 'gastos' && $fila['previsto'] > 0 && $fila['real'] > $fila['previsto'];
                                    $barra = $fila['porcentaje'] === null ? 0 : min(100, $fila['porcentaje']);
                                @endphp
                                <tr>
                                    <td>{{ $fila['categoria']->nombre }}</td>
                                    <td class="text-end">
                                        @if ($editando)
                                            <input type="number" step="0.01" min="0" form="form-presupuesto" name="importes[{{ $fila['categoria']->id }}]" value="{{ $fila['previsto'] > 0 ? number_format($fila['previsto'], 2, '.', '') : '' }}" class="form-control form-control-sm text-end" placeholder="0,00" aria-label="Previsto para {{ $fila['categoria']->nombre }}">
                                        @else
                                            <span class="text-nowrap {{ $fila['previsto'] > 0 ? '' : 'text-muted' }}">@euros($fila['previsto'])</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap fw-semibold {{ $excedido ? 'text-danger' : '' }}">@euros($fila['real'])</td>
                                    @if ($informe['anterior'])
                                        <td class="text-end text-nowrap text-muted">@euros($fila['anterior'])</td>
                                    @endif
                                    <td>
                                        @if ($fila['porcentaje'] !== null)
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: .5rem" role="progressbar" aria-valuenow="{{ $barra }}" aria-valuemin="0" aria-valuemax="100">
                                                    <div class="progress-bar bg-{{ $excedido ? 'danger' : $color }}" style="width: {{ $barra }}%"></div>
                                                </div>
                                                <span class="small {{ $excedido ? 'text-danger fw-semibold' : 'text-muted' }}" style="min-width: 3rem">{{ number_format($fila['porcentaje'], 0, ',', '.') }} %</span>
                                            </div>
                                        @elseif ($fila['real'] > 0)
                                            <span class="small text-muted">Sin previsto</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $informe['anterior'] ? 5 : 4 }}" class="text-center text-muted py-4">No hay categorías de {{ mb_strtolower($titulo) }}. Créalas en Catálogos.</td></tr>
                            @endforelse
                            </tbody>
                            @if ($informe['anterior'] && $informe[$clave] !== [])
                                <tfoot class="fw-semibold table-group-divider">
                                    <tr>
                                        <td>Total</td>
                                        <td class="text-end text-nowrap">@euros($t[$clave.'_previstos'])</td>
                                        <td class="text-end text-nowrap">@euros($t[$clave.'_reales'])</td>
                                        <td class="text-end text-nowrap text-muted">@euros($t[$clave.'_anterior'])</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($editando)
        @can('tesoreria.editar')
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary" form="form-presupuesto"><i class="bi bi-check-lg me-1"></i> Guardar presupuesto</button>
                <a href="{{ route('tesoreria.presupuesto', ['anio_cofrade_id' => $anio->id]) }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        @endcan
    @endif
    <p class="small text-muted mt-3 mb-0">«Real» cuenta solo los movimientos pagados o cobrados de {{ $anio->nombre }}.</p>
@endsection
