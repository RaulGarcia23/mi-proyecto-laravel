<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\Models\CategoriaMovimiento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentCatalogoDao<CategoriaMovimiento>
 */
class CategoriaMovimientoDao extends EloquentCatalogoDao implements CategoriaMovimientoDaoInterface
{
    protected function modelo(): string
    {
        return CategoriaMovimiento::class;
    }

    protected function relacionesDeUso(): array
    {
        return ['movimientos'];
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy('tipo')->orderBy('nombre');
    }

    public function deTipo(string $tipo): Collection
    {
        return $this->consulta()->where('tipo', $tipo)->orderBy('nombre')->get();
    }
}
