@extends('layouts.app')

@section('titulo', $sorteo->nombre)
@section('migas')
    <a href="{{ route('loteria.index') }}">Lotería</a>{{ $sorteo->fecha_sorteo ? ' / Sorteo del '.$sorteo->fecha_sorteo->format('d/m/Y') : '' }}
@endsection

@section('acciones')
    <a href="{{ route('loteria.exportar', $sorteo->id) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> Hoja de control</a>
    <a href="{{ route('loteria.exportar', ['id' => $sorteo->id, 'formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @can('loteria.editar')
        <a href="{{ route('loteria.edit', $sorteo->id) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i> Editar</a>
    @endcan
@endsection

@section('contenido')
    @php
        $precio = (float) $sorteo->precio;
        $tarjetas = [
            ['Talonarios entregados', $resumen['entregados'].' / '.$resumen['talonarios'], 'journal-arrow-up', 'primary'],
            ['Participaciones vendidas', number_format($resumen['vendidas'], 0, ',', '.'), 'ticket', 'info'],
            ['Liquidado', \App\Support\Moneda::formatear($resumen['liquidado']), 'cash-coin', 'success'],
            ['Pendiente de liquidar', \App\Support\Moneda::formatear($resumen['pendiente']), 'hourglass-split', $resumen['pendiente'] > 0 ? 'danger' : 'secondary'],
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
        <div class="col-xl-4 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-6 text-muted fw-normal">Número(s)</dt><dd class="col-6 font-monospace">{{ $sorteo->numeros ?? '—' }}</dd>
                        <dt class="col-6 text-muted fw-normal">Participación</dt><dd class="col-6">@euros($sorteo->precio)</dd>
                        <dt class="col-6 text-muted fw-normal">Donativo</dt><dd class="col-6">@euros($sorteo->donativo)</dd>
                        <dt class="col-6 text-muted fw-normal">Beneficio previsto</dt><dd class="col-6 mb-0 fw-semibold text-success">@euros($resumen['beneficio'])</dd>
                    </dl>
                </div>
            </div>
            @can('loteria.editar')
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-plus-square me-1"></i> Añadir talonarios</div>
                    <div class="card-body">
                        <form method="post" action="{{ route('loteria.generar', $sorteo->id) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-5">
                                <label class="form-label small" for="cantidad">Talonarios</label>
                                <input type="number" min="1" max="500" class="form-control" id="cantidad" name="cantidad" value="10" required>
                            </div>
                            <div class="col-7">
                                <label class="form-label small" for="participaciones">Participaciones cada uno</label>
                                <input type="number" min="1" max="500" class="form-control" id="participaciones" name="participaciones" value="25" required>
                            </div>
                            <div class="col-12"><button class="btn btn-outline-primary w-100">Crear talonarios</button></div>
                        </form>
                    </div>
                </div>
                @if ($resumen['liquidado'] > 0)
                    <div class="card">
                        <div class="card-header fw-semibold"><i class="bi bi-journal-text me-1"></i> Tesorería</div>
                        <div class="card-body">
                            @if ($sorteo->movimiento_id)
                                <span class="small text-success"><i class="bi bi-check-circle me-1"></i> Ingreso ya registrado en tesorería.</span>
                            @else
                                @can('tesoreria.editar')
                                    <form method="post" action="{{ route('loteria.ingreso', $sorteo->id) }}" class="d-flex gap-2" data-confirmar="¿Registrar {{ \App\Support\Moneda::formatear($resumen['liquidado']) }} como ingreso?">
                                        @csrf
                                        <select name="cuenta_id" class="form-select form-select-sm" aria-label="Cuenta">
                                            @foreach ($cuentas as $cuenta)
                                                <option value="{{ $cuenta->id }}">{{ $cuenta->nombre }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-success text-nowrap">Pasar lo liquidado</button>
                                    </form>
                                @else
                                    <span class="small text-muted">Pide a tesorería que registre el ingreso.</span>
                                @endcan
                            @endif
                        </div>
                    </div>
                @endif
            @endcan
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Talonario</th><th>Lo lleva</th><th class="text-end">Vendidas</th><th class="text-end">Liquidado</th><th class="text-end">Pendiente</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($sorteo->talonarios as $talonario)
                            <tr>
                                <td class="fw-semibold">Nº {{ $talonario->numero }}<div class="small text-muted fw-normal">{{ $talonario->participaciones }} participaciones</div></td>
                                <td>
                                    @if ($talonario->entregado())
                                        {{ $talonario->nombreResponsable() }}
                                        <div class="small text-muted">{{ $talonario->hermano ? 'Nº '.$talonario->hermano->numero.' · ' : '' }}{{ $talonario->fecha_entrega?->format('d/m/Y') }}</div>
                                    @else
                                        @can('loteria.editar')
                                            <form method="post" action="{{ route('loteria.entregar', $talonario->id) }}" class="d-flex gap-1">
                                                @csrf
                                                <input type="number" min="1" name="numero_hermano" class="form-control form-control-sm" style="max-width: 90px" placeholder="Nº herm." aria-label="Nº de hermano">
                                                <input name="responsable" class="form-control form-control-sm" placeholder="o nombre" aria-label="Nombre de quien se lo lleva" maxlength="150">
                                                <button class="btn btn-sm btn-outline-primary" title="Entregar"><i class="bi bi-box-arrow-up-right"></i></button>
                                            </form>
                                        @else
                                            <span class="text-muted">Sin entregar</span>
                                        @endcan
                                    @endif
                                </td>
                                <td class="text-end">{{ $talonario->entregado() ? $talonario->vendidas() : '—' }}</td>
                                <td class="text-end">@euros($talonario->liquidado)</td>
                                <td class="text-end">
                                    @if ($talonario->entregado())
                                        @if ($talonario->fecha_liquidacion && $talonario->pendiente($precio) <= 0)
                                            <span class="badge text-bg-success">Liquidado</span>
                                        @else
                                            <span class="fw-semibold {{ $talonario->pendiente($precio) > 0 ? 'text-danger' : '' }}">@euros($talonario->pendiente($precio))</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('loteria.editar')
                                        @if ($talonario->entregado())
                                            <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#liquidar-{{ $talonario->id }}" aria-expanded="false" title="Liquidar"><i class="bi bi-cash-coin"></i></button>
                                            @if ((float) $talonario->liquidado <= 0)
                                                <form method="post" action="{{ route('loteria.anular', $talonario->id) }}" class="d-inline" data-confirmar="¿Anular la entrega del talonario {{ $talonario->numero }}?">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-secondary" title="Anular entrega"><i class="bi bi-arrow-counterclockwise"></i></button>
                                                </form>
                                            @endif
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                            @can('loteria.editar')
                                @if ($talonario->entregado())
                                    <tr class="collapse" id="liquidar-{{ $talonario->id }}">
                                        <td colspan="6">
                                            <form method="post" action="{{ route('loteria.liquidar', $talonario->id) }}" class="row g-2 align-items-end">
                                                @csrf
                                                <div class="col-sm-3">
                                                    <label class="form-label small" for="devueltas-{{ $talonario->id }}">Devueltas sin vender</label>
                                                    <input type="number" min="0" max="{{ $talonario->participaciones }}" class="form-control form-control-sm" id="devueltas-{{ $talonario->id }}" name="devueltas" value="{{ $talonario->devueltas }}">
                                                </div>
                                                <div class="col-sm-3">
                                                    <label class="form-label small" for="liquidado-{{ $talonario->id }}">Dinero entregado (€)</label>
                                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="liquidado-{{ $talonario->id }}" name="liquidado" value="{{ (float) $talonario->liquidado > 0 ? $talonario->liquidado : number_format($talonario->aLiquidar($precio), 2, '.', '') }}">
                                                </div>
                                                <div class="col-sm-3">
                                                    <label class="form-label small" for="fecha-{{ $talonario->id }}">Fecha</label>
                                                    <input type="date" class="form-control form-control-sm" id="fecha-{{ $talonario->id }}" name="fecha_liquidacion" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}">
                                                </div>
                                                <div class="col-sm-3"><button class="btn btn-sm btn-success w-100">Guardar liquidación</button></div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @endcan
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">Crea los talonarios con el formulario de la izquierda.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
