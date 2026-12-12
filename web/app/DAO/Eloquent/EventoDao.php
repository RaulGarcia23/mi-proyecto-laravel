<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\EventoDaoInterface;
use App\Models\Evento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends EloquentDao<Evento>
 */
class EventoDao extends EloquentDao implements EventoDaoInterface
{
    protected function modelo(): string
    {
        return Evento::class;
    }

    public function entre(Carbon $desde, Carbon $hasta): Collection
    {
        return $this->consulta()
            ->where('inicio', '<=', $hasta)
            ->where(fn (Builder $q) => $q->where('inicio', '>=', $desde)->orWhere('fin', '>=', $desde))
            ->orderBy('inicio')
            ->get();
    }

    public function publicosDesde(Carbon $desde, int $limite): Collection
    {
        return $this->consulta()
            ->where('publico', true)
            ->where(fn (Builder $q) => $q->where('inicio', '>=', $desde)->orWhere('fin', '>=', $desde))
            ->orderBy('inicio')
            ->limit($limite)
            ->get();
    }
}
