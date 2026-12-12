<?php

namespace App\DAO\Contracts;

use App\Models\SolicitudBaja;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<SolicitudBaja>
 */
interface SolicitudBajaDaoInterface extends DaoInterface
{
    /** @return Collection<int, SolicitudBaja> */
    public function pendientes(): Collection;

    public function pendienteDe(int $hermanoId): ?SolicitudBaja;

    public function contarPendientes(): int;
}
