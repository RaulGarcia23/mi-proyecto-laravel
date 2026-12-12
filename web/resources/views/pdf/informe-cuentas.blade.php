@extends('pdf.layout')

@section('titulo', 'Informe de cuentas · año cofrade '.$anio->nombre)
@section('subtitulo', 'Para presentar en cabildo')

@push('estilos')
    <style>
        h2 { font-size: 10.5pt; color: #861117; margin: 16px 0 6px; }
        .resumen td { font-size: 11pt; padding: 6px 8px; background: #fff !important; }
        .resumen .importe { text-align: right; font-weight: bold; }
        .columnas { width: 100%; }
        .columnas > tbody > tr > td { width: 50%; vertical-align: top; border: 0; background: #fff !important; padding: 0 6px; }
        .firmas { margin-top: 40px; }
        .firmas td { border: 0; background: #fff !important; text-align: center; padding-top: 50px; width: 50%; }
        .firmas span { border-top: 1px solid #555; padding: 4px 40px 0; }
    </style>
@endpush

@section('contenido')
    <table class="resumen">
        <tr><td>Ingresos cobrados</td><td class="importe" style="color:#2e7d5b">@euros($totales['ingresos'])</td></tr>
        <tr><td>Gastos pagados</td><td class="importe" style="color:#b3261e">@euros(-$totales['gastos'])</td></tr>
        <tr class="total"><td>Resultado del ejercicio</td><td class="importe">@euros($balance)</td></tr>
        @if ($totales['pendiente_pago'] > 0 || $totales['pendiente_cobro'] > 0)
            <tr><td class="muted">Pendiente de pago</td><td class="importe muted">@euros($totales['pendiente_pago'])</td></tr>
            <tr><td class="muted">Pendiente de cobro</td><td class="importe muted">@euros($totales['pendiente_cobro'])</td></tr>
        @endif
    </table>

    <table class="columnas">
        <tr>
            <td>
                <h2>Ingresos por categoría</h2>
                <table>
                    <thead><tr><th>Categoría</th><th class="derecha">Importe</th></tr></thead>
                    <tbody>
                    @forelse ($ingresosPorCategoria as $fila)
                        <tr><td>{{ $fila['categoria'] }}</td><td class="derecha">@euros($fila['total'])</td></tr>
                    @empty
                        <tr><td colspan="2" class="muted">Sin ingresos.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </td>
            <td>
                <h2>Gastos por categoría</h2>
                <table>
                    <thead><tr><th>Categoría</th><th class="derecha">Importe</th></tr></thead>
                    <tbody>
                    @forelse ($gastosPorCategoria as $fila)
                        <tr><td>{{ $fila['categoria'] }}</td><td class="derecha">@euros($fila['total'])</td></tr>
                    @empty
                        <tr><td colspan="2" class="muted">Sin gastos.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <h2>Saldo de cuentas a fecha de hoy</h2>
    <table>
        <thead><tr><th>Cuenta</th><th class="derecha">Saldo inicial</th><th class="derecha">Ingresos</th><th class="derecha">Gastos</th><th class="derecha">Saldo</th></tr></thead>
        <tbody>
        @foreach ($cuentas as $fila)
            <tr>
                <td>{{ $fila['cuenta']->nombre }}</td>
                <td class="derecha">@euros($fila['cuenta']->saldo_inicial)</td>
                <td class="derecha">@euros($fila['ingresos'])</td>
                <td class="derecha">@euros(-$fila['gastos'])</td>
                <td class="derecha"><strong>@euros($fila['saldo'])</strong></td>
            </tr>
        @endforeach
        <tr class="total"><td colspan="4">Total disponible</td><td class="derecha">@euros(array_sum(array_column($cuentas, 'saldo')))</td></tr>
        </tbody>
    </table>

    @if ($proveedores)
        <h2>Principales proveedores</h2>
        <table>
            <thead><tr><th>Proveedor</th><th class="derecha">Facturas</th><th class="derecha">Importe</th></tr></thead>
            <tbody>
            @foreach ($proveedores as $fila)
                <tr><td>{{ $fila['proveedor'] }}</td><td class="derecha">{{ $fila['movimientos'] }}</td><td class="derecha">@euros($fila['total'])</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <table class="firmas">
        <tr>
            <td><span>Tesorería</span></td>
            <td><span>V.º B.º Presidencia</span></td>
        </tr>
    </table>
@endsection
