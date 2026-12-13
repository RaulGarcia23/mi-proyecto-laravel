<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\ComunicadoDaoInterface;
use App\Models\Comunicado;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends EloquentDao<Comunicado>
 */
class ComunicadoDao extends EloquentDao implements ComunicadoDaoInterface
{
    protected function modelo(): string
    {
        return Comunicado::class;
    }

    public function paginar(int $porPagina): LengthAwarePaginator
    {
        return $this->consulta()->orderByDesc('visible_desde')->orderByDesc('id')->paginate($porPagina);
    }

    public function vigentes(Carbon $hoy): Collection
    {
        return $this->consulta()
            ->whereDate('visible_desde', '<=', $hoy->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('visible_hasta')->orWhereDate('visible_hasta', '>=', $hoy->toDateString()))
            ->orderByDesc('importante')
            ->orderByDesc('visible_desde')
            ->orderByDesc('id')
            ->get();
    }
}
