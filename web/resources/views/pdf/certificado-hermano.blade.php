@extends('pdf.oficial')

@section('titulo', 'Certificado de hermano')

@php
    $mujer = $hermano->sexo === 'M';
    $tratamiento = $mujer ? 'D.ª' : 'D.';
    $o = $mujer ? 'a' : 'o';
    $alta = $hermano->fecha_alta ? 'el '.$hermano->fecha_alta->translatedFormat('j \d\e F \d\e Y') : 'en el año cofrade '.$hermano->anioAlta->nombre;
@endphp

@push('estilos')
    <style>
        .certifica { font-family: "DejaVu Sans", sans-serif; font-weight: bold; letter-spacing: 2px; margin: 18px 0 10px; }
        .cuerpo p { text-indent: 2em; }
    </style>
@endpush

@section('contenido')
    @include('pdf._membrete')

    <h1>CERTIFICADO DE HERMANO</h1>
    <p class="subtitulo">Hermano{{ $mujer ? 'a' : '' }} nº {{ $hermano->numero }}</p>

    <div class="cuerpo">
        <p>
            {{ $firmantes['secretario'] ?? '______________________________' }}, {{ $firmantes['cargo_secretario'] }}
            de {{ config('resucitado.nombre_oficial') }},
        </p>

        <p class="certifica">CERTIFICA:</p>

        <p>
            Que {{ $tratamiento }} <strong>{{ $hermano->nombre_completo }}</strong>@if ($hermano->dni), con DNI/NIE {{ $hermano->dni }},@endif
            figura inscrit{{ $o }} en el libro registro de hermanos de esta Hermandad con el número <strong>{{ $hermano->numero }}</strong>,
            habiendo causado alta {{ $alta }}.
        </p>

        @if ($hermano->baja)
            <p>
                Que causó baja el {{ $hermano->fecha_baja?->translatedFormat('j \d\e F \d\e Y') ?? '(fecha no registrada)' }},
                habiendo pertenecido a la Hermandad durante {{ $antiguedad }} {{ $antiguedad === 1 ? 'año' : 'años' }}.
            </p>
        @else
            <p>
                Que a la fecha de hoy continúa de alta como herman{{ $o }}, con una antigüedad de <strong>{{ $antiguedad }} {{ $antiguedad === 1 ? 'año' : 'años' }}</strong>.
            </p>
        @endif

        <p>
            Y para que así conste y surta los efectos oportunos, a petición de la persona interesada, expido el presente certificado
            con el visto bueno del/de la {{ $firmantes['cargo_preside'] }}.
        </p>
    </div>

    <p class="derecha">En {{ config('resucitado.localidad') }}, a {{ now()->translatedFormat('j \d\e F \d\e Y') }}.</p>

    @include('pdf._firmas', ['firmantes' => $firmantes])
@endsection
