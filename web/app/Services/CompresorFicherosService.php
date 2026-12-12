<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Support\TipoImagen;
use GdImage;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Throwable;

class CompresorFicherosService
{
    private const MEGAPIXELES_MAXIMOS = 50;

    private const MEMORIA_IMAGENES = 512 * 1024 * 1024;

    public function comprimir(UploadedFile $fichero, TipoImagen $tipo): ?File
    {
        $ruta = (string) $fichero->getRealPath();
        $mime = (string) $fichero->getMimeType();

        return match (true) {
            in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) => $this->imagen($ruta, $tipo),
            $mime === 'application/pdf' => $this->pdf($ruta),
            default => null,
        };
    }

    private function imagen(string $ruta, TipoImagen $tipo): ?File
    {
        $info = @getimagesize($ruta);
        if ($info === false || ! extension_loaded('gd')) {
            return null;
        }

        $megapixeles = $info[0] * $info[1] / 1_000_000;
        if ($megapixeles > self::MEGAPIXELES_MAXIMOS) {
            throw new ReglaNegocioException('La imagen tiene demasiada resolución (máximo '.self::MEGAPIXELES_MAXIMOS.' megapíxeles). Redúcela antes de subirla.');
        }

        $this->ampliarMemoria();
        $imagen = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($ruta),
            IMAGETYPE_PNG => @imagecreatefrompng($ruta),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($ruta) : false,
            default => false,
        };
        if ($imagen === false) {
            return null;
        }

        $imagen = $this->redimensionar($imagen, $tipo->ladoMaximo());
        if ($info[2] === IMAGETYPE_JPEG) {
            $imagen = $this->orientar($imagen, $ruta);
        }

        $destino = (string) tempnam(sys_get_temp_dir(), 'img');
        $guardada = $tipo->admiteWebp() && function_exists('imagewebp') && (imagetypes() & IMG_WEBP) !== 0
            ? imagewebp($imagen, $destino, $tipo->calidad())
            : imagejpeg($this->sobreBlanco($imagen), $destino, $tipo->calidad());

        clearstatcache(true, $destino);
        if (! $guardada || (int) filesize($destino) === 0) {
            @unlink($destino);

            return null;
        }

        return new File($destino);
    }

    private function redimensionar(GdImage $imagen, int $ladoMaximo): GdImage
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $escala = $ladoMaximo / max($ancho, $alto);

        if ($escala >= 1) {
            imagepalettetotruecolor($imagen);
            imagesavealpha($imagen, true);

            return $imagen;
        }

        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));
        $nueva = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        if ($nueva === false) {
            return $imagen;
        }

        imagealphablending($nueva, false);
        imagesavealpha($nueva, true);
        imagecopyresampled($nueva, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        return $nueva;
    }

    private function orientar(GdImage $imagen, string $ruta): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($ruta) : false;
        $orientacion = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $imagen = match ($orientacion) {
            3 => imagerotate($imagen, 180, 0),
            5, 6 => imagerotate($imagen, -90, 0),
            7, 8 => imagerotate($imagen, 90, 0),
            default => $imagen,
        } ?: $imagen;

        if (in_array($orientacion, [2, 5, 7], true)) {
            imageflip($imagen, IMG_FLIP_HORIZONTAL);
        } elseif ($orientacion === 4) {
            imageflip($imagen, IMG_FLIP_VERTICAL);
        }

        return $imagen;
    }

    private function sobreBlanco(GdImage $imagen): GdImage
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $fondo = imagecreatetruecolor($ancho, $alto);
        if ($fondo === false) {
            return $imagen;
        }

        imagefill($fondo, 0, 0, (int) imagecolorallocate($fondo, 255, 255, 255));
        imagealphablending($fondo, true);
        imagecopy($fondo, $imagen, 0, 0, 0, 0, $ancho, $alto);

        return $fondo;
    }

    private function ampliarMemoria(): void
    {
        $limite = (string) ini_get('memory_limit');
        $bytes = (int) $limite * match (strtoupper(substr($limite, -1))) {
            'G' => 1024 ** 3,
            'M' => 1024 ** 2,
            'K' => 1024,
            default => 1,
        };

        if ($limite !== '-1' && $bytes < self::MEMORIA_IMAGENES) {
            ini_set('memory_limit', (string) self::MEMORIA_IMAGENES);
        }
    }

    private function pdf(string $ruta): ?File
    {
        $ghostscript = config('resucitado.ficheros.ghostscript');
        if (! is_string($ghostscript) || $ghostscript === '') {
            return null;
        }

        $destino = (string) tempnam(sys_get_temp_dir(), 'pdf');

        try {
            $proceso = Process::timeout(60)->run([
                $ghostscript, '-sDEVICE=pdfwrite', '-dCompatibilityLevel=1.5', '-dPDFSETTINGS=/ebook',
                '-dSAFER', '-dNOPAUSE', '-dBATCH', '-dQUIET', '-sOutputFile='.$destino, $ruta,
            ]);
            clearstatcache(true, $destino);
            $reducido = $proceso->successful() && filesize($destino) > 0 && filesize($destino) < filesize($ruta);
        } catch (Throwable) {
            $reducido = false;
        }

        if ($reducido) {
            return new File($destino);
        }

        @unlink($destino);

        return null;
    }
}
