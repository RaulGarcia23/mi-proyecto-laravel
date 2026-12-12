@extends('pdf.layout')

@section('titulo', 'Ingresos y gastos')
@section('subtitulo', $totales['movimientos'].' movimientos')

@section('contenido')
    <table>
        <thead>
        <tr><th>Fecha</th><th>Concepto</th><th>Categoría</th><th>Cuenta</th><th>Proveedor</th><th>Nº fact.</th><th class="derecha">IVA</th><th class="derecha">Importe</th></tr>
        </thead>
        <tbody>
        @foreach ($movimientos as $m)
            <tr>
                <td>{{ $m->fecha->format('d/m/Y') }}</td>
                <td>{{ $m->concepto }}{{ $m->estado === 'pendiente' ? ' (pendiente)' : '' }}</td>
                <td>{{ $m->categoria->nombre }}</td>
                <td>{{ $m->cuenta->nombre }}</td>
                <td>{{ $m->proveedor?->nombre }}</td>
                <td>{{ $m->numero_factura }}</td>
                <td class="derecha">{{ $m->con_iva ? \App\Support\Moneda::formatear($m->iva_importe) : '' }}</td>
                <td class="derecha" style="color: {{ $m->esGasto() ? '#b3261e' : '#2e7d5b' }}">@euros($m->importeConSigno())</td>
            </tr>
        @endforeach
        <tr class="total"><td colspan="7">Ingresos cobrados</td><td class="derecha">@euros($totales['ingresos'])</td></tr>
        <tr class="total"><td colspan="7">Gastos pagados</td><td class="derecha">@euros(-$totales['gastos'])</td></tr>
        <tr class="total"><td colspan="7">Balance</td><td class="derecha">@euros($totales['ingresos'] - $totales['gastos'])</td></tr>
        </tbody>
    </table>
@endsection
