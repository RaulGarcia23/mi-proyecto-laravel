<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\DaoInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @template TModel of Model
 *
 * @implements DaoInterface<TModel>
 */
abstract class EloquentDao implements DaoInterface
{
    /** @return class-string<TModel> */
    abstract protected function modelo(): string;

    /** @return Builder<TModel> */
    protected function consulta(): Builder
    {
        return ($this->modelo())::query();
    }

    /** @param Builder<TModel> $consulta */
    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy((new ($this->modelo()))->getKeyName());
    }

    public function buscarPorId(int $id): ?Model
    {
        return $this->consulta()->find($id);
    }

    public function obtenerPorId(int $id): Model
    {
        return $this->consulta()->findOrFail($id);
    }

    public function todos(): Collection
    {
        $consulta = $this->consulta();
        $this->ordenPorDefecto($consulta);

        return $consulta->get();
    }

    public function crear(array $datos): Model
    {
        return $this->consulta()->create($datos);
    }

    public function actualizar(Model $modelo, array $datos): Model
    {
        $modelo->update($datos);

        return $modelo;
    }

    public function eliminar(Model $modelo): void
    {
        $modelo->delete();
    }
}
