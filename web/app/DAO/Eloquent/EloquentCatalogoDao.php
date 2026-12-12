<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\CatalogoDaoInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @template TModel of Model
 *
 * @extends EloquentDao<TModel>
 *
 * @implements CatalogoDaoInterface<TModel>
 */
abstract class EloquentCatalogoDao extends EloquentDao implements CatalogoDaoInterface
{
    /** @return list<string> */
    abstract protected function relacionesDeUso(): array;

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy('nombre');
    }

    public function buscarPorNombre(string $nombre): ?Model
    {
        return $this->consulta()->where('nombre', trim($nombre))->first();
    }

    public function estaEnUso(Model $modelo): bool
    {
        foreach ($this->relacionesDeUso() as $relacion) {
            if ($modelo->{$relacion}()->exists()) {
                return true;
            }
        }

        return false;
    }
}
