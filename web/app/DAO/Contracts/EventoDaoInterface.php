<?php

namespace App\DAO\Contracts;

use App\Models\Evento;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends DaoInterface<Evento>
 */
interface EventoDaoInterface extends DaoInterface
{
    /** @return Collection<int, Evento> */
    public function entre(Carbon $desde, Carbon $hasta): Collection;

    /** @return Collection<int, Evento> */
    public function publicosDesde(Carbon $desde, int $limite): Collection;
}
