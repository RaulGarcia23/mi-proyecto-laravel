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
                            <div class="col-4">
                                <label class="form-label small" for="cantidad">Talonarios</label>
                                <input type="number" min="1" max="500" class="form-control" id="cantidad" name="cantidad" value="{{ old('cantidad', 10) }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small" for="desde">Empieza en el nº</label>
                                <input type="number" min="1" max="999999" class="form-control @error('desde') is-invalid @enderror" id="desde" name="desde" value="{{ old('desde', $siguiente) }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small" for="participaciones">Particip. cada uno</label>
                                <input type="number" min="1" max="500" class="form-control" id="participaciones" name="participaciones" value="{{ old('participaciones', 25) }}" required>
                            </div>
                            <div class="col-12 form-text mt-1">Si tu serie empieza, por ejemplo, en el 80, pon 80 y se crearán el 80, 81, 82…</div>
                            <div class="col-12"><button class="btn btn-outline-primary w-100">Crear talonarios</button></div>
                        </form>
                        @if ($sorteo->talonarios->isNotEmpty())
                            <hr>
                            <form method="post" action="{{ route('loteria.renumerar', $sorteo->id) }}" class="row g-2 align-items-end" data-confirmar="¿Cambiar el número de todos los talonarios de este sorteo?">
                                @csrf
                                <div class="col-7">
                                    <label class="form-label small" for="renumerar-desde">Renumerar todos desde el nº</label>
                                    <input type="number" min="1" max="999999" class="form-control" id="renumerar-desde" name="desde" value="{{ $sorteo->talonarios->min('numero') }}" required>
                                </div>
                                <div class="col-5"><button class="btn btn-outline-secondary w-100">Renumerar</button></div>
                                <div class="col-12 form-text mt-1">Mantiene el orden y las entregas; solo cambia los números. Para cambiar uno suelto, usa el lápiz de su fila.</div>
                            </form>
                        @endif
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
                @can('loteria.editar')
                    @if ($sorteo->talonarios->isNotEmpty())
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">{{ $sorteo->talonarios->count() }} talonarios</span>
                            <div class="d-flex gap-2">
                                @if ($sorteo->talonarios->contains(fn ($t) => ! $t->entregado()))
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-entregar" data-titulo="Entregar talonarios" data-marcar="">
                                        <i class="bi bi-people me-1"></i> Entregar varios a una persona
                                    </button>
                                @endif
                                <form id="eliminar-talonarios" method="post" action="{{ route('loteria.talonarios.destroy-varios', $sorteo->id) }}" data-confirmar="¿Eliminar los talonarios marcados?">
                                    @csrf
                                    @method('delete')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i> Eliminar marcados</button>
                                </form>
                            </div>
                        </div>
                    @endif
                @endcan
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>@can('loteria.editar')<input class="form-check-input me-2" type="checkbox" data-marcar-todos="ids[]" aria-label="Marcar todos los talonarios sin entregar">@endcan Talonario</th><th>Lo lleva</th><th class="text-end">Vendidas</th><th class="text-end">Liquidado</th><th class="text-end">Pendiente</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($sorteo->talonarios as $talonario)
                            <tr>
                                <td class="fw-semibold text-nowrap">
                                    @can('loteria.editar')
                                        @if ($talonario->entregado())
                                            <input class="form-check-input me-2 invisible" type="checkbox" disabled aria-hidden="true">
                                        @else
                                            <input class="form-check-input me-2" type="checkbox" name="ids[]" value="{{ $talonario->id }}" form="eliminar-talonarios" aria-label="Marcar el talonario {{ $talonario->numero }}">
                                        @endif
                                    @endcan
                                    Nº {{ $talonario->numero }}<div class="small text-muted fw-normal">{{ $talonario->participaciones }} participaciones</div>
                                </td>
                                <td>
                                    @if ($talonario->entregado())
                                        {{ $talonario->nombreResponsable() }}
                                        <div class="small text-muted">{{ $talonario->hermano ? 'Nº '.$talonario->hermano->numero.' · ' : '' }}{{ $talonario->fecha_entrega?->format('d/m/Y') }}</div>
                                    @else
                                        @can('loteria.editar')
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-entregar"
                                                    data-marcar="{{ $talonario->id }}" data-titulo="Entregar el talonario nº {{ $talonario->numero }}">
                                                <i class="bi bi-person-check me-1"></i> Entregar
                                            </button>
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
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editar-{{ $talonario->id }}" aria-expanded="false" title="Cambiar número o participaciones"><i class="bi bi-pencil"></i></button>
                                        @if ($talonario->entregado())
                                            <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#liquidar-{{ $talonario->id }}" aria-expanded="false" title="Liquidar"><i class="bi bi-cash-coin"></i></button>
                                            @if ((float) $talonario->liquidado <= 0)
                                                <form method="post" action="{{ route('loteria.anular', $talonario->id) }}" class="d-inline" data-confirmar="¿Anular la entrega del talonario {{ $talonario->numero }}?">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-secondary" title="Anular entrega"><i class="bi bi-arrow-counterclockwise"></i></button>
                                                </form>
                                            @endif
                                        @else
                                            <form method="post" action="{{ route('loteria.talonarios.destroy', $talonario->id) }}" class="d-inline" data-confirmar="¿Eliminar el talonario nº {{ $talonario->numero }}?">
                                                @csrf
                                                @method('delete')
                                                <button class="btn btn-sm btn-outline-danger" title="Eliminar talonario"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                            @can('loteria.editar')
                                <tr class="collapse" id="editar-{{ $talonario->id }}">
                                    <td colspan="6">
                                        <form method="post" action="{{ route('loteria.talonarios.update', $talonario->id) }}" class="row g-2 align-items-end">
                                            @csrf
                                            @method('put')
                                            <div class="col-sm-4">
                                                <label class="form-label small" for="numero-{{ $talonario->id }}">Número del talonario</label>
                                                <input type="number" min="1" max="999999" class="form-control form-control-sm" id="numero-{{ $talonario->id }}" name="numero" value="{{ $talonario->numero }}" required>
                                            </div>
                                            <div class="col-sm-4">
                                                <label class="form-label small" for="participaciones-{{ $talonario->id }}">Participaciones</label>
                                                <input type="number" min="1" max="500" class="form-control form-control-sm" id="participaciones-{{ $talonario->id }}" name="participaciones" value="{{ $talonario->participaciones }}" required>
                                            </div>
                                            <div class="col-sm-4"><button class="btn btn-sm btn-primary w-100">Guardar</button></div>
                                        </form>
                                    </td>
                                </tr>
                            @endcan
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
                                            @if ($talonario->fecha_liquidacion || (float) $talonario->liquidado > 0)
                                                <form method="post" action="{{ route('loteria.deshacer-liquidacion', $talonario->id) }}" class="mt-2" data-confirmar="¿Deshacer la liquidación del talonario {{ $talonario->numero }}? Volverá a quedar entregado y sin liquidar.">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i> Deshacer liquidación</button>
                                                </form>
                                            @endif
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

    @can('loteria.editar')
        @php
            $yaTienen = $sorteo->talonarios->whereNotNull('hermano_id')->countBy('hermano_id');
            $disponibles = $sorteo->talonarios->reject(fn ($t) => $t->entregado());
        @endphp
        <div class="modal fade" id="modal-entregar" tabindex="-1" aria-labelledby="titulo-modal-entregar" aria-hidden="true" data-modal-accion data-reiniciar>
            <div class="modal-dialog modal-dialog-scrollable">
                <form class="modal-content" method="post" action="{{ route('loteria.entregar-varios', $sorteo->id) }}" data-entrega-talonario>
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="titulo-modal-entregar" data-modal-titulo>Entregar talonarios</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <fieldset class="mb-3">
                            <legend class="form-label small mb-1">Talonarios que se lleva <span class="text-muted">(marca todos los que quieras)</span></legend>
                            <div class="d-flex flex-wrap gap-1 overflow-auto" style="max-height: 7.5rem">
                                @foreach ($disponibles as $disponible)
                                    <input type="checkbox" class="btn-check" name="ids[]" value="{{ $disponible->id }}" id="entregar-talonario-{{ $disponible->id }}" autocomplete="off" data-marcable>
                                    <label class="btn btn-sm btn-outline-primary" for="entregar-talonario-{{ $disponible->id }}">Nº {{ $disponible->numero }}</label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="input-group mb-2">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="search" class="form-control" placeholder="Busca por nombre, apellidos o nº de hermano…" autocomplete="off" aria-label="Buscar hermano" data-filtrar-lista="#lista-hermanos-loteria">
                        </div>
                        <div class="list-group lista-seleccion" id="lista-hermanos-loteria">
                            @foreach ($hermanos as $hermano)
                                <label class="list-group-item list-group-item-action d-flex align-items-center gap-2" data-texto="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($hermano->numero.' '.$hermano->nombre_completo.' '.$hermano->nombre_listado)) }}">
                                    <input class="form-check-input mt-0" type="radio" name="hermano_id" value="{{ $hermano->id }}">
                                    <span class="text-muted small font-monospace" style="min-width: 3.5rem">nº {{ $hermano->numero }}</span>
                                    <span class="flex-grow-1">{{ $hermano->nombre_listado }}</span>
                                    @if ($yaTienen->has($hermano->id))
                                        <span class="badge text-bg-info">ya tiene {{ $yaTienen[$hermano->id] }}</span>
                                    @endif
                                </label>
                            @endforeach
                            <div class="list-group-item text-muted small" data-sin-resultados hidden>Ningún hermano coincide con la búsqueda.</div>
                        </div>
                        <div class="row g-2 mt-3">
                            <div class="col-sm-7">
                                <label class="form-label small" for="entregar-responsable">¿No es hermano? Escribe su nombre</label>
                                <input class="form-control" id="entregar-responsable" name="responsable" maxlength="150" placeholder="Ej.: Bar Paco" data-excluye-radio="hermano_id">
                            </div>
                            <div class="col-sm-5">
                                <label class="form-label small" for="entregar-fecha">Fecha de entrega</label>
                                <input type="date" class="form-control" id="entregar-fecha" name="fecha_entrega" value="{{ now()->toDateString() }}">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-primary"><i class="bi bi-person-check me-1"></i> Entregar</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection
