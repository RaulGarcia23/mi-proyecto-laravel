@extends('pdf.layout')

@section('titulo', $sorteo->nombre)
@section('subtitulo', ($sorteo->numeros ? 'Nº '.$sorteo->numeros.' · ' : '').\App\Support\Moneda::formatear($sorteo->precio).' la participación')

@section('contenido')
    @php($precio = (float) $sorteo->precio)
    <table>
        <thead><tr><th>Talonario</th><th class="centro">Part.</th><th>Lo lleva</th><th>Entrega</th><th class="centro">Devueltas</th><th class="derecha">A liquidar</th><th class="derecha">Liquidado</th><th style="width: 18%">Firma</th></tr></thead>
        <tbody>
        @foreach ($sorteo->talonarios as $talonario)
            <tr>
                <td>{{ $talonario->numero }}</td>
                <td class="centro">{{ $talonario->participaciones }}</td>
                <td>{{ $talonario->nombreResponsable() }}</td>
                <td>{{ $talonario->fecha_entrega?->format('d/m/Y') }}</td>
                <td class="centro">{{ $talonario->entregado() ? $talonario->devueltas : '' }}</td>
                <td class="derecha">{{ $talonario->entregado() ? \App\Support\Moneda::formatear($talonario->aLiquidar($precio)) : '' }}</td>
                <td class="derecha">{{ (float) $talonario->liquidado > 0 ? \App\Support\Moneda::formatear($talonario->liquidado) : '' }}</td>
                <td></td>
            </tr>
        @endforeach
        <tr class="total">
            <td colspan="5">Total · {{ $resumen['vendidas'] }} participaciones vendidas · beneficio @euros($resumen['beneficio'])</td>
            <td class="derecha">@euros($resumen['a_liquidar'])</td>
            <td class="derecha">@euros($resumen['liquidado'])</td>
            <td></td>
        </tr>
        </tbody>
    </table>
@endsection
