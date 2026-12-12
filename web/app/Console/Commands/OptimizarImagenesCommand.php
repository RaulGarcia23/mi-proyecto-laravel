<?php

namespace App\Console\Commands;

use App\Services\AlmacenamientoService;
use App\Support\TipoImagen;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

#[Signature('resucitado:optimizar-imagenes')]
#[Description('Reduce y pasa a WebP las fotos ya subidas que sean demasiado grandes')]
class OptimizarImagenesCommand extends Command
{
    private const IMAGENES = [
        ['noticias', 'imagen', TipoImagen::Foto],
        ['noticia_imagenes', 'ruta', TipoImagen::Foto],
        ['titulares', 'imagen', TipoImagen::Foto],
        ['enseres', 'foto', TipoImagen::Foto],
        ['junta_directiva', 'foto', TipoImagen::Retrato],
    ];

    public function handle(AlmacenamientoService $almacenamiento): int
    {
        if (! extension_loaded('gd')) {
            $this->error('Este PHP no tiene la extensión GD activada: actívala en php.ini (extension=gd) y vuelve a intentarlo.');

            return self::FAILURE;
        }

        $optimizadas = 0;
        $ahorro = 0;

        foreach (self::IMAGENES as [$tabla, $columna, $tipo]) {
            DB::table($tabla)->whereNotNull($columna)->select(['id', $columna])->chunkById(100, function ($filas) use ($almacenamiento, $tabla, $columna, $tipo, &$optimizadas, &$ahorro) {
                foreach ($filas as $fila) {
                    $ruta = (string) $fila->{$columna};

                    try {
                        $antes = $almacenamiento->existe($ruta) ? $almacenamiento->disco()->size($ruta) : 0;
                        $nueva = $almacenamiento->optimizar($ruta, $tipo);
                    } catch (Throwable $e) {
                        $this->warn("No se ha podido optimizar {$ruta}: {$e->getMessage()}");

                        continue;
                    }

                    if ($nueva === null) {
                        continue;
                    }

                    DB::table($tabla)->where($columna, $ruta)->update([$columna => $nueva]);
                    $ahorro += $antes - $almacenamiento->disco()->size($nueva);
                    $optimizadas++;
                    $this->line("  {$ruta} → {$nueva}");
                }
            });
        }

        $this->info($optimizadas === 0
            ? 'No había ninguna imagen que optimizar.'
            : "Optimizadas {$optimizadas} imágenes. Espacio ahorrado: ".number_format($ahorro / 1_048_576, 1, ',', '.').' MB.');

        return self::SUCCESS;
    }
}
