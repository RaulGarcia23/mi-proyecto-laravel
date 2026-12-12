<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\TitularDaoInterface;
use App\Models\Titular;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends EloquentDao<Titular>
 */
class TitularDao extends EloquentDao implements TitularDaoInterface
{
    protected function modelo(): string
    {
        return Titular::class;
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy('orden')->orderBy('id');
    }
}
