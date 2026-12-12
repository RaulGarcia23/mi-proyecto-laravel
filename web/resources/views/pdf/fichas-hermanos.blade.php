@extends('pdf.layout')

@section('titulo', 'Fichas de hermanos')
@section('sin_cabecera', '1')

@push('estilos')
    @include('pdf._ficha-estilos')
@endpush

@section('contenido')
    @foreach ($hermanos as $hermano)
        @include('pdf._cabecera', [
            'titulo' => e('Ficha de hermano nº '.$hermano->numero),
            'subtitulo' => e($hermano->baja ? 'BAJA desde '.$hermano->fecha_baja?->format('d/m/Y') : 'Activo'),
        ])
        @include('pdf._ficha-hermano', ['hermano' => $hermano])
        @if (! $loop->last)
            <div class="salto"></div>
        @endif
    @endforeach
@endsection
