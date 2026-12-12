<?php

namespace App\DAO\Contracts;

use App\Models\AnioCofrade;
use App\Models\MiembroJunta;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<MiembroJunta>
 */
interface MiembroJuntaDaoInterface extends DaoInterface
{
    /** @return Collection<int, MiembroJunta> */
    public function deAnio(AnioCofrade $anio): Collection;
}
