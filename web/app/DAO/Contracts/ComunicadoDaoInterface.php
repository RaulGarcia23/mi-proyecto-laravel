<?php

namespace App\DAO\Contracts;

use App\Models\Comunicado;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends DaoInterface<Comunicado>
 */
interface ComunicadoDaoInterface extends DaoInterface
{
    /** @return LengthAwarePaginator<int, Comunicado> */
    public function paginar(int $porPagina): LengthAwarePaginator;

    /** @return Collection<int, Comunicado> */
    public function vigentes(Carbon $hoy): Collection;
}
