@extends('pdf.layout')

@section('titulo', 'Cortejo · Estación de Penitencia '.$estacion->anioCofrade->nombre)
@section('subtitulo', ($estacion->fecha ? $estacion->fecha->translatedFormat('j \d\e F \d\e Y') : 'Fecha por determinar').' · '.array_sum(array_column($resumen, 'papeletas')).' papeletas')

@section('contenido')
    @forelse ($cortejo as $paso => $tramos)
        <h3 style="color: #861117; margin: 14px 0 6px; font-size: 12pt">{{ $paso === 'Cortejo general' ? $paso : 'Paso de '.$paso }}</h3>
        @foreach ($tramos as $tramo => $papeletas)
            <table style="margin-bottom: 8px">
                <thead><tr><th colspan="6">{{ $tramo }} · {{ $papeletas->count() }}</th></tr></thead>
                <tbody>
                @foreach ($papeletas as $papeleta)
                    <tr>
                        <td style="width: 8%">{{ $papeleta->orden ? 'P. '.(int) ceil($papeleta->orden / 2) : '' }}</td>
                        <td style="width: 8%">{{ $papeleta->numero }}</td>
                        <td style="width: 34%">{{ $papeleta->hermano->nombre_listado }}</td>
                        <td style="width: 22%">{{ $papeleta->sitio->nombre }}</td>
                        <td style="width: 14%">{{ $papeleta->hermano->telefono }}</td>
                        <td class="centro">{{ $papeleta->pagada ? '' : 'Sin pagar' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endforeach
    @empty
        <p class="muted">Todavía no hay papeletas.</p>
    @endforelse

    @if ($resumen !== [])
        <h3 style="color: #861117; margin: 16px 0 6px; font-size: 12pt">Resumen</h3>
        <table>
            <thead><tr><th>Sitio</th><th class="derecha">Papeletas</th><th class="derecha">Pagadas</th><th class="derecha">Cobrado</th></tr></thead>
            <tbody>
            @foreach ($resumen as $fila)
                <tr><td>{{ $fila['sitio'] }}</td><td class="derecha">{{ $fila['papeletas'] }}</td><td class="derecha">{{ $fila['pagadas'] }}</td><td class="derecha">@euros($fila['cobrado'])</td></tr>
            @endforeach
            <tr class="total"><td>Total</td><td class="derecha">{{ array_sum(array_column($resumen, 'papeletas')) }}</td><td class="derecha">{{ array_sum(array_column($resumen, 'pagadas')) }}</td><td class="derecha">@euros(array_sum(array_column($resumen, 'cobrado')))</td></tr>
            </tbody>
        </table>
    @endif
@endsection
