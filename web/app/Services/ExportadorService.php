<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportadorService
{
    /**
     * @param  list<string>  $cabeceras
     * @param  iterable<list<string|int|float|null>>  $filas
     */
    public function xlsx(string $nombre, array $cabeceras, iterable $filas): BinaryFileResponse
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        $writer = new Writer(new Options(compressionLevel: 9));
        $writer->openToFile($ruta);
        $writer->addRow(Row::fromValuesWithStyle($cabeceras, (new Style)->withFontBold(true)->withBackgroundColor('EDE7F6')));
        foreach ($filas as $fila) {
            $writer->addRow(Row::fromValues(array_map(fn ($v) => $v ?? '', $fila)));
        }
        $writer->close();

        return response()
            ->download($ruta, Str::slug($nombre).'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->deleteFileAfterSend();
    }

    /** @param array<string, mixed> $datos */
    public function pdf(string $vista, array $datos, string $nombre, string $orientacion = 'portrait'): Response
    {
        return Pdf::loadView($vista, $datos)
            ->setPaper('a4', $orientacion)
            ->download(Str::slug($nombre).'.pdf');
    }

    /** @param array<string, mixed> $datos */
    public function pdfEnLinea(string $vista, array $datos, string $nombre, string $orientacion = 'portrait'): Response
    {
        return Pdf::loadView($vista, $datos)
            ->setPaper('a4', $orientacion)
            ->stream(Str::slug($nombre).'.pdf');
    }
}
