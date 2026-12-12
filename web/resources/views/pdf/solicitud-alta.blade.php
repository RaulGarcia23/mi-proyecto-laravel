@extends('pdf.oficial')

@section('titulo', 'Solicitud de alta')

@push('estilos')
    <style>
        body { font-size: 10pt; line-height: 1.3; }
        h1 { margin-top: 6px; }
        h2 { margin: 10px 0 2px; }
        .cabecera-solicitud { width: 100%; border-collapse: collapse; margin-bottom: 4px; font-family: "DejaVu Sans", sans-serif; font-size: 9pt; }
        .cabecera-solicitud td { padding: 0; }
        .campos { width: 100%; border-collapse: separate; border-spacing: 8px 5px; margin: 0 -8px; font-family: "DejaVu Sans", sans-serif; }
        .campos td { vertical-align: bottom; padding: 0; }
        .etq { display: block; font-size: 6.5pt; color: #861117; text-transform: uppercase; letter-spacing: .4px; }
        .valor { display: block; border-bottom: 1px solid #999; height: 15px; font-size: 9pt; padding: 1px 2px; white-space: nowrap; overflow: hidden; }
        .declaracion { margin-top: 12px; font-size: 9pt; }
        .firmas { margin-top: 18px; }
        .firmas .hueco { height: 48px; }
    </style>
@endpush

@php
    $valor = fn ($dato) => $hermano ? (string) $dato : '';
    $opciones = fn (array $lista, ?string $elegida) => implode('   ', array_map(fn ($o) => ($elegida !== null && $o === $elegida ? '☒ ' : '☐ ').$o, $lista));
    $fecha = $hermano?->fecha_alta ?? ($hermano ? now() : null);
@endphp

@section('contenido')
    @include('pdf._membrete')

    <h1>SOLICITUD DE ALTA DE HERMANO/A</h1>

    <table class="cabecera-solicitud">
        <tr>
            <td>Nº de hermano/a: <strong>{{ $hermano?->numero ?? '________' }}</strong></td>
            <td class="derecha">Fecha: <strong>{{ $fecha?->format('d/m/Y') ?? '____/____/________' }}</strong></td>
        </tr>
    </table>

    <h2>Datos personales</h2>
    <table class="campos">
        <tr>
            <td style="width: 34%"><span class="etq">Nombre</span><span class="valor">{{ $valor($hermano?->nombre) }}</span></td>
            <td style="width: 33%"><span class="etq">Primer apellido</span><span class="valor">{{ $valor($hermano?->apellido1) }}</span></td>
            <td style="width: 33%"><span class="etq">Segundo apellido</span><span class="valor">{{ $valor($hermano?->apellido2) }}</span></td>
        </tr>
        <tr>
            <td><span class="etq">DNI / NIE</span><span class="valor">{{ $valor($hermano?->dni) }}</span></td>
            <td><span class="etq">Fecha de nacimiento</span><span class="valor">{{ $valor($hermano?->fecha_nacimiento?->format('d/m/Y')) }}</span></td>
            <td><span class="etq">Sexo</span><span class="valor">{{ $opciones(['Hombre', 'Mujer'], $hermano ? ($hermano->sexo === 'M' ? 'Mujer' : 'Hombre') : null) }}</span></td>
        </tr>
        <tr>
            <td colspan="2"><span class="etq">Domicilio</span><span class="valor">{{ $valor($hermano?->domicilio) }}</span></td>
            <td><span class="etq">Código postal</span><span class="valor">{{ $valor($hermano?->codigo_postal) }}</span></td>
        </tr>
        <tr>
            <td><span class="etq">Localidad</span><span class="valor">{{ $valor($hermano?->localidad) }}</span></td>
            <td><span class="etq">Provincia</span><span class="valor">{{ $valor($hermano?->provincia) }}</span></td>
            <td><span class="etq">Teléfono</span><span class="valor">{{ $valor($hermano?->telefono) }}</span></td>
        </tr>
        <tr>
            <td colspan="2"><span class="etq">Correo electrónico</span><span class="valor">{{ $valor($hermano?->email) }}</span></td>
            <td><span class="etq">Cabeza de familia</span><span class="valor">{{ $valor($hermano?->cabeza_familia) }}</span></td>
        </tr>
    </table>

    <h2>Hermandad</h2>
    <table class="campos">
        <tr>
            <td style="width: 34%"><span class="etq">Año cofrade de alta</span><span class="valor">{{ $valor($hermano?->anioAlta?->nombre) }}</span></td>
            <td style="width: 33%"><span class="etq">Costalero/a</span><span class="valor">{{ $opciones(['Sí', 'No'], $hermano ? ($hermano->costalero ? 'Sí' : 'No') : null) }}</span></td>
            <td style="width: 33%"><span class="etq">Paso</span><span class="valor">{{ $opciones($tronos, $hermano?->costalero ? $hermano->trono?->nombre : null) }}</span></td>
        </tr>
    </table>

    <h2>Domiciliación bancaria</h2>
    <table class="campos">
        <tr>
            <td colspan="3"><span class="etq">Entidad / domicilio de pago</span><span class="valor">{{ $valor($hermano?->entidadPago?->descripcion) }}</span></td>
        </tr>
        <tr>
            <td colspan="2" style="width: 67%"><span class="etq">IBAN</span><span class="valor">{{ $valor(\App\Support\Iban::formatear($hermano?->iban)) }}</span></td>
            <td style="width: 33%"><span class="etq">B.I.C.</span><span class="valor">{{ $valor($hermano?->bic) }}</span></td>
        </tr>
        <tr>
            <td style="width: 34%"><span class="etq">DNI del titular de la cuenta</span><span class="valor">{{ $valor($hermano?->titular_dni) }}</span></td>
            <td colspan="2"></td>
        </tr>
    </table>

    <p class="declaracion">
        El/la solicitante declara que los datos que se reflejan en esta solicitud son ciertos y se ceden voluntariamente
        al {{ config('resucitado.nombre_oficial') }}, para su tratamiento en su base de datos con los fines inherentes
        a la Hermandad, no autorizándose su cesión a terceros. Para lo cual firma la presente solicitud en la fecha indicada.
    </p>

    <table class="firmas">
        <tr>
            <td>El/La solicitante</td>
            <td>El/La Secretario/a de la Hermandad</td>
        </tr>
        <tr>
            <td class="hueco"></td>
            <td class="hueco"></td>
        </tr>
        <tr>
            <td>Fdo.: {{ $hermano?->nombre_completo ?? '______________________' }}</td>
            <td>Fdo.: ______________________</td>
        </tr>
    </table>
@endsection
