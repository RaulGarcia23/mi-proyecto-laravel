<?php

namespace App\DAO\Contracts;

use App\Models\CategoriaMovimiento;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends CatalogoDaoInterface<CategoriaMovimiento>
 */
interface CategoriaMovimientoDaoInterface extends CatalogoDaoInterface
{
    /** @return Collection<int, CategoriaMovimiento> */
    public function deTipo(string $tipo): Collection;
}
