@extends('pdf.layout')

@section('titulo', 'Memoria de caridad '.$anio->nombre)
@section('subtitulo', $resumen['numero'].' ayudas · '.\App\Support\Moneda::formatear($resumen['total']))

@section('contenido')
    <h3 style="color: #861117; margin: 6px 0; font-size: 12pt">Por tipo de ayuda</h3>
    <table style="margin-bottom: 10px">
        <thead><tr><th>Tipo</th><th class="centro">Ayudas</th><th class="derecha">Importe</th></tr></thead>
        <tbody>
        @foreach ($resumen['por_tipo'] as $fila)
            <tr><td>{{ $fila['nombre'] }}</td><td class="centro">{{ $fila['numero'] }}</td><td class="derecha">@euros($fila['importe'])</td></tr>
        @endforeach
        <tr class="total"><td>Total</td><td class="centro">{{ $resumen['numero'] }}</td><td class="derecha">@euros($resumen['total'])</td></tr>
        </tbody>
    </table>

    <h3 style="color: #861117; margin: 6px 0; font-size: 12pt">Por entidad</h3>
    <table style="margin-bottom: 10px">
        <thead><tr><th>Entidad</th><th class="centro">Ayudas</th><th class="derecha">Importe</th></tr></thead>
        <tbody>
        @foreach ($resumen['por_entidad'] as $fila)
            <tr><td>{{ $fila['entidad'] }}</td><td class="centro">{{ $fila['numero'] }}</td><td class="derecha">@euros($fila['importe'])</td></tr>
        @endforeach
        </tbody>
    </table>

    <p>Se ha atendido a <strong>{{ $resumen['destinatarios'] }}</strong> {{ $resumen['destinatarios'] === 1 ? 'persona o familia' : 'personas o familias' }} distintas.</p>

    <h3 style="color: #861117; margin: 10px 0 6px; font-size: 12pt">Relación de ayudas</h3>
    <table>
        <thead><tr><th>Fecha</th><th>Tipo</th><th>Entidad</th>@if ($detalle)<th>Destinatario y descripción</th>@endif<th class="derecha">Importe</th></tr></thead>
        <tbody>
        @foreach ($ayudas as $ayuda)
            <tr>
                <td>{{ $ayuda->fecha->format('d/m/Y') }}</td>
                <td>{{ $ayuda->tipoNombre() }}</td>
                <td>{{ $ayuda->entidad ?? 'Directa' }}</td>
                @if ($detalle)
                    <td>{{ $ayuda->destinatario.($ayuda->descripcion ? ' · '.$ayuda->descripcion : '') }}</td>
                @endif
                <td class="derecha">{{ $ayuda->importe === null ? '' : \App\Support\Moneda::formatear($ayuda->importe) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
