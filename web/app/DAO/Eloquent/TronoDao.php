<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\TronoDaoInterface;
use App\Models\Trono;

/**
 * @extends EloquentCatalogoDao<Trono>
 */
class TronoDao extends EloquentCatalogoDao implements TronoDaoInterface
{
    protected function modelo(): string
    {
        return Trono::class;
    }

    protected function relacionesDeUso(): array
    {
        return ['hermanos'];
    }
}
