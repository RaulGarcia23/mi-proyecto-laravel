<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>@yield('titulo')</title>
    <style>
        @page { margin: 18mm 14mm 16mm 14mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #2b2a29; }
        .cabecera { border-bottom: 2px solid #861117; padding-bottom: 6px; margin-bottom: 12px; }
        .cabecera td { border: 0; padding: 0; background: #fff !important; vertical-align: middle; }
        .cabecera .escudo { width: 46px; padding-right: 10px; }
        .cabecera .escudo img { width: 46px; height: 46px; }
        .cabecera .hermandad { color: #861117; font-size: 8pt; text-transform: uppercase; letter-spacing: 1px; }
        .cabecera h1 { font-size: 14pt; margin: 2px 0 0; }
        .cabecera .meta { color: #777; font-size: 7.5pt; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #861117; color: #fff; text-align: left; padding: 4px 5px; font-size: 7.5pt; text-transform: uppercase; }
        td { padding: 3px 5px; border-bottom: 1px solid #e6e1dc; vertical-align: top; }
        tr:nth-child(even) td { background: #faf8f6; }
        .grupo td { background: #f6ecd2 !important; font-weight: bold; }
        .derecha { text-align: right; }
        .centro { text-align: center; }
        .total td { font-weight: bold; border-top: 2px solid #861117; background: #fff !important; }
        .pie { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7pt; color: #999; text-align: center; }
        .muted { color: #777; }
    </style>
    @stack('estilos')
</head>
<body>
@hasSection('sin_cabecera')
@else
    @include('pdf._cabecera', ['titulo' => trim($__env->yieldContent('titulo')), 'subtitulo' => trim($__env->yieldContent('subtitulo'))])
@endif
<div class="pie">{{ config('resucitado.nombre') }} · Documento con datos personales: uso interno</div>
@yield('contenido')
</body>
</html>
