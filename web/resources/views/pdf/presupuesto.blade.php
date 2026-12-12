@extends('pdf.layout')

@section('titulo', 'Presupuesto '.$anio->nombre)
@section('subtitulo', 'Previsto y realizado · '.now()->format('d/m/Y'))

@section('contenido')
    @php($t = $informe['totales'])
    @foreach (['ingresos' => 'Ingresos', 'gastos' => 'Gastos'] as $clave => $titulo)
        <h3 style="color: #861117; margin: 10px 0 6px; font-size: 12pt">{{ $titulo }}</h3>
        <table style="margin-bottom: 8px">
            <thead><tr><th>Partida</th><th class="derecha">Previsto</th><th class="derecha">Real</th><th class="derecha">Diferencia</th><th class="derecha">% ejecutado</th></tr></thead>
            <tbody>
            @foreach ($informe[$clave] as $fila)
                @continue($fila['previsto'] == 0 && $fila['real'] == 0)
                <tr>
                    <td>{{ $fila['categoria']->nombre }}</td>
                    <td class="derecha">@euros($fila['previsto'])</td>
                    <td class="derecha">@euros($fila['real'])</td>
                    <td class="derecha">@euros($fila['desviacion'])</td>
                    <td class="derecha">{{ $fila['porcentaje'] === null ? '—' : number_format($fila['porcentaje'], 0, ',', '.').' %' }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td>Total {{ mb_strtolower($titulo) }}</td>
                <td class="derecha">@euros($t[$clave.'_previstos'])</td>
                <td class="derecha">@euros($t[$clave.'_reales'])</td>
                <td class="derecha">@euros($t[$clave.'_reales'] - $t[$clave.'_previstos'])</td>
                <td></td>
            </tr>
            </tbody>
        </table>
    @endforeach

    <table style="margin-top: 10px; width: 60%">
        <tr class="total"><td>Resultado previsto</td><td class="derecha">@euros($t['resultado_previsto'])</td></tr>
        <tr class="total"><td>Resultado real</td><td class="derecha">@euros($t['resultado_real'])</td></tr>
    </table>
    <p class="muted" style="margin-top: 8px">«Real» incluye solo movimientos pagados o cobrados.</p>
@endsection
