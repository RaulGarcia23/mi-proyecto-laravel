@extends('pdf.layout')

@section('titulo', 'Resumen de recibos al cobro')
@section('subtitulo', 'Año cofrade '.$anio->nombre)

@section('contenido')
    <table>
        <thead><tr><th>Domicilio de pago</th><th class="derecha">Hermanos</th><th class="derecha">Mayores</th><th class="derecha">Menores</th><th class="derecha">Total</th></tr></thead>
        <tbody>
        @foreach ($resumen as $fila)
            <tr>
                <td>{{ $fila['entidad'] }}</td>
                <td class="derecha">{{ $fila['hermanos'] }}</td>
                <td class="derecha">{{ $fila['mayores'] }}</td>
                <td class="derecha">{{ $fila['menores'] }}</td>
                <td class="derecha">{{ number_format($fila['total'], 2, ',', '.') }} €</td>
            </tr>
        @endforeach
        <tr class="total">
            <td>Total</td>
            <td class="derecha">{{ $resumen->sum('hermanos') }}</td>
            <td class="derecha">{{ $resumen->sum('mayores') }}</td>
            <td class="derecha">{{ $resumen->sum('menores') }}</td>
            <td class="derecha">{{ number_format($resumen->sum('total'), 2, ',', '.') }} €</td>
        </tr>
        </tbody>
    </table>
@endsection
