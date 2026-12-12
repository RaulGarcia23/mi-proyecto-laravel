<?php

namespace App\DAO\Contracts;

use App\Models\EntidadPago;

/**
 * @extends CatalogoDaoInterface<EntidadPago>
 */
interface EntidadPagoDaoInterface extends CatalogoDaoInterface
{
    public function buscarCoincidente(string $nombre, ?string $entidad, ?string $sucursal): ?EntidadPago;
}
