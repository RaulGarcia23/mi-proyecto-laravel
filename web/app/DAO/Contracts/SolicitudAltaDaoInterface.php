<?php

namespace App\DAO\Contracts;

use App\Models\SolicitudAlta;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<SolicitudAlta>
 */
interface SolicitudAltaDaoInterface extends DaoInterface
{
    /** @return Collection<int, SolicitudAlta> */
    public function pendientes(): Collection;

    /** @return Collection<int, SolicitudAlta> */
    public function tramitadasRecientes(int $limite): Collection;

    public function contarPendientes(): int;
}
