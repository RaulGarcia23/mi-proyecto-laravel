@extends('layouts.app')

@php
    $hechas = count(array_filter($tareas, fn (array $t) => $t['hecho']));
@endphp

@section('titulo', 'Cambio de año cofrade')
@section('migas', 'Lo que hay que preparar al empezar cada año')

@section('acciones')
    <form method="get" class="d-flex">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $a)
                <option value="{{ $a->id }}" @selected($a->id === $anio->id)>{{ $a->nombre }}{{ $a->actual ? ' (actual)' : '' }}</option>
            @endforeach
        </select>
    </form>
@endsection

@section('contenido')
    <div class="card" style="max-width: 900px">
        <div class="card-header d-flex flex-wrap align-items-center gap-3">
            <span class="fw-semibold"><i class="bi bi-list-check me-1"></i> {{ $anio->nombre }}</span>
            <div class="progress flex-grow-1" style="height: .5rem; max-width: 260px" role="progressbar" aria-label="Tareas hechas" aria-valuenow="{{ $hechas }}" aria-valuemin="0" aria-valuemax="{{ count($tareas) }}">
                <div class="progress-bar bg-success" style="width: {{ round($hechas / max(1, count($tareas)) * 100) }}%"></div>
            </div>
            <span class="small text-muted">{{ $hechas }} de {{ count($tareas) }} hechas</span>
        </div>
        <div class="list-group list-group-flush">
            @foreach ($tareas as $tarea)
                <a href="{{ $tarea['url'] }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <span @class(['icono-aviso', 'text-success bg-success' => $tarea['hecho'], 'text-primary bg-primary' => ! $tarea['hecho'], 'bg-opacity-10'])><i class="bi bi-{{ $tarea['hecho'] ? 'check-lg' : $tarea['icono'] }}"></i></span>
                    <span class="flex-grow-1 min-w-0">
                        <span @class(['fw-semibold d-block', 'text-decoration-line-through text-muted' => $tarea['hecho']])>{{ $tarea['titulo'] }}</span>
                        <span class="small text-muted">{{ $tarea['descripcion'] }}</span>
                    </span>
                    @if ($tarea['hecho'])
                        <span class="badge text-bg-success">Hecho</span>
                    @else
                        <i class="bi bi-chevron-right text-muted small"></i>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
    <p class="small text-muted mt-3">Cada tarea te lleva a la pantalla donde se hace. Vuelve aquí para ver lo que queda.</p>
@endsection
