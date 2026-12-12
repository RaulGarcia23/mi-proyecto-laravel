@extends('pdf.oficial')

@section('titulo', 'Agradecimiento')

@push('estilos')
    <style>
        .destinatario { margin: 6px 0 22px 55%; font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; line-height: 1.35; }
        .cita { margin: 22px 40px; text-align: center; font-style: italic; color: #555; }
    </style>
@endpush

@php
    $hermano = $donativo->hermano;
    $lineas = $hermano ? array_values(array_filter([$hermano->nombre_completo, $hermano->domicilio, trim($hermano->codigo_postal.' '.$hermano->localidad)])) : [$donativo->nombreDonante()];
    $tratamiento = $hermano ? 'Querido/a hermano/a en Cristo Resucitado:' : 'Estimado/a amigo/a:';
@endphp

@section('contenido')
    @include('pdf._membrete')

    <div class="destinatario">
        @foreach ($lineas as $linea)
            {{ $linea }}<br>
        @endforeach
    </div>

    <p>{{ $tratamiento }}</p>
    <p>
        En nombre de la Junta de Gobierno y de todos los hermanos de {{ config('resucitado.nombre_oficial') }},
        queremos expresarle nuestro más sincero agradecimiento por su generoso donativo
        ({{ \Illuminate\Support\Str::lcfirst($donativo->concepto) }}{{ $donativo->destino ? ', destinado a '.\Illuminate\Support\Str::lcfirst($donativo->destino) : '' }}),
        recibido el {{ $donativo->fecha->translatedFormat('j \d\e F \d\e Y') }}.
    </p>
    <p>
        Gestos como el suyo hacen posible que la Hermandad siga dando culto a sus Sagrados Titulares y atendiendo a quienes más lo necesitan.
        Puede tener la seguridad de que le tendremos presente en nuestras oraciones.
    </p>
    <p class="cita">«Cada uno dé como propuso en su corazón: no con tristeza, ni por necesidad, porque Dios ama al dador alegre» (2 Cor 9, 7)</p>
    <p>Con nuestro agradecimiento y un fraternal saludo,</p>
    <p class="derecha">En {{ config('resucitado.localidad') }}, a {{ now()->translatedFormat('j \d\e F \d\e Y') }}.</p>

    @include('pdf._firmas', ['firmantes' => $firmantes])
@endsection
