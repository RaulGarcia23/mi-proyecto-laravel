<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\ProveedorDaoInterface;
use App\Models\Proveedor;

/**
 * @extends EloquentCatalogoDao<Proveedor>
 */
class ProveedorDao extends EloquentCatalogoDao implements ProveedorDaoInterface
{
    protected function modelo(): string
    {
        return Proveedor::class;
    }

    protected function relacionesDeUso(): array
    {
        return ['movimientos'];
    }
}
