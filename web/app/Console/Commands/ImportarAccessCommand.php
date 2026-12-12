<?php

namespace App\Console\Commands;

use App\Exceptions\ReglaNegocioException;
use App\Services\Importacion\ImportadorAccess;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('resucitado:importar {directorio? : Carpeta con los JSON exportados de Access}')]
#[Description('Importa los datos exportados de la base de datos Access (Resucitado.accdb)')]
class ImportarAccessCommand extends Command
{
    public function handle(ImportadorAccess $importador): int
    {
        $directorio = $this->argument('directorio') ?: base_path('../migracion/datos');

        try {
            $resultado = $importador->importar($directorio);
        } catch (ReglaNegocioException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Importación completada.');
        $this->table(['Tabla', 'Registros'], collect($resultado->totales)->map(fn ($n, $t) => [$t, $n])->values()->all());

        if ($resultado->avisos !== []) {
            $this->warn('Avisos ('.count($resultado->avisos).'):');
            foreach ($resultado->avisos as $aviso) {
                $this->line(" - {$aviso}");
            }
        }

        return self::SUCCESS;
    }
}
