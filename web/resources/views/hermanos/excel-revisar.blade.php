@extends('layouts.app')

@section('titulo', 'Revisar cambios del Excel')
@section('migas')
    <a href="{{ route('hermanos.index') }}">Hermanos</a> / <a href="{{ route('hermanos.excel') }}">Editar en Excel</a>
@endsection

@section('acciones')
    <form method="post" action="{{ route('hermanos.excel.descartar') }}">
        @csrf
        <button class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1"></i> Descartar</button>
    </form>
    @if ($resultado['hermanos'] !== [] || ($resultado['altas'] ?? []) !== [])
        <form method="post" action="{{ route('hermanos.excel.aplicar') }}" data-confirmar="{{ trim(($resultado['hermanos'] !== [] ? 'Se guardarán los cambios de '.count($resultado['hermanos']).' hermanos. ' : '').(($resultado['altas'] ?? []) !== [] ? 'Se darán de alta '.count($resultado['altas']).' hermanos nuevos.' : '')) }}" data-confirmar-boton="Aplicar">
            @csrf
            <input type="hidden" name="token" value="{{ $resultado['token'] }}">
            <button class="btn btn-primary"><i class="bi bi-check2-all me-1"></i> Aplicar cambios</button>
        </form>
    @endif
@endsection

@section('contenido')
    @php
        $altas = $resultado['altas'] ?? [];
        $totalCambios = array_sum(array_map(fn ($h) => count($h['cambios']), $resultado['hermanos']));
        $tarjetas = [
            ['Filas leídas', $resultado['filas'], 'file-earmark-spreadsheet', 'secondary'],
            ['Hermanos con cambios', count($resultado['hermanos']), 'pencil-square', 'primary'],
            ['Altas nuevas', count($altas), 'person-plus', 'success'],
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
            <div class="card-header fw-semibold text-danger"><i class="bi bi-exclamation-triangle me-1"></i> Errores · estas filas no se aplicarán</div>
            <div class="table-responsive" style="max-height: 320px">
                <table class="table table-sm mb-0">
                    <thead><tr><th style="width: 80px">Fila</th><th style="width: 80px">Nº</th><th>Problema</th></tr></thead>
                    <tbody>
                    @foreach ($resultado['errores'] as $error)
                        <tr><td>{{ $error['fila'] }}</td><td>{{ $error['numero'] ?? '—' }}</td><td>{{ $error['mensaje'] }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($altas !== [])
        <div class="card mb-4">
            <div class="card-header fw-semibold"><i class="bi bi-person-plus text-success me-1"></i> Hermanos nuevos que se darán de alta</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th style="width: 70px">Fila</th><th style="width: 90px">Nº</th><th>Hermano</th><th>Datos</th></tr></thead>
                    <tbody>
                    @foreach ($altas as $alta)
                        <tr>
                            <td class="text-muted">{{ $alta['fila'] }}</td>
                            <td>{!! $alta['numero'] === null ? '<span class="badge text-bg-light">automático</span>' : e($alta['numero']) !!}</td>
                            <td class="fw-semibold">{{ $alta['nombre'] }}</td>
                            <td class="small text-muted">{{ implode(' · ', array_map(fn ($etiqueta, $valor) => $etiqueta.': '.$valor, array_keys($alta['resumen']), $alta['resumen'])) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($resultado['hermanos'] !== [] || $altas === [])
    <div class="card">
        <div class="card-header fw-semibold"><i class="bi bi-pencil-square me-1"></i> Cambios que se guardarán{{ $totalCambios > 0 ? ' · '.$totalCambios.' datos' : '' }}</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th style="width: 70px">Nº</th><th>Hermano</th><th>Dato</th><th>Ahora</th><th>Pasará a ser</th></tr></thead>
                <tbody>
                @forelse ($resultado['hermanos'] as $hermano)
                    @foreach ($hermano['cambios'] as $campo => $cambio)
                        <tr @class(['border-top' => $loop->first])>
                            @if ($loop->first)
                                <td class="fw-semibold">{{ $hermano['numero'] }}</td>
                                <td><a href="{{ route('hermanos.show', $hermano['id']) }}" target="_blank" class="text-body">{{ $hermano['nombre'] }}</a></td>
                            @else
                                <td></td>
                                <td></td>
                            @endif
                            <td class="small text-muted">{{ \App\Services\HojaHermanosService::CAMPOS[$campo][0] ?? $campo }}</td>
                            <td class="text-muted"><del>{{ $cambio['antes'] ?? '' }}</del>@if ($cambio['antes'] === null)<span class="fst-italic small">vacío</span>@endif</td>
                            <td class="fw-semibold">{{ $cambio['despues'] ?? '' }}@if ($cambio['despues'] === null)<span class="fst-italic small text-danger fw-normal">se borra</span>@endif</td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-check2-circle fs-3 d-block mb-2"></i>No hay ningún cambio respecto a lo que ya hay guardado.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
@endsection
