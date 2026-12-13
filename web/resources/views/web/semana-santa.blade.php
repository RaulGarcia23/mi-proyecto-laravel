@extends('layouts.publico')

@section('titulo', 'Semana Santa')
@section('descripcion', 'Horario e itinerario de la estación de penitencia de '.config('resucitado.nombre'))

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-1">Semana Santa</h1>
            <p class="mb-0 opacity-75">Horario e itinerario de nuestra estación de penitencia</p>
        </div>
    </header>

    @if ($salida)
        @include('web.partials.cuenta-atras', ['salida' => $salida, 'enlace' => false])
    @endif

    <section class="container py-5" style="max-width: 820px">
        @if ($estacion?->fecha === null && $puntos === [])
            <p class="web-vacio">Muy pronto publicaremos aquí el horario y el itinerario de la próxima estación de penitencia.</p>
        @else
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3 text-center">
                        <div class="col-sm-4">
                            <div class="small text-secondary">Día</div>
                            <div class="fw-semibold">{{ $estacion?->fecha ? \Illuminate\Support\Str::ucfirst($estacion->fecha->translatedFormat('l j \d\e F')) : 'Por determinar' }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-secondary">Salida</div>
                            <div class="fw-semibold">{{ $estacion?->hora('hora_salida') ?? '—' }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-secondary">Entrada</div>
                            <div class="fw-semibold">{{ $estacion?->hora('hora_entrada') ?? '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($puntos !== [])
                <h2 class="web-titulo-seccion">Itinerario</h2>
                <ol class="web-itinerario">
                    @foreach ($puntos as $punto)
                        <li>
                            <span class="hora">{{ $punto['hora'] ?? '' }}</span>
                            <span>{{ $punto['lugar'] }}</span>
                        </li>
                    @endforeach
                </ol>
                <p class="small text-secondary mt-3">Los horarios son orientativos y pueden variar.</p>
            @endif
        @endif
    </section>
@endsection
