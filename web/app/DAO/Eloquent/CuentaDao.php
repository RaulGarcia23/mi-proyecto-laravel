<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\CuentaDaoInterface;
use App\Models\Cuenta;

/**
 * @extends EloquentCatalogoDao<Cuenta>
 */
class CuentaDao extends EloquentCatalogoDao implements CuentaDaoInterface
{
    protected function modelo(): string
    {
        return Cuenta::class;
    }

    protected function relacionesDeUso(): array
    {
        return ['movimientos'];
    }
}
