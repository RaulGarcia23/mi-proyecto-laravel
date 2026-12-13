<?php

namespace App\DAO\Contracts;

use App\Models\Arqueo;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<Arqueo>
 */
interface ArqueoDaoInterface extends DaoInterface
{
    /** @return Collection<int, Arqueo> */
    public function recientes(int $limite): Collection;
}
