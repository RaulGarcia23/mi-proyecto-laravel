<?php

namespace App\DAO\Contracts;

use App\Models\SolicitudTunica;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<SolicitudTunica>
 */
interface SolicitudTunicaDaoInterface extends DaoInterface
{
    /** @return Collection<int, SolicitudTunica> */
    public function pendientes(): Collection;

    public function ultimaDe(int $hermanoId, int $anioCofradeId): ?SolicitudTunica;

    public function contarPendientes(): int;
}
