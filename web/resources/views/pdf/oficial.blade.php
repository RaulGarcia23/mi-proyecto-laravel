<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>@yield('titulo')</title>
    <style>
        @page { margin: 14mm 20mm 18mm 20mm; }
        body { font-family: "DejaVu Serif", serif; font-size: 10.5pt; color: #222; line-height: 1.45; }
        .membrete { text-align: center; margin-bottom: 10px; }
        .membrete img { width: 62px; height: 62px; }
        .membrete .nombre { font-family: "DejaVu Sans", sans-serif; color: #861117; font-size: 8pt; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; margin: 4px 40px 0; line-height: 1.3; }
        .membrete .filete { border-bottom: 1.5px solid #d4a72c; width: 35%; margin: 6px auto 0; }
        h1 { font-size: 13pt; text-align: center; letter-spacing: 1px; margin: 12px 0 2px; color: #24296B; }
        .subtitulo { text-align: center; font-style: italic; color: #555; margin: 0 0 14px; }
        h2 { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; text-transform: uppercase; letter-spacing: .5px; color: #861117; margin: 16px 0 6px; }
        h3 { font-size: 10.5pt; margin: 12px 0 4px; page-break-after: avoid; }
        p { margin: 0 0 8px; text-align: justify; }
        .texto { white-space: pre-line; text-align: left; }
        .derecha { text-align: right; }
        .centro { text-align: center; }
        .muted { color: #777; }
        .salto { page-break-after: always; }
        .aviso { font-family: "DejaVu Sans", sans-serif; border: 1px solid #861117; color: #861117; text-align: center; font-size: 8pt; padding: 3px; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px; }
        .firmas { width: 100%; margin-top: 34px; border-collapse: collapse; page-break-inside: avoid; }
        .firmas td { width: 50%; text-align: center; vertical-align: top; padding: 0 4px; }
        .firmas .hueco { height: 60px; }
        .firmas .firmante { font-size: 9pt; }
        .pie { position: fixed; bottom: -11mm; left: 0; right: 0; font-family: "DejaVu Sans", sans-serif; font-size: 6.5pt; color: #999; text-align: center; }
    </style>
    @stack('estilos')
</head>
<body>
<div class="pie">{{ config('resucitado.nombre_oficial') }}</div>
@yield('contenido')
</body>
</html>
