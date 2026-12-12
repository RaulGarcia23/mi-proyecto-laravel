@extends('pdf.layout')

@section('titulo', 'Recibos pendientes de cobro')
@section('subtitulo', ($incluirActual ? 'Incluye los pendientes de '.$actual->nombre : 'Años anteriores y devoluciones').' · '.$morosos->count().' hermanos')

@section('contenido')
    <table>
        <thead><tr><th>Nº</th><th>Hermano</th><th>Teléfono</th><th>Recibos</th><th class="derecha">Deuda</th></tr></thead>
        <tbody>
        @foreach ($morosos as $moroso)
            <tr>
                <td>{{ $moroso['hermano']->numero }}</td>
                <td>{{ $moroso['hermano']->nombre_listado }}</td>
                <td>{{ $moroso['hermano']->telefono }}</td>
                <td>
                    @foreach ($moroso['recibos'] as $recibo)
                        {{ $recibo->anioCofrade->nombre }}: @euros($recibo->importe){{ $recibo->estado === 'devuelto' ? ' (devuelto)' : '' }}@if (! $loop->last), @endif
                    @endforeach
                </td>
                <td class="derecha">@euros($moroso['total'])</td>
            </tr>
        @endforeach
        <tr class="total"><td colspan="4">Total</td><td class="derecha">@euros($morosos->sum('total'))</td></tr>
        </tbody>
    </table>
@endsection
