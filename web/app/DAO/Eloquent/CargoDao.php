<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\CargoDaoInterface;
use App\Models\Cargo;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends EloquentCatalogoDao<Cargo>
 */
class CargoDao extends EloquentCatalogoDao implements CargoDaoInterface
{
    protected function modelo(): string
    {
        return Cargo::class;
    }

    protected function relacionesDeUso(): array
    {
        return ['miembros'];
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy('orden')->orderBy('nombre');
    }
}
