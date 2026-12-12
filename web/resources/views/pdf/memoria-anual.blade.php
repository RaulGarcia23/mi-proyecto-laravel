@extends('pdf.oficial')

@section('titulo', 'Memoria '.$anio->nombre)

@push('estilos')
    <style>
        .portada { text-align: center; padding-top: 70px; }
        .portada img { width: 150px; height: 150px; }
        .portada .anio { font-size: 26pt; color: #861117; margin-top: 30px; letter-spacing: 2px; }
        .portada .titulo { font-size: 15pt; letter-spacing: 3px; color: #24296B; margin-top: 8px; }
        .portada .nombre { font-size: 10pt; color: #555; margin: 30px 60px 0; }
        .tabla { width: 100%; border-collapse: collapse; font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt; margin-bottom: 8px; }
        .tabla th { text-align: left; color: #861117; font-size: 7.5pt; text-transform: uppercase; border-bottom: 1px solid #d4a72c; padding: 3px 5px; }
        .tabla td { padding: 3px 5px; border-bottom: .5px solid #e2e2e2; vertical-align: top; }
        .tabla .total td { font-weight: bold; border-top: 1px solid #999; }
        .cifras { width: 100%; border-collapse: collapse; margin: 6px 0 10px; }
        .cifras td { width: 25%; text-align: center; padding: 6px; border: .5px solid #e2e2e2; }
        .cifras .valor { font-size: 15pt; font-weight: bold; color: #24296B; }
        .cifras .etiqueta { font-family: "DejaVu Sans", sans-serif; font-size: 7pt; text-transform: uppercase; color: #777; }
    </style>
@endpush

@section('contenido')
    <div class="portada">
        <img src="{{ public_path('img/escudo-pdf.jpg') }}" alt="">
        <div class="anio">{{ $anio->nombre }}</div>
        <div class="titulo">MEMORIA DEL AÑO COFRADE</div>
        <div class="nombre">{{ config('resucitado.nombre_oficial') }}</div>
    </div>
    <div class="salto"></div>

    @if ($presentacion)
        <h2>Presentación</h2>
        <p class="texto">{{ $presentacion }}</p>
    @endif

    @if (array_key_exists('censo', $datos))
        @php($censo = $datos['censo'])
        <h2>Censo de hermanos</h2>
        @if ($censo)
            <table class="cifras">
                <tr>
                    <td><div class="valor">{{ $censo['altas'] }}</div><div class="etiqueta">Altas</div></td>
                    <td><div class="valor">{{ $censo['bajas'] }}</div><div class="etiqueta">Bajas</div></td>
                    <td><div class="valor">{{ $censo['censo'] }}</div><div class="etiqueta">Hermanos al cierre</div></td>
                    <td><div class="valor">{{ $censo['variacion'] === null ? '—' : ($censo['variacion'] > 0 ? '+' : '').number_format($censo['variacion'], 1, ',', '.').' %' }}</div><div class="etiqueta">Variación</div></td>
                </tr>
            </table>
            <p>Durante el año cofrade se incorporaron {{ $censo['altas'] }} nuevos hermanos ({{ $censo['altas_hombres'] }} hombres y {{ $censo['altas_mujeres'] }} mujeres) y causaron baja {{ $censo['bajas'] }}, quedando la nómina en {{ $censo['censo'] }} hermanos.</p>
        @else
            <p class="muted">Sin datos de censo para este año.</p>
        @endif
    @endif

    @if (array_key_exists('junta', $datos))
        <h2>Junta de gobierno</h2>
        @if ($datos['junta'] === [])
            <p class="muted">No consta la composición de la junta.</p>
        @else
            <table class="tabla">
                @foreach ($datos['junta'] as $miembro)
                    <tr><td style="width: 40%">{{ $miembro['cargo'] }}</td><td>{{ $miembro['nombre'] }}</td></tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (array_key_exists('reuniones', $datos))
        <h2>Cabildos y juntas</h2>
        @if ($datos['reuniones']->isEmpty())
            <p class="muted">No hay reuniones registradas.</p>
        @else
            <table class="tabla">
                <tr><th style="width: 15%">Fecha</th><th style="width: 30%">Tipo</th><th>Asunto</th></tr>
                @foreach ($datos['reuniones'] as $reunion)
                    <tr><td>{{ $reunion->fecha->format('d/m/Y') }}</td><td>{{ $reunion->tipoNombre() }}</td><td>{{ $reunion->titulo }}</td></tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (array_key_exists('cultos', $datos))
        <h2>Cultos y actos</h2>
        @if ($datos['cultos']->isEmpty())
            <p class="muted">No hay actos en la agenda.</p>
        @else
            <table class="tabla">
                <tr><th style="width: 15%">Fecha</th><th>Acto</th><th style="width: 30%">Lugar</th></tr>
                @foreach ($datos['cultos'] as $evento)
                    <tr><td>{{ $evento->inicio->format('d/m/Y') }}</td><td>{{ $evento->titulo }}</td><td>{{ $evento->lugar }}</td></tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (array_key_exists('estacion', $datos))
        <h2>Estación de penitencia</h2>
        @if ($datos['estacion'] === null)
            <p class="muted">Sin datos de la estación de penitencia.</p>
        @else
            @php($estacion = $datos['estacion']['estacion'])
            <p>
                @if ($estacion->fecha)
                    La Hermandad realizó su estación de penitencia el {{ $estacion->fecha->translatedFormat('l j \d\e F \d\e Y') }}{{ $estacion->hora('hora_salida') ? ', con salida a las '.$estacion->hora('hora_salida').' horas' : '' }}.
                @endif
                Se expidieron {{ array_sum(array_column($datos['estacion']['resumen'], 'papeletas')) }} papeletas de sitio.
            </p>
            <table class="tabla">
                <tr><th>Sitio</th><th class="derecha">Papeletas</th></tr>
                @foreach ($datos['estacion']['resumen'] as $fila)
                    <tr><td>{{ $fila['sitio'] }}</td><td class="derecha">{{ $fila['papeletas'] }}</td></tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (array_key_exists('caridad', $datos))
        @php($caridad = $datos['caridad'])
        <h2>Caridad</h2>
        @if ($caridad['numero'] === 0)
            <p class="muted">No hay ayudas registradas.</p>
        @else
            <p>La bolsa de caridad atendió a {{ $caridad['destinatarios'] }} personas o familias con {{ $caridad['numero'] }} ayudas, por un total de @euros($caridad['total']).</p>
            <table class="tabla">
                @foreach ($caridad['por_tipo'] as $fila)
                    <tr><td>{{ $fila['nombre'] }}</td><td class="centro">{{ $fila['numero'] }}</td><td class="derecha">@euros($fila['importe'])</td></tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (array_key_exists('bienhechores', $datos))
        <h2>Bienhechores</h2>
        @if ($datos['bienhechores'] === [])
            <p class="muted">No hay donativos registrados.</p>
        @else
            <p>La Hermandad agradece de corazón la generosidad de quienes este año han colaborado con ella:</p>
            <table class="tabla">
                @foreach ($datos['bienhechores'] as $fila)
                    <tr><td style="width: 35%">{{ $fila['nombre'] }}</td><td>{{ $fila['concepto'] }}{{ $fila['destino'] ? ' ('.$fila['destino'].')' : '' }}</td></tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (array_key_exists('patrimonio', $datos))
        <h2>Patrimonio</h2>
        @if ($datos['patrimonio']->isEmpty())
            <p class="muted">No se han incorporado enseres al inventario este año.</p>
        @else
            <table class="tabla">
                <tr><th style="width: 15%">Fecha</th><th>Enser</th><th style="width: 30%">Procedencia</th></tr>
                @foreach ($datos['patrimonio'] as $enser)
                    <tr><td>{{ $enser->fecha_adquisicion?->format('d/m/Y') }}</td><td>{{ $enser->nombre }}</td><td>{{ $enser->procedencia }}</td></tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (array_key_exists('cuentas', $datos))
        @php($cuentas = $datos['cuentas'])
        <h2>Cuentas</h2>
        <table class="tabla">
            <tr><th>Partida</th><th style="width: 18%">Tipo</th><th class="derecha" style="width: 18%">Importe</th></tr>
            @foreach ($cuentas['categorias'] as $fila)
                <tr><td>{{ $fila['categoria'] }}</td><td>{{ $fila['tipo'] === 'ingreso' ? 'Ingreso' : 'Gasto' }}</td><td class="derecha">@euros($fila['total'])</td></tr>
            @endforeach
            <tr class="total"><td colspan="2">Total ingresos</td><td class="derecha">@euros($cuentas['totales']['ingresos'])</td></tr>
            <tr class="total"><td colspan="2">Total gastos</td><td class="derecha">@euros($cuentas['totales']['gastos'])</td></tr>
            <tr class="total"><td colspan="2">Resultado del ejercicio</td><td class="derecha">@euros($cuentas['totales']['ingresos'] - $cuentas['totales']['gastos'])</td></tr>
        </table>
        <p class="muted">Solo movimientos pagados o cobrados.</p>
    @endif

    <p class="derecha" style="margin-top: 24px">En {{ config('resucitado.localidad') }}, a {{ now()->translatedFormat('j \d\e F \d\e Y') }}.</p>
    @include('pdf._firmas', ['firmantes' => $firmantes])
@endsection
