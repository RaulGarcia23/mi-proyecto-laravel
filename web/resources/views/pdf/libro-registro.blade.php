@extends('pdf.oficial')

@section('titulo', 'Libro registro de hermanos')

@push('estilos')
    <style>
        @page { margin: 12mm 14mm 16mm 14mm; }
        .registro { width: 100%; border-collapse: collapse; font-family: "DejaVu Sans", sans-serif; font-size: 7.8pt; }
        .registro th { background: #f3eee6; color: #861117; text-transform: uppercase; font-size: 6.8pt; letter-spacing: .3px; text-align: left; padding: 4px 5px; border-bottom: 1.2px solid #d4a72c; }
        .registro td { padding: 3px 5px; border-bottom: .5px solid #ddd; vertical-align: top; }
        .registro tr.baja td { color: #8a8a8a; }
        .registro .num { text-align: right; width: 34px; font-weight: bold; }
        .folio { position: fixed; bottom: -9mm; right: 0; font-family: "DejaVu Sans", sans-serif; font-size: 7pt; color: #777; }
        .folio:after { content: "Folio " counter(page); }
        .diligencia { margin: 30px 60px 0; font-size: 11pt; line-height: 1.6; }
    </style>
@endpush

@php
    $activos = $hermanos->where('baja', false)->count();
    $primero = $hermanos->first()?->numero;
    $ultimo = $hermanos->last()?->numero;
    $lugarFecha = 'En '.config('resucitado.localidad').', a '.$fecha->translatedFormat('j \d\e F \d\e Y').'.';
@endphp

@section('contenido')
    <div class="folio"></div>

    @include('pdf._membrete')
    <h1>LIBRO REGISTRO DE HERMANOS</h1>
    <div class="diligencia">
        <h2>Diligencia de apertura</h2>
        <p>
            Se extiende la presente diligencia para hacer constar que este Libro Registro de Hermanos de
            {{ config('resucitado.nombre_oficial') }} recoge {{ $hermanos->count() }} asientos, numerados del {{ $primero ?? '—' }} al {{ $ultimo ?? '—' }}
            y ordenados por número de hermano, con los datos de alta y baja que constan en el archivo de la Hermandad.
        </p>
        <p class="derecha">{{ $lugarFecha }}</p>
        @include('pdf._firmas', ['firmantes' => $firmantes])
    </div>
    <div class="salto"></div>

    <table class="registro">
        <thead>
            <tr><th class="num">Nº</th><th>Apellidos y nombre</th><th>DNI</th><th>Nacimiento</th><th>Domicilio</th><th>Alta</th><th>Baja</th><th>Causa de la baja</th></tr>
        </thead>
        <tbody>
        @foreach ($hermanos as $hermano)
            <tr @class(['baja' => $hermano->baja])>
                <td class="num">{{ $hermano->numero }}</td>
                <td>{{ $hermano->nombre_listado }}</td>
                <td>{{ $hermano->dni }}</td>
                <td>{{ $hermano->fecha_nacimiento?->format('d/m/Y') }}</td>
                <td>{{ $hermano->domicilio }}, {{ $hermano->localidad }}</td>
                <td>{{ $hermano->fecha_alta?->format('d/m/Y') ?? $hermano->anioAlta?->nombre }}</td>
                <td>{{ $hermano->fecha_baja?->format('d/m/Y') ?? ($hermano->baja ? 'Sí' : '') }}</td>
                <td>{{ $hermano->causaBaja?->nombre }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="salto"></div>

    @include('pdf._membrete')
    <div class="diligencia">
        <h2>Diligencia de cierre</h2>
        <p>
            Con el asiento número {{ $ultimo ?? '—' }} se cierra el presente Libro Registro de Hermanos, que consta de
            {{ $hermanos->count() }} asientos: {{ $activos }} hermanos en activo y {{ $hermanos->count() - $activos }} bajas.
        </p>
        <p class="derecha">{{ $lugarFecha }}</p>
        @include('pdf._firmas', ['firmantes' => $firmantes])
    </div>
@endsection
