@extends('pdf.layout')

@section('titulo', 'Recibos agrupados por familias')
@section('subtitulo', 'Año cofrade '.$anio->nombre.' · '.$familias->count().' familias')

@section('contenido')
    <table>
        <thead><tr><th>Nº</th><th>Hermano</th><th class="centro">Edad</th><th>Domicilio de pago</th><th class="derecha">Cuota</th></tr></thead>
        <tbody>
        @foreach ($familias as $familia)
            <tr class="grupo">
                <td colspan="4">{{ $familia['familia'] }} · {{ $familia['domicilio'] }}</td>
                <td class="derecha">{{ number_format($familia['total'], 2, ',', '.') }} €</td>
            </tr>
            @foreach ($familia['miembros'] as $recibo)
                <tr>
                    <td>{{ $recibo->hermano->numero }}</td>
                    <td>{{ $recibo->hermano->nombre_listado }}</td>
                    <td class="centro">{{ $recibo->hermano->edad }}</td>
                    <td>{{ $recibo->hermano->entidadPago?->descripcion }}</td>
                    <td class="derecha">{{ number_format($recibo->importe, 2, ',', '.') }} €</td>
                </tr>
            @endforeach
        @endforeach
        <tr class="total"><td colspan="4">Total</td><td class="derecha">{{ number_format($familias->sum('total'), 2, ',', '.') }} €</td></tr>
        </tbody>
    </table>
@endsection
