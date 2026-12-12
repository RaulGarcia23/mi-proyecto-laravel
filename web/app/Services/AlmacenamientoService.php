<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Support\TipoImagen;
use finfo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AlmacenamientoService
{
    public function __construct(private readonly CompresorFicherosService $compresor) {}

    public function nombreDisco(): string
    {
        return (string) config('resucitado.ficheros.disco', 'local');
    }

    public function disco(): FilesystemAdapter
    {
        $disco = Storage::disk($this->nombreDisco());

        return $disco instanceof FilesystemAdapter ? $disco : throw new LogicException("El disco {$this->nombreDisco()} no es compatible.");
    }

    public function esLocal(): bool
    {
        return config('filesystems.disks.'.$this->nombreDisco().'.driver') === 'local';
    }

    public function guardar(UploadedFile $fichero, string $carpeta, TipoImagen $tipo): string
    {
        $comprimido = $this->compresor->comprimir($fichero, $tipo);

        try {
            $origen = $comprimido ?? $fichero;
            $this->comprobarEspacio((int) $origen->getSize());

            return $this->disco()->putFile($carpeta, $origen)
                ?: throw new ReglaNegocioException('No se ha podido guardar el fichero. Inténtalo de nuevo.');
        } finally {
            if ($comprimido !== null) {
                @unlink($comprimido->getPathname());
            }
        }
    }

    public function copiar(string $origen, string $destino): bool
    {
        $this->comprobarEspacio($this->disco()->size($origen));

        return $this->disco()->copy($origen, $destino);
    }

    public function optimizar(string $ruta, TipoImagen $tipo): ?string
    {
        if (! $this->existe($ruta)) {
            return null;
        }

        $temporal = (string) tempnam(sys_get_temp_dir(), 'opt');
        $comprimido = null;

        try {
            file_put_contents($temporal, (string) $this->disco()->get($ruta));
            $info = @getimagesize($temporal);
            $formatoFinal = $tipo->admiteWebp() && function_exists('imagewebp') && (imagetypes() & IMG_WEBP) !== 0 ? IMAGETYPE_WEBP : IMAGETYPE_JPEG;
            if ($info === false || ($info[2] === $formatoFinal && max($info[0], $info[1]) <= $tipo->ladoMaximo())) {
                return null;
            }

            $comprimido = $this->compresor->comprimir(new UploadedFile($temporal, basename($ruta), null, null, true), $tipo);
            if ($comprimido === null || (int) $comprimido->getSize() >= (int) filesize($temporal)) {
                return null;
            }

            $nueva = $this->disco()->putFile(dirname($ruta), $comprimido) ?: null;
            if ($nueva !== null) {
                $this->borrar($ruta);
            }

            return $nueva;
        } finally {
            @unlink($temporal);
            if ($comprimido !== null) {
                @unlink($comprimido->getPathname());
            }
        }
    }

    public function existe(?string $ruta): bool
    {
        return $ruta !== null && $this->disco()->exists($ruta);
    }

    public function borrar(?string $ruta): void
    {
        if ($ruta !== null) {
            $this->disco()->delete($ruta);
        }
    }

    public function respuesta(string $ruta, string $cacheControl, ?string $nombre = null): StreamedResponse
    {
        return $this->disco()->response($ruta, $nombre, ['Cache-Control' => $cacheControl]);
    }

    public function enLinea(?string $ruta): ?string
    {
        $contenido = $ruta === null ? null : $this->disco()->get($ruta);
        if ($contenido === null) {
            return null;
        }

        return 'data:'.(new finfo(FILEINFO_MIME_TYPE))->buffer($contenido).';base64,'.base64_encode($contenido);
    }

    public function usado(): int
    {
        $total = 0;
        foreach ($this->disco()->getDriver()->listContents('', true) as $elemento) {
            if ($elemento instanceof FileAttributes) {
                $total += (int) $elemento->fileSize();
            }
        }

        return $total;
    }

    public function limite(): int
    {
        return (int) round((float) config('resucitado.ficheros.limite_gb', 10) * 1_000_000_000);
    }

    public function comprobarEspacio(int $bytes): void
    {
        if ($this->esLocal()) {
            return;
        }

        if ($this->usado() + $bytes > $this->limite()) {
            $gb = (float) config('resucitado.ficheros.limite_gb', 10);

            throw new ReglaNegocioException("Se ha superado el límite gratuito de almacenamiento ({$gb} GB). Contacte con el administrador.");
        }
    }
}
