<?php

namespace App\Console\Commands;

use App\Services\CopiaSeguridadService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('resucitado:copia')]
#[Description('Crea una copia de seguridad completa en storage/app/private/copias y borra las más antiguas')]
class CopiaSeguridadCommand extends Command
{
    public function handle(CopiaSeguridadService $copias): int
    {
        $nombre = $copias->crearAutomatica();
        $this->info("Copia creada: {$nombre}");

        return self::SUCCESS;
    }
}
