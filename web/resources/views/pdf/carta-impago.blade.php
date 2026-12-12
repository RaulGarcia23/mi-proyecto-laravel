@extends('pdf.oficial')

@section('titulo', 'Aviso de cuotas pendientes')

@push('estilos')
    <style>
        .destinatario { margin: 6px 0 18px 55%; font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; line-height: 1.35; }
        .deuda { width: 70%; margin: 6px auto 12px; border-collapse: collapse; font-family: "DejaVu Sans", sans-serif; font-size: 9pt; }
        .deuda td { padding: 3px 6px; border-bottom: .5px solid #ddd; }
        .deuda .total td { font-weight: bold; border-top: 1px solid #999; border-bottom: 0; }
    </style>
@endpush

@section('contenido')
    @foreach ($cartas as $carta)
        @include('pdf._membrete')

        <div class="destinatario">
            @foreach ($carta['destinatario']->lineas as $linea)
                {{ $linea }}<br>
            @endforeach
        </div>

        <p>Estimado/a hermano/a en Cristo Resucitado:</p>
        <p>
            Revisando los libros de tesorería de la Hermandad, nos consta que tiene pendientes de pago las siguientes cuotas como hermano/a nº {{ $carta['hermano']->numero }}:
        </p>

        <table class="deuda">
            @foreach ($carta['recibos'] as $recibo)
                <tr>
                    <td>Cuota {{ $recibo->anioCofrade->nombre }}{{ $recibo->estado === 'devuelto' ? ' (recibo devuelto por el banco)' : '' }}</td>
                    <td class="derecha">@euros($recibo->importe)</td>
                </tr>
            @endforeach
            <tr class="total"><td>Total pendiente</td><td class="derecha">@euros($carta['total'])</td></tr>
        </table>

        <p>
            Le rogamos que regularice esta situación en el plazo de un mes, abonando el importe en la secretaría o tesorería de la Hermandad,
            o poniéndose en contacto con nosotros si desea domiciliar el pago o tiene cualquier dificultad: buscaremos juntos la mejor solución.
        </p>
        <p>
            Le recordamos que, conforme a nuestras Reglas, la falta de pago de las cuotas puede dar lugar a la pérdida de la condición de hermano.
            Si ya hubiera realizado el pago, le rogamos disculpe esta comunicación.
        </p>
        <p>Reciba un fraternal saludo.</p>
        <p class="derecha">En {{ config('resucitado.localidad') }}, a {{ now()->translatedFormat('j \d\e F \d\e Y') }}.</p>

        @include('pdf._firmas', ['firmantes' => $firmantes])

        @if (! $loop->last)
            <div class="salto"></div>
        @endif
    @endforeach
@endsection
