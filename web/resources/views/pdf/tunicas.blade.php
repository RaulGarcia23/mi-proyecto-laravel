@extends('pdf.layout')

@section('titulo', 'Túnicas prestadas')
@section('subtitulo', $prestamos->count().' túnicas · '.now()->format('d/m/Y'))

@section('contenido')
    <table>
        <thead><tr><th>Túnica</th><th>Talla</th><th>Nº</th><th>Hermano</th><th>Teléfono</th><th>Entregada</th><th class="derecha">Fianza</th><th style="width: 16%">Devuelta (firma)</th></tr></thead>
        <tbody>
        @foreach ($prestamos as $prestamo)
            <tr>
                <td>{{ $prestamo->tunica->codigo }}</td>
                <td>{{ $prestamo->tunica->talla }}</td>
                <td>{{ $prestamo->hermano->numero }}</td>
                <td>{{ $prestamo->hermano->nombre_listado }}</td>
                <td>{{ $prestamo->hermano->telefono }}</td>
                <td>{{ $prestamo->fecha_entrega->format('d/m/Y') }}</td>
                <td class="derecha">{{ (float) $prestamo->fianza > 0 ? \App\Support\Moneda::formatear($prestamo->fianza) : '' }}</td>
                <td></td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
