<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\CausaBajaDaoInterface;
use App\Models\CausaBaja;

/**
 * @extends EloquentCatalogoDao<CausaBaja>
 */
class CausaBajaDao extends EloquentCatalogoDao implements CausaBajaDaoInterface
{
    protected function modelo(): string
    {
        return CausaBaja::class;
    }

    protected function relacionesDeUso(): array
    {
        return ['hermanos'];
    }
}
