<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Carnet de hermano nº {{ $hermano->numero }}</title>
    <style>
        @page { margin: 15mm; }
        body { margin: 0; font-family: "DejaVu Sans", sans-serif; color: #2b2a29; }
        .carnet { width: 85.6mm; height: 54mm; border: 0.3mm dashed #999; border-radius: 3mm; overflow: hidden; position: relative; }
        .franja { background: #861117; color: #fff; padding: 2.2mm 3mm; height: 11mm; }
        .franja td { vertical-align: middle; padding: 0; border: 0; color: #fff; }
        .franja img { width: 10mm; height: 10mm; border-radius: 1mm; }
        .franja .nombre-hermandad { font-size: 5.6pt; text-transform: uppercase; letter-spacing: .3px; line-height: 1.25; padding-left: 2mm; }
        .cuerpo { padding: 3mm 4mm 0; }
        .etiqueta { font-size: 5.5pt; color: #777; text-transform: uppercase; letter-spacing: .5px; }
        .numero { font-size: 20pt; font-weight: bold; color: #861117; line-height: 1; }
        .nombre { font-size: 9.5pt; font-weight: bold; margin-top: 2mm; line-height: 1.2; }
        .pie { position: absolute; left: 4mm; right: 4mm; bottom: 3mm; font-size: 6.5pt; }
        .pie td { padding: 0; border: 0; }
        .aviso { margin-top: 6mm; font-size: 8pt; color: #777; }
    </style>
</head>
<body>
<div class="carnet">
    <div class="franja">
        <table style="width: 100%; border-collapse: collapse">
            <tr>
                <td style="width: 10mm"><img src="{{ public_path('img/escudo-pdf.jpg') }}" alt=""></td>
                <td class="nombre-hermandad">{{ config('resucitado.nombre_oficial') }}</td>
            </tr>
        </table>
    </div>
    <div class="cuerpo">
        <div class="etiqueta">Herman{{ $hermano->sexo === 'M' ? 'a' : 'o' }} nº</div>
        <div class="numero">{{ $hermano->numero }}</div>
        <div class="nombre">{{ $hermano->nombre_completo }}</div>
    </div>
    <table class="pie" style="border-collapse: collapse">
        <tr>
            <td><span class="etiqueta">Desde</span><br>{{ $hermano->fecha_alta?->format('d/m/Y') ?? $hermano->anioAlta->nombre }}</td>
            <td style="text-align: right"><span class="etiqueta">Año cofrade</span><br>{{ $anio->nombre }}</td>
        </tr>
    </table>
</div>
<p class="aviso">Recorta por la línea de puntos. Este carnet acredita la condición de hermano para el año cofrade {{ $anio->nombre }}.</p>
</body>
</html>
