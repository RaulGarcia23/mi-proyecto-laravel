@extends('pdf.oficial')

@section('titulo', isset($libro) ? 'Libro de actas' : 'Acta')

@push('estilos')
    <style>
        .orden { margin: 4px 0 10px 18px; padding: 0; }
        .orden li { margin-bottom: 2px; }
        .acuerdo { border-left: 3px solid #d4a72c; padding: 3px 0 3px 8px; margin: 4px 0 8px; }
        .aprobacion { font-style: italic; color: #555; margin-top: 16px; }
        .asistentes { width: 100%; border-collapse: collapse; font-family: "DejaVu Sans", sans-serif; font-size: 8pt; }
        .asistentes td { width: 50%; padding: 1px 4px; border-bottom: 1px solid #eee; }
        .portada { text-align: center; padding-top: 70mm; }
        .portada img { width: 120px; height: 120px; }
        .portada h1 { font-size: 22pt; margin-top: 18px; }
    </style>
@endpush

@section('contenido')
    @isset($libro)
        <div class="portada">
            <img src="{{ public_path('img/escudo-pdf.jpg') }}" alt="">
            <h1>LIBRO DE ACTAS</h1>
            <p class="subtitulo">{{ $libro }}</p>
            <p class="centro">{{ config('resucitado.nombre_oficial') }}</p>
            <p class="centro muted">{{ count($actas) === 1 ? '1 acta' : count($actas).' actas' }}</p>
        </div>
        @if (count($actas) > 0)
            <div class="salto"></div>
        @endif
    @endisset

    @foreach ($actas as $reunion)
        @include('pdf._acta', ['reunion' => $reunion, 'firmantes' => $firmantes[$reunion->id] ?? []])
        @if (! $loop->last)
            <div class="salto"></div>
        @endif
    @endforeach
@endsection
