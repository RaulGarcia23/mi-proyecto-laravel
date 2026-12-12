@extends('pdf.layout')

@section('titulo', 'Junta directiva')
@section('subtitulo', 'Año cofrade '.$anio->nombre)

@section('contenido')
    <table>
        <thead><tr><th style="width: 34%">Cargo</th><th>Nombre</th><th>Nº</th><th>Teléfono</th></tr></thead>
        <tbody>
        @forelse ($miembros as $miembro)
            <tr>
                <td><strong>{{ $miembro->cargo?->nombre }}</strong></td>
                <td>{{ $miembro->nombre_mostrado }}</td>
                <td>{{ $miembro->hermano?->numero }}</td>
                <td>{{ $miembro->hermano?->telefono }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">Sin junta registrada.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
