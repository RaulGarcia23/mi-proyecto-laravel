@extends('layouts.app')

@section('titulo', 'Revisar la importación')
@section('migas')
    <a href="{{ route('tesoreria.movimientos.index') }}">Ingresos y gastos</a> / <a href="{{ route('tesoreria.movimientos.excel') }}">Subir Excel</a>
@endsection

@php
    $movimientos = collect($resultado['movimientos']);
    $ingresos = $movimientos->where('datos.tipo', 'ingreso');
    $gastos = $movimientos->where('datos.tipo', 'gasto');
    $sumar = fn ($lista) => \App\Support\Moneda::formatear((float) $lista->sum('datos.importe'));
@endphp

@section('acciones')
    <form method="post" action="{{ route('tesoreria.movimientos.excel.descartar') }}">
        @csrf
        <button class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1"></i> Descartar</button>
    </form>
    @if ($movimientos->isNotEmpty())
        <form method="post" action="{{ route('tesoreria.movimientos.excel.aplicar') }}" data-confirmar="Se apuntarán {{ $movimientos->count() }} movimientos en tesorería." data-confirmar-boton="Importar">
            @csrf
            <input type="hidden" name="token" value="{{ $resultado['token'] }}">
            <button class="btn btn-primary"><i class="bi bi-check2-all me-1"></i> Importar {{ $movimientos->count() }}</button>
        </form>
    @endif
@endsection

@section('contenido')
    @php
        $tarjetas = [
            ['Filas leídas', $resultado['filas'], 'file-earmark-spreadsheet', 'secondary'],
            ['Ingresos · '.$sumar($ingresos), $ingresos->count(), 'arrow-down-circle', 'success'],
            ['Gastos · '.$sumar($gastos), $gastos->count(), 'arrow-up-circle', 'primary'],
            ['Filas con errores', count(array_unique(array_column($resultado['errores'], 'fila'))), 'exclamation-triangle', $resultado['errores'] === [] ? 'success' : 'danger'],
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

    @foreach ($resultado['avisos'] as $aviso)
        <div class="alert alert-warning py-2 small"><i class="bi bi-info-circle me-1"></i> {{ $aviso }}</div>
    @endforeach

    @if ($resultado['errores'] !== [])
        <div class="card mb-4 border-danger">
            <div class="card-header fw-semibold text-danger"><i class="bi bi-exclamation-triangle me-1"></i> Errores · estas filas no se importarán</div>
            <div class="table-responsive" style="max-height: 320px">
                <table class="table table-sm mb-0">
                    <thead><tr><th style="width: 80px">Fila</th><th>Problema</th></tr></thead>
                    <tbody>
                    @foreach ($resultado['errores'] as $error)
                        <tr><td>{{ $error['fila'] }}</td><td>{{ $error['mensaje'] }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($resultado['repetidos'] !== [])
        <div class="card mb-4 border-warning">
            <div class="card-header fw-semibold"><i class="bi bi-files me-1 text-warning"></i> Ya apuntados · no se importan otra vez</div>
            <div class="table-responsive" style="max-height: 240px">
                <table class="table table-sm mb-0">
                    <thead><tr><th style="width: 80px">Fila</th><th>Movimiento</th></tr></thead>
                    <tbody>
                    @foreach ($resultado['repetidos'] as $repetido)
                        <tr><td>{{ $repetido['fila'] }}</td><td class="text-muted">{{ $repetido['mensaje'] }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header fw-semibold"><i class="bi bi-journal-plus me-1"></i> Movimientos que se importarán</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th style="width: 60px">Fila</th><th>Fecha</th><th>Tipo</th><th>Concepto</th><th>Categoría</th><th>Cuenta</th><th>Estado</th><th class="text-end">Importe</th></tr></thead>
                <tbody>
                @forelse ($movimientos as $movimiento)
                    @php
                        $d = $movimiento['datos'];
                    @endphp
                    <tr>
                        <td class="text-muted">{{ $movimiento['fila'] }}</td>
                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($d['fecha'])->format('d/m/Y') }}</td>
                        <td><span class="badge {{ $d['tipo'] === 'ingreso' ? 'text-bg-success' : 'text-bg-primary' }}">{{ \App\Models\Movimiento::TIPOS[$d['tipo']] }}</span></td>
                        <td>
                            {{ $d['concepto'] }}
                            @if ($movimiento['proveedor'] || $d['numero_factura'])
                                <div class="small text-muted">{{ implode(' · ', array_filter([$movimiento['proveedor'], $d['numero_factura'] ? 'Fra. '.$d['numero_factura'] : null])) }}</div>
                            @endif
                        </td>
                        <td class="small">{{ $movimiento['categoria'] }}</td>
                        <td class="small">{{ $movimiento['cuenta'] }}</td>
                        <td class="small">{{ $d['estado'] === 'pendiente' ? 'Pendiente' : 'Pagado' }}</td>
                        <td class="text-end fw-semibold text-nowrap">@euros($d['importe'])</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-inbox fs-3 d-block mb-2"></i>No hay ningún movimiento nuevo que importar.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
