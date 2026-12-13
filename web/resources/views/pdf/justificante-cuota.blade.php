@extends('pdf.oficial')

@section('titulo', 'Justificante de pago')

@php
    $hermano = $recibo->hermano;
    $tratamiento = $hermano->sexo === 'M' ? 'D.ª' : 'D.';
@endphp

@push('estilos')
    <style>
        .datos { width: 100%; border-collapse: collapse; margin: 14px 0 18px; font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; }
        .datos td { padding: 5px 8px; border-bottom: 1px solid #e6e1dc; }
        .datos td.etq { width: 38%; color: #777; text-transform: uppercase; font-size: 7.5pt; letter-spacing: .5px; }
        .importe { font-size: 13pt; font-weight: bold; color: #861117; }
        .firma { margin-top: 34px; text-align: center; page-break-inside: avoid; }
        .firma .hueco { height: 60px; }
    </style>
@endpush

@section('contenido')
    @include('pdf._membrete')

    <h1>JUSTIFICANTE DE PAGO</h1>
    <p class="subtitulo">Cuota de hermano · Año cofrade {{ $recibo->anioCofrade->nombre }}</p>

    <p>
        La Tesorería de {{ config('resucitado.nombre_oficial') }} hace constar que {{ $tratamiento }} <strong>{{ $hermano->nombre_completo }}</strong>,
        hermano{{ $hermano->sexo === 'M' ? 'a' : '' }} nº {{ $hermano->numero }}, ha abonado la cuota que se detalla:
    </p>

    <table class="datos">
        <tr><td class="etq">Recibo</td><td>{{ $recibo->numero }}</td></tr>
        <tr><td class="etq">Concepto</td><td>Cuota anual de hermano{{ $recibo->mayor_de_edad ? '' : ' (menor de edad)' }} · {{ $recibo->anioCofrade->nombre }}</td></tr>
        <tr><td class="etq">Forma de pago</td><td>{{ $recibo->formaPagoNombre() }}</td></tr>
        <tr><td class="etq">Fecha de cobro</td><td>{{ $recibo->fecha_cobro?->format('d/m/Y') ?? '—' }}</td></tr>
        <tr><td class="etq">Importe</td><td class="importe">@euros($recibo->importe)</td></tr>
    </table>

    <p class="derecha">En {{ config('resucitado.localidad') }}, a {{ now()->translatedFormat('j \d\e F \d\e Y') }}.</p>

    <div class="firma">
        <div>El/La {{ $tesorero['cargo'] }}</div>
        <div class="hueco"></div>
        <div>Fdo.: {{ $tesorero['nombre'] ?? '______________________' }}</div>
    </div>
@endsection
