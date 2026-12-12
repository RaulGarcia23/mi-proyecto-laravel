<?php

namespace App\DAO\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * @template TModel of Model
 *
 * @extends DaoInterface<TModel>
 */
interface CatalogoDaoInterface extends DaoInterface
{
    /** @return TModel|null */
    public function buscarPorNombre(string $nombre): ?Model;

    /** @param TModel $modelo */
    public function estaEnUso(Model $modelo): bool;
}
