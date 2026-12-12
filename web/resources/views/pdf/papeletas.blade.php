@extends('pdf.oficial')

@section('titulo', 'Papeletas de sitio')

@push('estilos')
    <style>
        @page { margin: 10mm 14mm; }
        .papeleta { height: 86mm; border: 1.5px solid #861117; border-radius: 6px; padding: 5mm 6mm; margin-bottom: 4mm; position: relative; font-family: "DejaVu Sans", sans-serif; font-size: 9pt; }
        .corte { border-bottom: 1px dashed #aaa; margin: 0 0 4mm; }
        .cab { width: 100%; border-collapse: collapse; }
        .cab td { vertical-align: middle; padding: 0; }
        .cab img { width: 16mm; height: 16mm; }
        .hermandad { color: #861117; font-size: 6.8pt; text-transform: uppercase; font-weight: bold; line-height: 1.25; }
        .titulo { font-family: "DejaVu Serif", serif; font-size: 12pt; color: #24296B; letter-spacing: .5px; margin-top: 1mm; }
        .numero { text-align: right; font-size: 7pt; color: #777; text-transform: uppercase; }
        .numero strong { display: block; font-size: 20pt; color: #861117; line-height: 1; }
        .datos { width: 100%; border-collapse: collapse; margin-top: 4mm; }
        .datos td { padding: 1.5mm 0; border-bottom: 1px solid #eee; vertical-align: top; }
        .datos .etq { width: 26%; color: #861117; font-size: 6.8pt; text-transform: uppercase; }
        .datos .valor { font-size: 10pt; }
        .indicaciones { margin-top: 3mm; font-size: 8pt; color: #444; white-space: pre-line; }
        .pie-papeleta { position: absolute; bottom: 4mm; left: 6mm; right: 6mm; font-size: 7.5pt; color: #777; }
        .pagada { float: right; font-weight: bold; color: #2e7d5b; }
        .pendiente { float: right; font-weight: bold; color: #c0392b; }
    </style>
@endpush

@section('contenido')
    @foreach ($papeletas as $papeleta)
        <div class="papeleta">
            <table class="cab">
                <tr>
                    <td style="width: 19mm"><img src="{{ public_path('img/escudo-pdf.jpg') }}" alt=""></td>
                    <td>
                        <div class="hermandad">{{ config('resucitado.nombre_oficial') }}</div>
                        <div class="titulo">PAPELETA DE SITIO · Estación de Penitencia {{ $estacion->anioCofrade->nombre }}</div>
                    </td>
                    <td class="numero" style="width: 26mm">Nº<strong>{{ $papeleta->numero }}</strong></td>
                </tr>
            </table>
            <table class="datos">
                <tr><td class="etq">Hermano/a</td><td class="valor"><strong>{{ $papeleta->hermano->nombre_completo }}</strong> · nº {{ $papeleta->hermano->numero }}</td></tr>
                <tr><td class="etq">Sitio</td><td class="valor"><strong>{{ $papeleta->sitio->nombre }}</strong>{{ $papeleta->trono ? ' · Paso de '.$papeleta->trono->nombre : '' }}{{ $papeleta->tramo ? ' · Tramo '.$papeleta->tramo : '' }}</td></tr>
                <tr>
                    <td class="etq">Salida</td>
                    <td class="valor">
                        {{ $estacion->fecha ? ucfirst($estacion->fecha->translatedFormat('l, j \d\e F \d\e Y')) : '________________' }}{{ $estacion->hora('hora_salida') ? ' · '.$estacion->hora('hora_salida').' h' : '' }}
                    </td>
                </tr>
            </table>
            @if ($estacion->observaciones)
                <div class="indicaciones">{{ $estacion->observaciones }}</div>
            @endif
            <div class="pie-papeleta">
                Esta papeleta es personal e intransferible. Preséntala al diputado de tu tramo.
                @if ($papeleta->pagada)
                    <span class="pagada">PAGADA · @euros($papeleta->importe)</span>
                @else
                    <span class="pendiente">PENDIENTE DE PAGO · @euros($papeleta->importe)</span>
                @endif
            </div>
        </div>
        @if (! $loop->last)
            @if ($loop->iteration % 3 === 0)
                <div class="salto"></div>
            @else
                <div class="corte"></div>
            @endif
        @endif
    @endforeach
    @if (count($papeletas) === 0)
        <p class="centro muted">No hay papeletas.</p>
    @endif
@endsection
