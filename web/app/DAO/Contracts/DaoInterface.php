<?php

namespace App\DAO\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @template TModel of Model
 */
interface DaoInterface
{
    /** @return TModel|null */
    public function buscarPorId(int $id): ?Model;

    /** @return TModel */
    public function obtenerPorId(int $id): Model;

    /** @return Collection<int, TModel> */
    public function todos(): Collection;

    /**
     * @param  array<string, mixed>  $datos
     * @return TModel
     */
    public function crear(array $datos): Model;

    /**
     * @param  TModel  $modelo
     * @param  array<string, mixed>  $datos
     * @return TModel
     */
    public function actualizar(Model $modelo, array $datos): Model;

    /** @param TModel $modelo */
    public function eliminar(Model $modelo): void;
}
