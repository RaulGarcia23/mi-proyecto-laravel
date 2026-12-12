@extends('pdf.layout')

@section('titulo', 'Ficha de hermano nº '.$hermano->numero)
@section('subtitulo', $hermano->baja ? 'BAJA desde '.$hermano->fecha_baja?->format('d/m/Y') : 'Activo')

@push('estilos')
    @include('pdf._ficha-estilos')
@endpush

@section('contenido')
    @include('pdf._ficha-hermano', ['hermano' => $hermano])
@endsection
