<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Etiquetas</title>
    <style>
        @page { margin: {{ $config['margen_superior_mm'] }}mm 0 0 {{ $config['margen_izquierdo_mm'] }}mm; }
        body { margin: 0; font-family: "DejaVu Sans", sans-serif; font-size: 9pt; }
        table.hoja { border-collapse: collapse; table-layout: fixed; width: {{ $columnas * $config['ancho_mm'] }}mm; }
        table.hoja td { width: {{ $config['ancho_mm'] }}mm; height: {{ $config['alto_mm'] }}mm; padding: 0; vertical-align: middle; }
        .celda { height: {{ $config['alto_mm'] - 8 }}mm; padding: 4mm 5mm; overflow: hidden; }
        .nombre { font-weight: bold; }
        .apretada { font-size: 7.5pt; }
        .salto { page-break-after: always; }
    </style>
</head>
<body>
@forelse ($paginas as $pagina)
    <table class="hoja @if (! $loop->last) salto @endif">
        @foreach ($pagina as $fila)
            <tr>
                @foreach ($fila as $etiqueta)
                    <td>
                        <div @class(['celda', 'apretada' => $etiqueta && count($etiqueta->lineas) > 5])>
                            @if ($etiqueta)
                                @foreach ($etiqueta->lineas as $linea)
                                    <div @class(['nombre' => $loop->index < $etiqueta->nombres])>{{ $linea }}</div>
                                @endforeach
                            @endif
                        </div>
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>
@empty
    <p style="padding: 20mm">No hay hermanos con los criterios seleccionados.</p>
@endforelse
</body>
</html>
