<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\ArqueoDaoInterface;
use App\Models\Arqueo;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<Arqueo>
 */
class ArqueoDao extends EloquentDao implements ArqueoDaoInterface
{
    protected function modelo(): string
    {
        return Arqueo::class;
    }

    public function recientes(int $limite): Collection
    {
        return $this->consulta()->with(['cuenta', 'autor'])->orderByDesc('fecha')->orderByDesc('id')->limit($limite)->get();
    }
}
