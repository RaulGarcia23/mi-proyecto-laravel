<?php

namespace App\Support;

use App\Exceptions\ReglaNegocioException;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

final class CeldaExcel
{
    /** @return list<array<int, mixed>> */
    public static function leer(string $ruta, int $maxFilas): array
    {
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        $filas = [];
        try {
            $reader->open($ruta);
            foreach ($reader->getSheetIterator() as $hoja) {
                foreach ($hoja->getRowIterator() as $row) {
                    $filas[] = $row->toArray();
                    if (count($filas) > $maxFilas) {
                        throw new ReglaNegocioException("El fichero tiene demasiadas filas (máximo {$maxFilas}).");
                    }
                }
                break;
            }
        } catch (ReglaNegocioException $e) {
            throw $e;
        } catch (Throwable) {
            throw new ReglaNegocioException('No se ha podido leer el fichero. Debe ser un Excel (.xlsx).');
        } finally {
            $reader->close();
        }

        if ($filas === []) {
            throw new ReglaNegocioException('El fichero está vacío.');
        }

        return $filas;
    }

    public static function texto(mixed $celda): string
    {
        return match (true) {
            $celda instanceof DateTimeInterface => Carbon::instance($celda)->format('d/m/Y'),
            is_float($celda) && floor($celda) === $celda && abs($celda) < 1e15 => (string) (int) $celda,
            is_scalar($celda) => trim((string) $celda),
            default => '',
        };
    }

    public static function vacia(mixed $celda): bool
    {
        return self::texto($celda) === '';
    }

    public static function clave(string $texto): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^a-z0-9 ]+/', '', Str::lower(Str::ascii(str_replace('º', '', $texto))))));
    }

    public static function fecha(mixed $celda): string
    {
        if ($celda instanceof DateTimeInterface) {
            return Carbon::instance($celda)->toDateString();
        }

        $texto = self::texto($celda);
        if (is_int($celda) || is_float($celda)) {
            if ($celda < 1 || $celda > 2958465) {
                throw new ReglaNegocioException("«{$texto}» no es una fecha válida.");
            }

            return Carbon::create(1899, 12, 30)?->addDays((int) $celda)->toDateString() ?? '';
        }

        if (preg_match('/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4}|\d{2})$/', $texto, $p) === 1) {
            [$dia, $mes, $anio] = [(int) $p[1], (int) $p[2], (int) $p[3]];
            if ($anio < 100) {
                $anio += $anio <= (int) now()->format('y') ? 2000 : 1900;
            }
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $texto, $p) === 1) {
            [$anio, $mes, $dia] = [(int) $p[1], (int) $p[2], (int) $p[3]];
        } else {
            throw new ReglaNegocioException("«{$texto}» no es una fecha válida (usa dd/mm/aaaa).");
        }

        if (! checkdate($mes, $dia, $anio)) {
            throw new ReglaNegocioException("«{$texto}» no es una fecha válida.");
        }

        return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
    }

    public static function importe(mixed $celda): float
    {
        if (is_int($celda) || is_float($celda)) {
            return round((float) $celda, 2);
        }

        $texto = self::texto($celda);
        $limpio = (string) preg_replace('/[^0-9,.\-]/', '', $texto);
        if (str_contains($limpio, ',')) {
            $limpio = str_replace(['.', ','], ['', '.'], $limpio);
        } elseif (substr_count($limpio, '.') > 1) {
            $limpio = str_replace('.', '', $limpio);
        }

        if ($limpio === '' || ! is_numeric($limpio)) {
            throw new ReglaNegocioException("«{$texto}» no es un importe válido.");
        }

        return round((float) $limpio, 2);
    }
}
