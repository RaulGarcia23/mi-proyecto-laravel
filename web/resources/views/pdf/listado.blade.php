@extends('pdf.layout')

@section('titulo', $listado->titulo)
@section('subtitulo', $listado->total.' hermanos')

@section('contenido')
    <table>
        <thead>
        <tr>
            @foreach ($listado->cabeceras as $cabecera)
                <th>{{ $cabecera }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach ($listado->grupos as $grupo => $filas)
            @if ($listado->agrupado())
                <tr class="grupo"><td colspan="{{ count($listado->cabeceras) }}">{{ $grupo }} ({{ count($filas) }})</td></tr>
            @endif
            @foreach ($filas as $fila)
                <tr>
                    @foreach ($fila as $valor)
                        <td>{{ $valor }}</td>
                    @endforeach
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>
@endsection
