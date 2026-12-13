@extends('layouts.app')

@section('titulo', 'Inicio')
@section('migas', 'Año cofrade en curso: '.$anioActual->nombre)

@section('acciones')
    @can('hermanos.editar')
        <a href="{{ route('hermanos.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Nuevo hermano</a>
    @endcan
@endsection

@section('contenido')
    <div class="card portada-inicio mb-4">
        <img src="{{ asset('img/fondo-titulares.jpg') }}" alt="Cristo Salvador Resucitado y Ntra. Sra. del Alba y Rocío">
        <div class="card-body d-flex flex-column justify-content-center">
            <div class="lema">Resurrexit sicut dixit, alleluia</div>
            <div class="fw-semibold mt-1">{{ config('resucitado.nombre_oficial') }}</div>
            <div class="small text-muted mt-1">Año cofrade {{ $anioActual->nombre }} · {{ number_format($contadores['activos'], 0, ',', '.') }} hermanos activos</div>
        </div>
    </div>
    @if ($primerosPasos)
        <div class="card mb-4 primeros-pasos">
            <div class="card-header d-flex flex-wrap align-items-center gap-3">
                <span class="fw-semibold"><i class="bi bi-rocket-takeoff me-1"></i> Primeros pasos</span>
                <div class="progress flex-grow-1" style="height: .5rem; max-width: 260px" role="progressbar" aria-label="Configuración completada" aria-valuenow="{{ $primerosPasos['hechos'] + $primerosPasos['omitidos'] }}" aria-valuemin="0" aria-valuemax="{{ $primerosPasos['total'] }}">
                    <div class="progress-bar bg-success" style="width: {{ round(($primerosPasos['hechos'] + $primerosPasos['omitidos']) / max(1, $primerosPasos['total']) * 100) }}%"></div>
                </div>
                <span class="small text-muted">{{ $primerosPasos['hechos'] }} de {{ $primerosPasos['total'] }} hechos{{ $primerosPasos['omitidos'] ? ' · '.$primerosPasos['omitidos'].' no hacen falta' : '' }}</span>
                <form method="post" action="{{ route('primeros-pasos.omitir') }}" class="ms-auto" data-confirmar="Se ocultan todos los pasos pendientes. Podrás volver a verlos desde Administración › Ajustes." data-confirmar-boton="Ocultar">
                    @csrf
                    <input type="hidden" name="clave" value="todos">
                    <button class="btn btn-sm btn-link text-muted text-decoration-none p-0">Ocultar todos</button>
                </form>
            </div>
            <div class="list-group list-group-flush">
                @foreach ($primerosPasos['pendientes'] as $paso)
                    <div class="list-group-item d-flex align-items-center gap-3">
                        <a href="{{ $paso['url'] }}" class="d-flex align-items-center gap-3 flex-grow-1 min-w-0 text-body text-decoration-none">
                            <span class="icono-aviso text-primary bg-primary bg-opacity-10"><i class="bi bi-{{ $paso['icono'] }}"></i></span>
                            <span class="flex-grow-1 min-w-0">
                                <span class="fw-semibold d-block">{{ $paso['titulo'] }}</span>
                                <span class="small text-muted">{{ $paso['descripcion'] }}</span>
                            </span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                        <form method="post" action="{{ route('primeros-pasos.omitir') }}">
                            @csrf
                            <input type="hidden" name="clave" value="{{ $paso['clave'] }}">
                            <button class="btn btn-sm btn-outline-secondary text-nowrap" data-bs-toggle="tooltip" title="Está bien así; no volverá a salir"><i class="bi bi-check2 me-1"></i>No hace falta</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    <div class="row g-3 mb-4">
        @if ($gestiona)
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-bell me-1"></i> Pendiente</div>
                @if ($avisos === [])
                    <div class="card-body text-muted"><i class="bi bi-check2-circle text-success me-1"></i> Todo al día. No hay nada pendiente.</div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($avisos as $aviso)
                            <a @if ($aviso['url']) href="{{ $aviso['url'] }}" @endif class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                                <span class="icono-aviso text-{{ $aviso['nivel'] }} bg-{{ $aviso['nivel'] }} bg-opacity-10"><i class="bi bi-{{ $aviso['icono'] }}"></i></span>
                                <span class="flex-grow-1">{{ $aviso['texto'] }}</span>
                                @if ($aviso['url'])<i class="bi bi-chevron-right text-muted small"></i>@endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        @endif
        <div class="{{ $gestiona ? 'col-lg-5' : 'col-12' }}">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-calendar3 me-1"></i> Próximos actos</span>
                    <a href="{{ route('agenda.index') }}" class="small">Ver agenda</a>
                </div>
                @if ($proximos->isEmpty())
                    <div class="card-body text-muted">No hay nada previsto en los próximos 30 días.</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($proximos as $elemento)
                            <li class="list-group-item d-flex gap-3 align-items-center">
                                <span class="fecha-agenda border-{{ $elemento['color'] }}">
                                    <span class="dia">{{ $elemento['inicio']->format('j') }}</span>
                                    <span class="mes">{{ $elemento['inicio']->translatedFormat('M') }}</span>
                                </span>
                                <span class="min-w-0">
                                    <span class="fw-semibold d-block text-truncate">{{ $elemento['titulo'] }}</span>
                                    <span class="small text-muted">{{ $elemento['inicio']->translatedFormat('l') }}{{ $elemento['todo_el_dia'] ? '' : ' · '.$elemento['inicio']->format('H:i') }}{{ $elemento['lugar'] ? ' · '.$elemento['lugar'] : '' }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
    @php
        $tarjetas = [
            ['Hermanos activos', $contadores['activos'], 'people-fill', 'primary'],
            ['Mayores de edad', $mayores, 'person-fill', 'info'],
            ['Menores de edad', $menores, 'balloon-fill', 'warning'],
            ['Costaleros', $contadores['costaleros'], 'person-arms-up', 'success'],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($tarjetas as [$etiqueta, $valor, $icono, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="card tarjeta-dato h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icono bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icono }}"></i></div>
                        <div>
                            <div class="valor">{{ number_format($valor, 0, ',', '.') }}</div>
                            <div class="etiqueta">{{ $etiqueta }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @can('listados.ver')
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-bar-chart me-1"></i> Altas por año cofrade</div>
                <div class="card-body" style="height: 300px">
                    <canvas data-grafico="bar" data-etiqueta="Altas" data-valores='@json($altasPorAnio)'></canvas>
                </div>
                @if ($censoInicial)
                    <div class="card-footer bg-body small text-muted">Sin contar {{ $censoInicial['anio'] }}, el censo inicial ({{ $censoInicial['hermanos'] }} hermanos).@can('listados.ver') <a href="{{ route('estadisticas.index') }}">Ver estadísticas</a>@endcan</div>
                @endif
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-pie-chart me-1"></i> Hermanos activos por edad</div>
                <div class="card-body" style="height: 300px">
                    <canvas data-grafico="doughnut" data-valores='@json($distribucionEdades)'></canvas>
                </div>
            </div>
        </div>
    </div>
    @endcan

    @if ($gestiona)
    <div class="row g-3">
        @can('listados.ver')
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-gender-ambiguous me-1"></i> Por sexo</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span>Hombres</span><strong>{{ $contadores['hombres'] }}</strong></div>
                    <div class="progress mb-3" style="height: 8px">
                        <div class="progress-bar" style="width: {{ $contadores['activos'] ? round($contadores['hombres'] * 100 / $contadores['activos']) : 0 }}%"></div>
                    </div>
                    <div class="d-flex justify-content-between mb-2"><span>Mujeres</span><strong>{{ $contadores['mujeres'] }}</strong></div>
                    <div class="progress" style="height: 8px">
                        <div class="progress-bar bg-warning" style="width: {{ $contadores['activos'] ? round($contadores['mujeres'] * 100 / $contadores['activos']) : 0 }}%"></div>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between text-muted small"><span>Hermanos de baja (histórico)</span><span>{{ $contadores['bajas'] }}</span></div>
                </div>
            </div>
        </div>
        @endcan
        @can('cuotas.ver')
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-cash-coin me-1"></i> Cuotas {{ $anioActual->nombre }}</div>
                <div class="card-body">
                    @if ($importe)
                        <div class="d-flex justify-content-between mb-2"><span>Cuota mayores (≥ {{ $importe->edad_mayoria }})</span><strong>{{ number_format((float) $importe->importe_mayor, 2, ',', '.') }} €</strong></div>
                        <div class="d-flex justify-content-between mb-3"><span>Cuota menores</span><strong>{{ number_format((float) $importe->importe_menor, 2, ',', '.') }} €</strong></div>
                        <div class="p-3 rounded-4 bg-primary bg-opacity-10">
                            <div class="small text-muted">Recaudación prevista</div>
                            <div class="fs-3 fw-bold text-primary text-nowrap">{{ number_format($recaudacionPrevista, 2, ',', '.') }} €</div>
                        </div>
                    @else
                        <p class="text-muted mb-0">No hay importes definidos para este año.</p>
                    @endif
                </div>
            </div>
        </div>
        @endcan
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-lightning me-1"></i> Accesos rápidos</div>
                <div class="list-group list-group-flush">
                    @can('listados.ver')
                        <a class="list-group-item list-group-item-action" href="{{ route('listados.mostrar', 'alfabetico') }}"><i class="bi bi-sort-alpha-down me-2"></i>Listado alfabético</a>
                        <a class="list-group-item list-group-item-action" href="{{ route('etiquetas.index') }}"><i class="bi bi-tags me-2"></i>Imprimir etiquetas</a>
                    @endcan
                    @can('cuotas.ver')
                        <a class="list-group-item list-group-item-action" href="{{ route('cuotas.index') }}"><i class="bi bi-receipt me-2"></i>Emitir recibos</a>
                    @endcan
                    @can('junta.ver')
                        <a class="list-group-item list-group-item-action" href="{{ route('junta.index') }}"><i class="bi bi-award me-2"></i>Junta directiva</a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection
