@extends('pdf.oficial')

@section('titulo', 'Alta de hermano')

@push('estilos')
    <style>
        @page { margin: 6mm 10mm 11mm 10mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 1.25; }
        .pie { bottom: -8mm; }
        .cabecera { width: 100%; border-collapse: collapse; }
        .cabecera td { vertical-align: middle; padding: 0; }
        .cabecera .escudo { width: 20%; }
        .cabecera .escudo img { width: 90px; height: 90px; }
        .cabecera .nombre { text-align: center; font-size: 12.5pt; line-height: 1.65; }
        .cabecera .nombre .grupo { font-size: 11.5pt; }
        .cabecera .nombre .alta { display: block; font-weight: bold; font-size: 10.5pt; text-decoration: underline; margin-top: 8px; }
        .numero { text-align: right; font-weight: bold; margin: 2px 0 6px; }
        .numero span { display: inline-block; min-width: 50px; border-bottom: 1px dotted #444; text-align: center; font-weight: normal; color: #1a2a6c; }
        .linea { width: 100%; border-collapse: collapse; margin-top: 9px; }
        .linea td { padding: 0 3px 0 0; white-space: nowrap; vertical-align: bottom; font-weight: bold; }
        .linea td.v { border-bottom: 1px dotted #444; font-weight: normal; color: #1a2a6c; padding-left: 3px; }
        .legal { border: 1px solid #333; padding: 5px 7px; margin: 14px 0 10px; font-family: "DejaVu Serif", serif; font-size: 6.6pt; line-height: 1.25; text-align: justify; }
        .legal p { margin: 0 0 4px; }
        .legal p:last-child { margin-bottom: 0; }
        .fecha-alta { font-weight: bold; text-decoration: underline; font-size: 9.5pt; margin-top: 6px; }
        .fecha-alta span { color: #1a2a6c; }
        .firma { font-weight: bold; margin: 12px 0 0 20px; height: 38px; }
        .separador { border-bottom: 1.5px solid #222; margin: 0 0 12px; }
        .domiciliacion { font-weight: bold; text-decoration: underline; margin-bottom: 4px; }
        .carta { margin: 8px 0 0; font-size: 8.5pt; text-align: left; }
        .efectivo { margin-top: 12px; font-size: 8.5pt; }
    </style>
@endpush

@php
    $h = $hermano;
    $mes = fn ($fecha) => $fecha ? $fecha->copy()->locale('es')->isoFormat('MMMM') : '';
    $alta = $h ? ($h->fecha_alta ?? now()) : null;
    $iban = $h ? \App\Support\Iban::normalizar($h->iban) : null;
    $ibanEspanol = $iban !== null && str_starts_with($iban, 'ES') && strlen($iban) === 24;
    $entidad = $h?->entidadPago?->descripcion ?: ($ibanEspanol ? substr($iban, 4, 4) : '');
    $sucursal = $ibanEspanol ? substr($iban, 8, 4) : '';
    $titular = $h?->titular_nombre ?: ($iban ? $h?->nombre_completo : '');
@endphp

@section('contenido')
    <table class="cabecera">
        <tr>
            <td class="escudo"><img src="{{ public_path('img/escudo.jpg') }}" alt=""></td>
            <td class="nombre">
                <span class="grupo">GRUPO PARROQUIAL DE CULTO</span><br>
                HERMANDAD DE CRISTO SALVADOR<br>
                RESUCITADO Y NTRA. SRA. DEL ALBA Y ROCÍO
                <span class="alta">ALTA DE HERMANO</span>
            </td>
            <td class="escudo"></td>
        </tr>
    </table>

    <div class="numero">Nº de Hermano <span>{{ $h?->numero }}</span></div>

    <table class="linea">
        <tr><td>D./Dª</td><td class="v" style="width: 100%">{{ $h?->nombre_completo }}</td></tr>
    </table>
    <table class="linea">
        <tr>
            <td>Nacido/a el</td><td class="v" style="width: 8%">{{ $h?->fecha_nacimiento?->format('j') }}</td>
            <td>de</td><td class="v" style="width: 20%">{{ $mes($h?->fecha_nacimiento) }}</td>
            <td>De</td><td class="v" style="width: 10%">{{ $h?->fecha_nacimiento?->format('Y') }}</td>
            <td>Con DNI nº</td><td class="v" style="width: 40%">{{ $h?->dni }}</td>
        </tr>
    </table>
    <table class="linea">
        <tr>
            <td>Bautizado/a en</td><td class="v" style="width: 62%">{{ $h?->bautismo_parroquia }}</td>
            <td>, el día</td><td class="v" style="width: 38%">{{ $h?->bautismo_fecha ? $h->bautismo_fecha->format('j').' de '.$mes($h->bautismo_fecha).' de '.$h->bautismo_fecha->format('Y') : '' }}</td>
        </tr>
    </table>
    <table class="linea">
        <tr>
            <td>Libro:</td><td class="v" style="width: 10%">{{ $h?->bautismo_libro }}</td>
            <td>; fol</td><td class="v" style="width: 9%">{{ $h?->bautismo_folio }}</td>
            <td>; núm</td><td class="v" style="width: 9%">{{ $h?->bautismo_numero }}</td>
            <td>, Teléfono fijo</td><td class="v" style="width: 33%">{{ $h?->telefono_fijo }}</td>
            <td>, teléfono móvil</td><td class="v" style="width: 39%">{{ $h?->telefono }}</td>
        </tr>
    </table>
    <table class="linea">
        <tr>
            <td>Con domicilio en</td><td class="v" style="width: 60%">{{ $h?->localidad }}</td>
            <td>provincia de</td><td class="v" style="width: 40%">{{ $h?->provincia }}</td>
        </tr>
    </table>
    <table class="linea">
        <tr>
            <td>Plaza/calle/avda</td><td class="v" style="width: 80%">{{ $h?->domicilio }}</td>
            <td>Cp</td><td class="v" style="width: 20%">{{ $h?->codigo_postal }}</td>
        </tr>
    </table>
    <table class="linea">
        <tr><td>Correo electrónico</td><td class="v" style="width: 100%">{{ $h?->email }}</td></tr>
    </table>

    <div class="legal">
        <p>
            De acuerdo con lo que establece la Ley Orgánica 3/2018, de 5 de diciembre, de Protección de Datos Personales y garantía de los derechos
            digitales, y el Decreto General de la Conferencia Episcopal Española (CEE) sobre la Protección de Datos de la Iglesia Católica en España
            aprobado por la CIX Asamblea Plenaria de la CEE, que ha obtenido la <em>recognitio</em> de la Congregación para los Obispos de la Santa Sede, por
            decreto de fecha 22 de mayo de 2018 según el artículo 91.1 del Reglamento (UE) 2016/679, del Parlamento Europeo y del Consejo de 27 de
            abril de 2016; le informamos que mediante la firma del presente documento, y como solicitante presta su consentimiento expreso a la Diócesis
            de Jaén y a la Parroquia receptora de su solicitud, para recoger, tratar y almacenar los datos personales incluidos en el presente documento,
            que serán tratados de manera lícita, leal, transparente y adecuada, pertinente, limitada, exacta y actualizada, conforme a los valores propios
            de la Iglesia Católica, y de acuerdo con la protección de su dignidad personal, todo ello con la finalidad de atender a su solicitud. Sus datos
            serán conservados de acuerdo a la normativa canónica y legal establecida de acuerdo al objeto de su solicitud siendo depositados en el Archivo
            Histórico Diocesano, tras una duración superior a los 100 años. No se efectuará comunicación ni cesión alguna a otras entidades ni particulares,
            salvo aquellas comunicaciones que se produzcan por obligación y/o necesidad legal y/o canónica. No se producirán transferencias a terceros
            países u organizaciones internacionales.
        </p>
        <p>
            El solicitante puede ejercitar los derechos de acceso, rectificación, supresión y portabilidad de sus datos, de limitación y oposición a su
            tratamiento, así como a no ser objeto de decisiones basadas únicamente en el tratamiento automatizado de sus datos, cuando procedan,
            mediante la remisión de una comunicación escrita al correo electrónico dpd@diocesisdejaen.es o por correo ordinario a Diócesis de Jaén-
            Delegado de Protección de Datos, Plaza de Santa María, 2 (23002) Jaén.
        </p>
        <p>
            Mediante la firma del presente documento declaramos la veracidad de todos los datos recogidos en el mismo y la necesidad de su cesión
            para la inscripción en el Censo de dicho Grupo Parroquial – Hermandad.
        </p>
    </div>

    <div class="fecha-alta">
        EL NUEVO HERMANO, causa alta con fecha: A <span>{{ $alta ? $alta->format('j') : '.........' }}</span>
        de <span>{{ $alta ? $mes($alta) : '....................' }}</span>
        de <span>{{ $alta ? $alta->format('Y') : '..........' }}</span>
    </div>

    <div class="firma">FIRMA:</div>
    <div class="separador"></div>

    <div class="domiciliacion">DOMICILIACIÓN BANCARIA</div>
    <table class="linea">
        <tr>
            <td>ENTIDAD BANCARIA</td><td class="v" style="width: 60%">{{ $entidad }}</td>
            <td>SUCURSAL</td><td class="v" style="width: 40%">{{ $sucursal }}</td>
        </tr>
    </table>

    <p class="carta">
        Muy Sres. míos:<br>
        Les participo que con cargo a mi cuenta corriente/ahorro tengan a bien atender los recibos de la
        {{ mb_strtoupper(config('resucitado.nombre_oficial')) }} hasta nuevo aviso, a nombre de:
    </p>
    <table class="linea">
        <tr><td class="v" style="width: 100%">{{ $titular }}</td></tr>
    </table>
    <table class="linea">
        <tr><td>IBAN</td><td class="v" style="width: 100%; letter-spacing: 1px">{{ \App\Support\Iban::formatear($iban) }}</td></tr>
    </table>

    <div class="efectivo">EL PRIMER AÑO EL PAGO SERÁ EN EFECTIVO.</div>
@endsection
