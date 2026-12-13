@extends('layouts.app')

@section('titulo', 'Cuotas y recibos')
@section('migas', 'Año cofrade '.$anio->nombre)

@section('acciones')
    <form method="get" class="d-flex gap-2">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $a)
                <option value="{{ $a->id }}" @selected($a->id === $anio->id)>{{ $a->nombre }}{{ $a->actual ? ' (actual)' : '' }}</option>
            @endforeach
        </select>
    </form>
@endsection

@section('contenido')
    @php
        $recibosGenerados = array_sum(array_column($resumenCobro, 'recibos'));
        $cobrado = $resumenCobro['cobrado']['importe'];
        $previsto = $cobrado + $resumenCobro['pendiente']['importe'] + $resumenCobro['devuelto']['importe'];
        $porcentaje = $previsto > 0 ? round($cobrado * 100 / $previsto) : 0;
    @endphp
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-cash-stack me-1"></i> Cobro de {{ $anio->nombre }}</span>
                    <a href="{{ route('cuotas.cobro', ['anio_cofrade_id' => $anio->id]) }}" class="btn btn-sm btn-outline-primary">Gestionar cobro</a>
                </div>
                <div class="card-body">
                    @if ($recibosGenerados === 0)
                        <p class="text-muted mb-0">Aún no se han generado los recibos de este año para controlar quién ha pagado. <a href="{{ route('cuotas.cobro', ['anio_cofrade_id' => $anio->id]) }}">Generarlos</a>.</p>
                    @else
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Cobrado: <strong>@euros($cobrado)</strong> de @euros($previsto)</span>
                            <span>{{ $porcentaje }} %</span>
                        </div>
                        <div class="progress mb-3" role="progressbar" aria-label="Porcentaje cobrado" style="height: 10px">
                            <div class="progress-bar bg-success" style="width: {{ $porcentaje }}%"></div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($resumenCobro as $estado => $dato)
                                <a href="{{ route('cuotas.cobro', ['anio_cofrade_id' => $anio->id, 'estado' => $estado]) }}" class="badge text-bg-{{ \App\Models\ReciboCuota::COLORES_ESTADO[$estado] }} text-decoration-none fw-normal fs-6">{{ \App\Models\ReciboCuota::ESTADOS[$estado] }}: {{ $dato['recibos'] }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100" id="mayoria">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-cake2 me-1"></i> Pasan a cuota de mayor en {{ $anio->nombre }}</span>
                    @if ($mayoria->isNotEmpty())
                        <a href="{{ route('cuotas.mayoria', ['anio_cofrade_id' => $anio->id]) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i></a>
                    @endif
                </div>
                @if ($mayoria->isEmpty())
                    <div class="card-body text-muted">Nadie cumple {{ $importe->edad_mayoria ?? 18 }} años este año cofrade.</div>
                @else
                    <ul class="list-group list-group-flush" style="max-height: 220px; overflow: auto">
                        @foreach ($mayoria as $fila)
                            <li class="list-group-item d-flex justify-content-between">
                                <a href="{{ route('hermanos.show', $fila['hermano']->id) }}" class="text-body">{{ $fila['hermano']->numero }} · {{ $fila['hermano']->nombre_listado }}</a>
                                <span class="small text-muted">{{ $fila['fecha']->format('d/m/Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-currency-euro me-1"></i> Importe de la cuota</div>
                <div class="card-body">
                    @can('cuotas.editar')
                        <form method="post" action="{{ route('cuotas.importes') }}">
                            @csrf
                            <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                            <div class="mb-3">
                                <label class="form-label" for="importe_mayor">Mayores de edad (€)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="importe_mayor" name="importe_mayor" value="{{ old('importe_mayor', $importe?->importe_mayor) }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="importe_menor">Menores de edad (€)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="importe_menor" name="importe_menor" value="{{ old('importe_menor', $importe?->importe_menor) }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="edad_mayoria">Mayor de edad desde (años)</label>
                                <input type="number" min="1" max="99" class="form-control" id="edad_mayoria" name="edad_mayoria" value="{{ old('edad_mayoria', $importe?->edad_mayoria ?? 18) }}" required>
                            </div>
                            @if ($importe && $importe->anio_cofrade_id !== $anio->id)
                                <div class="alert alert-info small py-2">Se están aplicando los importes de {{ $importe->anioCofrade?->nombre }}. Al guardar se crearán para {{ $anio->nombre }}.</div>
                            @endif
                            <button class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i> Guardar importes</button>
                        </form>
                    @else
                        @if ($importe)
                            <p class="mb-1">Mayores (≥ {{ $importe->edad_mayoria }}): <strong>{{ number_format((float) $importe->importe_mayor, 2, ',', '.') }} €</strong></p>
                            <p class="mb-0">Menores: <strong>{{ number_format((float) $importe->importe_menor, 2, ',', '.') }} €</strong></p>
                        @else
                            <p class="text-muted mb-0">Sin importes definidos.</p>
                        @endif
                    @endcan
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-receipt me-1"></i> Emitir recibos</div>
                <div class="card-body">
                    @if ($importe)
                        <form method="get" action="{{ route('cuotas.recibos') }}" target="_blank">
                            <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                            @include('hermanos._filtros', ['campos' => ['q', 'entidad', 'orden'], 'filtro' => null])
                            <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
                                <label class="small text-muted" for="por_hoja">Recibos por hoja</label>
                                <select class="form-select w-auto" id="por_hoja" name="por_hoja">
                                    @foreach ([1, 2, 3] as $n)
                                        <option value="{{ $n }}" @selected($n === 3)>{{ $n }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-primary" name="formato" value="pdf"><i class="bi bi-file-earmark-pdf me-1"></i> Recibos PDF</button>
                                <button class="btn btn-outline-success" name="formato" value="xlsx"><i class="bi bi-file-earmark-excel me-1"></i> Relación Excel</button>
                            </div>
                            <div class="form-text">Deja el buscador vacío para emitir los recibos de todos los hermanos activos. Escribe un nº o nombre para un recibo individual.</div>
                        </form>
                        <hr>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('cuotas.resumen', ['anio_cofrade_id' => $anio->id]) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-bank me-1"></i> Resumen al cobro (PDF)</a>
                            <a href="{{ route('cuotas.resumen', ['anio_cofrade_id' => $anio->id, 'formato' => 'xlsx']) }}" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-excel me-1"></i> Resumen al cobro (Excel)</a>
                            <a href="{{ route('cuotas.familias', ['anio_cofrade_id' => $anio->id]) }}" class="btn btn-outline-secondary"><i class="bi bi-people me-1"></i> Agrupado por familias</a>
                        </div>
                    @else
                        <p class="text-muted mb-0">Define primero el importe de la cuota para este año cofrade.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($resumen->isNotEmpty())
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-table me-1"></i> Resumen por domicilio de pago</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th class="ps-3">Domicilio de pago</th><th class="text-end">Hermanos</th><th class="text-end">Mayores</th><th class="text-end">Menores</th><th class="text-end pe-3">Total</th></tr></thead>
                    <tbody>
                    @foreach ($resumen as $fila)
                        <tr>
                            <td class="ps-3">{{ $fila['entidad'] }}</td>
                            <td class="text-end">{{ $fila['hermanos'] }}</td>
                            <td class="text-end">{{ $fila['mayores'] }}</td>
                            <td class="text-end">{{ $fila['menores'] }}</td>
                            <td class="text-end pe-3 fw-semibold">{{ number_format($fila['total'], 2, ',', '.') }} €</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot class="fw-bold table-group-divider">
                    <tr>
                        <td class="ps-3">Total</td>
                        <td class="text-end">{{ $resumen->sum('hermanos') }}</td>
                        <td class="text-end">{{ $resumen->sum('mayores') }}</td>
                        <td class="text-end">{{ $resumen->sum('menores') }}</td>
                        <td class="text-end pe-3">{{ number_format($resumen->sum('total'), 2, ',', '.') }} €</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
@endsection
