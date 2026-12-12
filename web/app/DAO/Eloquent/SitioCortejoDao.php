<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\SitioCortejoDaoInterface;
use App\Models\SitioCortejo;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends EloquentCatalogoDao<SitioCortejo>
 */
class SitioCortejoDao extends EloquentCatalogoDao implements SitioCortejoDaoInterface
{
    protected function modelo(): string
    {
        return SitioCortejo::class;
    }

    protected function relacionesDeUso(): array
    {
        return ['papeletas', 'solicitudes'];
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy('orden')->orderBy('nombre');
    }
}
