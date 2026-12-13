@extends('pdf.layout')

@section('sin_cabecera', true)
@section('titulo', 'Recibos '.$anio->nombre)

@push('estilos')
    <style>
        .recibo { border: 1px solid #861117; border-radius: 4px; padding: 8px 10px; margin-bottom: 8mm; height: 72mm; position: relative; page-break-inside: avoid; }
        .recibo td { border: 0; background: #fff !important; padding: 2px 4px; }
        .recibo .titulo { color: #861117; font-weight: bold; font-size: 11pt; }
        .recibo .importe { font-size: 16pt; font-weight: bold; color: #861117; text-align: right; }
        .recibo .etq { color: #777; font-size: 7pt; text-transform: uppercase; width: 30%; }
        .recibo .escudo { width: 40px; }
        .recibo .escudo img { width: 38px; height: 38px; }
        .salto { page-break-after: always; }
    </style>
@endpush

@section('contenido')
    @forelse ($recibos as $recibo)
        <div class="recibo">
            <table>
                <tr>
                    <td class="escudo"><img src="{{ public_path('img/escudo-pdf.jpg') }}" alt=""></td>
                    <td><span class="titulo">{{ config('resucitado.nombre') }}</span><br><span class="muted">Cuota de hermano · Año cofrade {{ $anio->nombre }}</span></td>
                    <td class="derecha"><span class="muted">Recibo nº</span><br><strong>{{ $recibo->numero() }}</strong></td>
                </tr>
            </table>
            <table style="margin-top: 6px">
                <tr><td class="etq">Hermano</td><td><strong>{{ $recibo->hermano->nombre_completo }}</strong> (nº {{ $recibo->hermano->numero }})</td></tr>
                <tr><td class="etq">Domicilio</td><td>{{ $recibo->hermano->domicilio }}, {{ $recibo->hermano->direccion_completa }}</td></tr>
                <tr><td class="etq">Domicilio de pago</td><td>{{ $recibo->hermano->entidadPago?->descripcion ?? '—' }}</td></tr>
                @if ($recibo->hermano->iban)
                    <tr><td class="etq">Cuenta</td><td>{{ $recibo->hermano->iban_oculto }} {{ $recibo->hermano->titular_dni ? '· Titular '.$recibo->hermano->titular_dni : '' }}</td></tr>
                @endif
                <tr><td class="etq">Concepto</td><td>Cuota anual {{ $recibo->mayorDeEdad ? 'mayor' : 'menor' }} de edad</td></tr>
            </table>
            <div class="importe" style="position: absolute; bottom: 8px; right: 12px;">{{ number_format($recibo->importe, 2, ',', '.') }} €</div>
        </div>
        @if ($loop->iteration % $porHoja === 0 && ! $loop->last)
            <div class="salto"></div>
        @endif
    @empty
        <p>No hay recibos con los criterios seleccionados.</p>
    @endforelse
@endsection
