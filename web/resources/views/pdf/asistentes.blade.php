@extends('pdf.layout')

@section('titulo', 'Asistentes: '.$reunion->titulo)
@section('subtitulo', $reunion->fecha->format('d/m/Y').' · '.$asistentes->count().' asistentes')

@section('contenido')
    <table>
        <thead><tr><th>Nº</th><th>Apellidos y nombre</th><th>DNI</th><th class="centro">Edad</th><th class="centro">Sorteo</th><th style="width: 22%">Firma</th></tr></thead>
        <tbody>
        @foreach ($asistentes as $hermano)
            <tr>
                <td>{{ $hermano->numero }}</td>
                <td>{{ $hermano->nombre_listado }}</td>
                <td>{{ $hermano->dni }}</td>
                <td class="centro">{{ $hermano->pivot->edad }}</td>
                <td class="centro">{{ $hermano->pivot->sorteo ? 'Sí' : '' }}</td>
                <td></td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
