<?php

namespace App\DAO\Contracts;

use App\Models\AnioCofrade;
use App\Models\Remesa;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<Remesa>
 */
interface RemesaDaoInterface extends DaoInterface
{
    /** @return Collection<int, Remesa> */
    public function listar(?int $anioCofradeId): Collection;

    public function siguienteReferencia(AnioCofrade $anio): string;

    public function obtenerConDetalle(int $id): Remesa;
}
