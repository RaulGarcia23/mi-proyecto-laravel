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
        $maxDecimos = \App\Services\LoteriaService::MAX_DECIMOS;
        $partes = $sorteo->talonarios->countBy('numero');
        $talonarios = match ($persona) {
            '' => $sorteo->talonarios,
            'sin-entregar' => $sorteo->talonarios->reject(fn ($t) => $t->entregado()),
            'sin-liquidar' => $sorteo->talonarios->filter(fn ($t) => $t->entregado() && $t->fecha_liquidacion === null),
            default => $sorteo->talonarios->filter(fn ($t) => $t->clavePersona() === $persona),
        };
        $personaActual = $porPersona->get($persona);
        $porLiquidar = $talonarios->filter(fn ($t) => $t->entregado() && $t->fecha_liquidacion === null);
        $tarjetas = [
            ['Series entregadas', $resumen['entregados'].' / '.$resumen['talonarios'], 'journal-arrow-up', 'primary'],
            ['Décimos vendidos', number_format($resumen['vendidas'], 0, ',', '.'), 'ticket', 'info'],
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
                        <dt class="col-6 text-muted fw-normal">Décimo</dt><dd class="col-6">@euros($sorteo->precio)</dd>
                        <dt class="col-6 text-muted fw-normal">Donativo</dt><dd class="col-6">@euros($sorteo->donativo)</dd>
                        <dt class="col-6 text-muted fw-normal">Beneficio previsto</dt><dd class="col-6 mb-0 fw-semibold text-success">@euros($resumen['beneficio'])</dd>
                    </dl>
                </div>
            </div>

            @if ($porPersona->isNotEmpty())
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-people me-1"></i> Por persona</div>
                    <div class="table-responsive" style="max-height: 22rem">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="sticky-top"><tr><th>Persona</th><th class="text-center">Series</th><th class="text-center">Décimos</th><th class="text-end">Pendiente</th></tr></thead>
                            <tbody>
                            @foreach ($porPersona as $fila)
                                <tr @class(['table-active' => $persona === $fila['clave']])>
                                    <td>
                                        <a href="{{ route('loteria.show', ['id' => $sorteo->id, 'persona' => $fila['clave']]) }}" class="text-body">{{ $fila['nombre'] }}</a>
                                        @if ($fila['numero'])<span class="text-muted">· nº {{ $fila['numero'] }}</span>@endif
                                    </td>
                                    <td class="text-center">{{ $fila['series'] }}</td>
                                    <td class="text-center">{{ $fila['decimos'] }}</td>
                                    <td class="text-end">
                                        @if ($fila['pendiente'] > 0)
                                            <span class="text-danger fw-semibold">@euros($fila['pendiente'])</span>
                                        @else
                                            <i class="bi bi-check-circle-fill text-success" title="Todo liquidado"></i>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @can('loteria.editar')
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-plus-square me-1"></i> Añadir series</div>
                    <div class="card-body">
                        <form method="post" action="{{ route('loteria.generar', $sorteo->id) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-4">
                                <label class="form-label small" for="cantidad">Series</label>
                                <input type="number" min="1" max="500" class="form-control" id="cantidad" name="cantidad" value="{{ old('cantidad', 10) }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small" for="desde">Empieza en el nº</label>
                                <input type="number" min="1" max="999999" class="form-control @error('desde') is-invalid @enderror" id="desde" name="desde" value="{{ old('desde', $siguiente) }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small" for="participaciones">Décimos cada una</label>
                                <input type="number" min="1" max="{{ $maxDecimos }}" class="form-control @error('participaciones') is-invalid @enderror" id="participaciones" name="participaciones" value="{{ old('participaciones', $maxDecimos) }}" required>
                            </div>
                            <div class="col-12 form-text mt-1">Si tu primera serie es, por ejemplo, la 80, pon 80 y se crearán la 80, 81, 82… Cada serie tiene como mucho {{ $maxDecimos }} décimos.</div>
                            <div class="col-12"><button class="btn btn-outline-primary w-100">Crear series</button></div>
                        </form>
                        @if ($sorteo->talonarios->isNotEmpty())
                            <hr>
                            <form method="post" action="{{ route('loteria.renumerar', $sorteo->id) }}" class="row g-2 align-items-end" data-confirmar="¿Cambiar el número de todas las series de este sorteo?">
                                @csrf
                                <div class="col-7">
                                    <label class="form-label small" for="renumerar-desde">Renumerar todas desde el nº</label>
                                    <input type="number" min="1" max="999999" class="form-control" id="renumerar-desde" name="desde" value="{{ $sorteo->talonarios->min('numero') }}" required>
                                </div>
                                <div class="col-5"><button class="btn btn-outline-secondary w-100">Renumerar</button></div>
                                <div class="col-12 form-text mt-1">Mantiene el orden y las entregas; solo cambia los números. Para cambiar una suelta, usa el lápiz de su fila.</div>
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
                @if ($sorteo->talonarios->isNotEmpty())
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <form method="get" action="{{ route('loteria.show', $sorteo->id) }}" class="d-flex align-items-center gap-2">
                            <span class="fw-semibold text-nowrap">{{ $talonarios->count() }} {{ $talonarios->count() === 1 ? 'serie' : 'series' }}</span>
                            <select name="persona" class="form-select form-select-sm" aria-label="Filtrar series" data-autoenviar>
                                <option value="">Todas</option>
                                <option value="sin-entregar" @selected($persona === 'sin-entregar')>Sin entregar</option>
                                <option value="sin-liquidar" @selected($persona === 'sin-liquidar')>Entregadas sin liquidar</option>
                                @if ($porPersona->isNotEmpty())
                                    <optgroup label="Las de una persona">
                                        @foreach ($porPersona as $fila)
                                            <option value="{{ $fila['clave'] }}" @selected($persona === $fila['clave'])>{{ $fila['nombre'] }} ({{ $fila['series'] }})</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                            @if ($persona !== '')
                                <a href="{{ route('loteria.show', $sorteo->id) }}" class="btn btn-sm btn-link text-nowrap px-1">Quitar filtro</a>
                            @endif
                        </form>
                        @can('loteria.editar')
                            <div class="d-flex flex-wrap gap-2">
                                @if ($sorteo->talonarios->contains(fn ($t) => ! $t->entregado()))
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-entregar" data-titulo="Entregar series" data-marcar="">
                                        <i class="bi bi-people me-1"></i> Entregar varias
                                    </button>
                                @endif
                                @if ($porLiquidar->isNotEmpty())
                                    <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modal-liquidar">
                                        <i class="bi bi-cash-stack me-1"></i> Liquidar varias
                                    </button>
                                @endif
                                <form id="eliminar-talonarios" method="post" action="{{ route('loteria.talonarios.destroy-varios', $sorteo->id) }}" data-confirmar="¿Eliminar las series marcadas?">
                                    @csrf
                                    @method('delete')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i> Eliminar marcadas</button>
                                </form>
                            </div>
                        @endcan
                    </div>
                    @if ($personaActual)
                        <div class="px-3 py-2 border-bottom small bg-body-tertiary">
                            <strong>{{ $personaActual['nombre'] }}</strong> se ha llevado {{ $personaActual['series'] }} {{ $personaActual['series'] === 1 ? 'serie' : 'series' }}
                            ({{ $personaActual['decimos'] }} décimos) · a liquidar @euros($personaActual['a_liquidar']) · liquidado @euros($personaActual['liquidado'])
                            · <span class="{{ $personaActual['pendiente'] > 0 ? 'text-danger fw-semibold' : '' }}">pendiente @euros($personaActual['pendiente'])</span>
                        </div>
                    @endif
                @endif
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>@can('loteria.editar')<input class="form-check-input me-2" type="checkbox" data-marcar-todos="ids[]" aria-label="Marcar todas las series sin entregar">@endcan Serie</th><th>Lo lleva</th><th class="text-end">Vendidos</th><th class="text-end">Liquidado</th><th class="text-end">Pendiente</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($talonarios as $talonario)
                            @php
                                $repartida = ($partes[$talonario->numero] ?? 1) > 1;
                                $liquidada = $talonario->fecha_liquidacion !== null || (float) $talonario->liquidado > 0;
                            @endphp
                            <tr>
                                <td class="fw-semibold text-nowrap">
                                    @can('loteria.editar')
                                        @if ($talonario->entregado())
                                            <input class="form-check-input me-2 invisible" type="checkbox" disabled aria-hidden="true">
                                        @else
                                            <input class="form-check-input me-2" type="checkbox" name="ids[]" value="{{ $talonario->id }}" form="eliminar-talonarios" aria-label="Marcar la serie {{ $talonario->numero }}">
                                        @endif
                                    @endcan
                                    Nº {{ $talonario->numero }}
                                    @if ($repartida)<span class="badge text-bg-warning fw-normal ms-1" title="Esta serie está repartida entre varias personas">repartida</span>@endif
                                    <div class="small text-muted fw-normal">{{ $talonario->participaciones }} {{ $talonario->participaciones === 1 ? 'décimo' : 'décimos' }}</div>
                                </td>
                                <td>
                                    @if ($talonario->entregado())
                                        <a href="{{ route('loteria.show', ['id' => $sorteo->id, 'persona' => $talonario->clavePersona()]) }}" class="text-body">{{ $talonario->nombreResponsable() }}</a>
                                        <div class="small text-muted">{{ $talonario->hermano ? 'Nº '.$talonario->hermano->numero.' · ' : '' }}{{ $talonario->fecha_entrega?->format('d/m/Y') }}</div>
                                    @else
                                        @can('loteria.editar')
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-entregar"
                                                    data-marcar="{{ $talonario->id }}" data-titulo="Entregar la serie nº {{ $talonario->numero }}">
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
                                            <span class="badge text-bg-success">Liquidada</span>
                                        @else
                                            <span class="fw-semibold {{ $talonario->pendiente($precio) > 0 ? 'text-danger' : '' }}">@euros($talonario->pendiente($precio))</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('loteria.editar')
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editar-{{ $talonario->id }}" aria-expanded="false" title="Cambiar número o décimos"><i class="bi bi-pencil"></i></button>
                                        @if (! $liquidada && $talonario->participaciones > 1)
                                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="collapse" data-bs-target="#repartir-{{ $talonario->id }}" aria-expanded="false" title="Repartir la serie entre varias personas"><i class="bi bi-scissors"></i></button>
                                        @endif
                                        @if ($talonario->entregado())
                                            <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#liquidar-{{ $talonario->id }}" aria-expanded="false" title="Liquidar"><i class="bi bi-cash-coin"></i></button>
                                            @if ((float) $talonario->liquidado <= 0)
                                                <form method="post" action="{{ route('loteria.anular', $talonario->id) }}" class="d-inline" data-confirmar="¿Anular la entrega de la serie {{ $talonario->numero }}?">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-secondary" title="Anular entrega"><i class="bi bi-arrow-counterclockwise"></i></button>
                                                </form>
                                            @endif
                                        @else
                                            @if ($repartida)
                                                <form method="post" action="{{ route('loteria.juntar', $talonario->id) }}" class="d-inline" data-confirmar="¿Devolver estos {{ $talonario->participaciones }} décimos al resto de la serie nº {{ $talonario->numero }}?">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-secondary" title="Juntar con el resto de la serie"><i class="bi bi-union"></i></button>
                                                </form>
                                            @endif
                                            <form method="post" action="{{ route('loteria.talonarios.destroy', $talonario->id) }}" class="d-inline" data-confirmar="¿Eliminar la serie nº {{ $talonario->numero }}?">
                                                @csrf
                                                @method('delete')
                                                <button class="btn btn-sm btn-outline-danger" title="Eliminar serie"><i class="bi bi-trash"></i></button>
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
                                                <label class="form-label small" for="numero-{{ $talonario->id }}">Número de la serie</label>
                                                <input type="number" min="1" max="999999" class="form-control form-control-sm" id="numero-{{ $talonario->id }}" name="numero" value="{{ $talonario->numero }}" required>
                                            </div>
                                            <div class="col-sm-4">
                                                <label class="form-label small" for="participaciones-{{ $talonario->id }}">Décimos</label>
                                                <input type="number" min="1" max="{{ $maxDecimos }}" class="form-control form-control-sm" id="participaciones-{{ $talonario->id }}" name="participaciones" value="{{ $talonario->participaciones }}" required>
                                            </div>
                                            <div class="col-sm-4"><button class="btn btn-sm btn-primary w-100">Guardar</button></div>
                                        </form>
                                    </td>
                                </tr>
                                @if (! $liquidada && $talonario->participaciones > 1)
                                    <tr class="collapse" id="repartir-{{ $talonario->id }}">
                                        <td colspan="6">
                                            <form method="post" action="{{ route('loteria.repartir', $talonario->id) }}" class="row g-2 align-items-end">
                                                @csrf
                                                <div class="col-sm-5">
                                                    <label class="form-label small" for="decimos-{{ $talonario->id }}">Décimos que se lleva otra persona</label>
                                                    <input type="number" min="1" max="{{ $talonario->participaciones - 1 }}" class="form-control form-control-sm" id="decimos-{{ $talonario->id }}" name="decimos" value="{{ intdiv($talonario->participaciones, 2) }}" required>
                                                </div>
                                                <div class="col-sm-3"><button class="btn btn-sm btn-warning w-100"><i class="bi bi-scissors me-1"></i> Repartir</button></div>
                                                <div class="col-sm-4 form-text">Esos décimos quedan aparte como otra línea de la serie nº {{ $talonario->numero }}; luego entrégaselos a quien corresponda.</div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                                @if ($talonario->entregado())
                                    <tr class="collapse" id="liquidar-{{ $talonario->id }}">
                                        <td colspan="6">
                                            <form method="post" action="{{ route('loteria.liquidar', $talonario->id) }}" class="row g-2 align-items-end">
                                                @csrf
                                                <div class="col-sm-3">
                                                    <label class="form-label small" for="devueltas-{{ $talonario->id }}">Décimos devueltos sin vender</label>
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
                                            @if ($liquidada)
                                                <form method="post" action="{{ route('loteria.deshacer-liquidacion', $talonario->id) }}" class="mt-2" data-confirmar="¿Deshacer la liquidación de la serie {{ $talonario->numero }}? Volverá a quedar entregada y sin liquidar.">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i> Deshacer liquidación</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @endcan
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">{{ $sorteo->talonarios->isEmpty() ? 'Crea las series con el formulario de la izquierda.' : 'Ninguna serie coincide con el filtro.' }}</td></tr>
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
                        <h5 class="modal-title" id="titulo-modal-entregar" data-modal-titulo>Entregar series</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <fieldset class="mb-3">
                            <legend class="form-label small mb-1">Series que se lleva <span class="text-muted">(marca todas las que quieras)</span></legend>
                            <div class="d-flex flex-wrap gap-1 overflow-auto" style="max-height: 7.5rem">
                                @foreach ($disponibles as $disponible)
                                    <input type="checkbox" class="btn-check" name="ids[]" value="{{ $disponible->id }}" id="entregar-talonario-{{ $disponible->id }}" autocomplete="off" data-marcable>
                                    <label class="btn btn-sm btn-outline-primary" for="entregar-talonario-{{ $disponible->id }}">Nº {{ $disponible->numero }}@if (($partes[$disponible->numero] ?? 1) > 1) ({{ $disponible->participaciones }} déc.)@endif</label>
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

        @if ($porLiquidar->isNotEmpty())
            <div class="modal fade" id="modal-liquidar" tabindex="-1" aria-labelledby="titulo-modal-liquidar" aria-hidden="true" data-modal-accion data-reiniciar>
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <form class="modal-content" method="post" action="{{ route('loteria.liquidar-varios', $sorteo->id) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="titulo-modal-liquidar">Liquidar varias series{{ $personaActual ? ' de '.$personaActual['nombre'] : '' }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted">Marca las series que te han liquidado. Si han devuelto décimos sin vender, apúntalos en su casilla: se cobra lo vendido a @euros($precio) el décimo.</p>
                            <div class="input-group mb-2">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="search" class="form-control" placeholder="Busca por persona o nº de serie…" autocomplete="off" aria-label="Buscar serie" data-filtrar-lista="#lista-liquidar">
                            </div>
                            <div class="list-group lista-seleccion" id="lista-liquidar">
                                @foreach ($porLiquidar as $pendiente)
                                    <div class="list-group-item d-flex align-items-center gap-2" data-texto="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($pendiente->numero.' '.$pendiente->nombreResponsable().' '.($pendiente->hermano?->numero ?? ''))) }}">
                                        <input class="form-check-input mt-0" type="checkbox" name="ids[]" value="{{ $pendiente->id }}" id="liquidar-varios-{{ $pendiente->id }}" @checked($personaActual !== null)>
                                        <label class="flex-grow-1" for="liquidar-varios-{{ $pendiente->id }}">
                                            <span class="fw-semibold">Nº {{ $pendiente->numero }}</span> · {{ $pendiente->nombreResponsable() }}
                                            <span class="small text-muted d-block">{{ $pendiente->participaciones }} décimos · a liquidar @euros($pendiente->aLiquidar($precio))</span>
                                        </label>
                                        <label class="small text-muted text-nowrap" for="liquidar-devueltas-{{ $pendiente->id }}">Devueltos</label>
                                        <input type="number" min="0" max="{{ $pendiente->participaciones }}" class="form-control form-control-sm" style="width: 4.5rem" id="liquidar-devueltas-{{ $pendiente->id }}" name="devueltas[{{ $pendiente->id }}]" value="{{ $pendiente->devueltas }}">
                                    </div>
                                @endforeach
                                <div class="list-group-item text-muted small" data-sin-resultados hidden>Ninguna serie coincide con la búsqueda.</div>
                            </div>
                            <div class="row g-2 mt-3">
                                <div class="col-sm-5">
                                    <label class="form-label small" for="liquidar-fecha">Fecha de la liquidación</label>
                                    <input type="date" class="form-control" id="liquidar-fecha" name="fecha_liquidacion" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button class="btn btn-success"><i class="bi bi-cash-stack me-1"></i> Liquidar marcadas</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endcan
@endsection
