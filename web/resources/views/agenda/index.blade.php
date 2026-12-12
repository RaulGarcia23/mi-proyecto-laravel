@extends('layouts.app')

@section('titulo', 'Agenda')
@section('migas', ucfirst($inicio->translatedFormat('F \d\e Y')))

@section('acciones')
    <div class="btn-group">
        <a href="{{ route('agenda.index', ['mes' => $inicio->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-outline-secondary" aria-label="Mes anterior"><i class="bi bi-chevron-left"></i></a>
        <a href="{{ route('agenda.index') }}" class="btn btn-outline-secondary">Hoy</a>
        <a href="{{ route('agenda.index', ['mes' => $inicio->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-outline-secondary" aria-label="Mes siguiente"><i class="bi bi-chevron-right"></i></a>
    </div>
    @can('agenda.editar')
        <a href="{{ route('agenda.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nuevo acto</a>
    @endcan
@endsection

@section('contenido')
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table calendario mb-0">
                        <thead><tr>@foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $dia)<th>{{ $dia }}</th>@endforeach</tr></thead>
                        <tbody>
                        @foreach ($semanas as $semana)
                            <tr>
                                @foreach ($semana as $dia)
                                    <td @class(['otro-mes' => $dia->month !== $inicio->month, 'hoy' => $dia->isToday()])>
                                        @can('agenda.editar')
                                            <a href="{{ route('agenda.create', ['fecha' => $dia->toDateString()]) }}" class="numero-dia text-decoration-none" title="Añadir acto este día">{{ $dia->day }}</a>
                                        @else
                                            <span class="numero-dia">{{ $dia->day }}</span>
                                        @endcan
                                        @foreach ($elementos->get($dia->toDateString(), collect()) as $elemento)
                                            <a @if ($elemento['evento'] && auth()->user()?->can('agenda.editar')) href="{{ route('agenda.edit', $elemento['evento']->id) }}" @elseif ($elemento['url']) href="{{ $elemento['url'] }}" @endif
                                               class="acto bg-{{ $elemento['color'] }} bg-opacity-25 text-decoration-none"
                                               title="{{ $elemento['titulo'] }}{{ $elemento['todo_el_dia'] ? '' : ' · '.$elemento['inicio']->format('H:i') }}">
                                                {{ $elemento['todo_el_dia'] ? '' : $elemento['inicio']->format('H:i').' ' }}{{ $elemento['titulo'] }}
                                            </a>
                                        @endforeach
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-4 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-list-ul me-1"></i> Próximos 60 días</div>
                @if ($proximos->isEmpty())
                    <div class="card-body text-muted">No hay nada previsto.</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($proximos as $elemento)
                            <li class="list-group-item d-flex gap-3 align-items-center">
                                <span class="fecha-agenda border-{{ $elemento['color'] }}">
                                    <span class="dia">{{ $elemento['inicio']->format('j') }}</span>
                                    <span class="mes">{{ $elemento['inicio']->translatedFormat('M') }}</span>
                                </span>
                                <span class="min-w-0 flex-grow-1">
                                    <span class="fw-semibold d-block text-truncate">{{ $elemento['titulo'] }}</span>
                                    <span class="small text-muted">{{ $elemento['tipo'] }}{{ $elemento['todo_el_dia'] ? '' : ' · '.$elemento['inicio']->format('H:i') }}{{ $elemento['lugar'] ? ' · '.$elemento['lugar'] : '' }}</span>
                                </span>
                                @if ($elemento['evento'])
                                    @can('agenda.editar')
                                        <a href="{{ route('agenda.edit', $elemento['evento']->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                @elseif ($elemento['url'])
                                    <a href="{{ $elemento['url'] }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-right"></i></a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @if ($enlaceCalendario)
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-phone me-1"></i> Ver la agenda en el móvil</div>
                    <div class="card-body">
                        <p class="small text-muted">Añade este enlace como «calendario suscrito» en Google Calendar, el iPhone u Outlook y verás los actos en el móvil. Es personal: no lo compartas.</p>
                        <div class="input-group input-group-sm mb-2">
                            <input class="form-control font-monospace" value="{{ $enlaceCalendario }}" readonly aria-label="Enlace del calendario" id="enlace-calendario">
                            <button class="btn btn-outline-secondary" type="button" data-copiar="#enlace-calendario" title="Copiar"><i class="bi bi-clipboard"></i></button>
                        </div>
                        <form method="post" action="{{ route('agenda.enlace') }}" data-confirmar="¿Crear un enlace nuevo? El actual dejará de funcionar.">
                            @csrf
                            <button class="btn btn-sm btn-link p-0">Renovar el enlace</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
