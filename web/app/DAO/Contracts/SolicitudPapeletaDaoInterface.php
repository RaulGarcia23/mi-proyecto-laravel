<?php

namespace App\DAO\Contracts;

use App\Models\Estacion;
use App\Models\SolicitudPapeleta;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<SolicitudPapeleta>
 */
interface SolicitudPapeletaDaoInterface extends DaoInterface
{
    public function deHermano(Estacion $estacion, int $hermanoId): ?SolicitudPapeleta;

    /** @return Collection<int, SolicitudPapeleta> */
    public function pendientes(Estacion $estacion): Collection;

    /** @return Collection<int, SolicitudPapeleta> */
    public function rechazadas(Estacion $estacion): Collection;

    public function obtenerConDetalle(int $id): SolicitudPapeleta;
}
