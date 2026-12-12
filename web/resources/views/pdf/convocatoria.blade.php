@extends('pdf.oficial')

@section('titulo', 'Convocatoria')

@push('estilos')
    <style>
        .destinatario { margin: 6px 0 18px 55%; font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; line-height: 1.35; }
        .orden { margin: 4px 0 12px 18px; padding: 0; }
        .orden li { margin-bottom: 3px; }
    </style>
@endpush

@php
    $horas = match (true) {
        $reunion->hora('hora_primera') !== null && $reunion->hora('hora_segunda') !== null => ', a las '.$reunion->hora('hora_primera').' horas en primera convocatoria y a las '.$reunion->hora('hora_segunda').' horas en segunda',
        $reunion->hora('hora_primera') !== null => ', a las '.$reunion->hora('hora_primera').' horas',
        default => '',
    };
    $articulo = $reunion->esCabildo() ? 'al' : 'a la';
@endphp

@section('contenido')
    @foreach ($destinatarios as $destinatario)
        @include('pdf._membrete')

        @if ($destinatario)
            <div class="destinatario">
                @foreach ($destinatario->lineas as $linea)
                    {{ $linea }}<br>
                @endforeach
            </div>
        @endif

        <h1>CONVOCATORIA</h1>
        <p class="subtitulo">{{ ucfirst($reunion->denominacion()) }}</p>

        <p>Estimado/a hermano/a en Cristo Resucitado:</p>
        <p>
            Por la presente se le convoca {{ $articulo }} {{ $reunion->denominacion() }} que se celebrará el próximo
            {{ $reunion->fecha->translatedFormat('l, j \d\e F \d\e Y') }}{{ $reunion->lugar ? ', en '.$reunion->lugar : '' }}{{ $horas }}@if ($reunion->puntos->isNotEmpty()), con arreglo al siguiente orden del día:@else.@endif
        </p>

        @if ($reunion->puntos->isNotEmpty())
            <ol class="orden">
                @foreach ($reunion->puntos as $punto)
                    <li>{{ $punto->titulo }}</li>
                @endforeach
            </ol>
        @endif

        <p>Rogamos su puntual asistencia.</p>
        <p class="derecha">En {{ config('resucitado.localidad') }}, a {{ now()->translatedFormat('j \d\e F \d\e Y') }}.</p>

        @include('pdf._firmas', ['firmantes' => $firmantes])

        @if (! $loop->last)
            <div class="salto"></div>
        @endif
    @endforeach
@endsection
