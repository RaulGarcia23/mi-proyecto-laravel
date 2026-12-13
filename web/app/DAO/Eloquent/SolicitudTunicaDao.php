<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\SolicitudTunicaDaoInterface;
use App\Models\SolicitudTunica;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<SolicitudTunica>
 */
class SolicitudTunicaDao extends EloquentDao implements SolicitudTunicaDaoInterface
{
    protected function modelo(): string
    {
        return SolicitudTunica::class;
    }

    public function pendientes(): Collection
    {
        return $this->consulta()->with('hermano')->where('estado', 'pendiente')->orderBy('created_at')->orderBy('id')->get();
    }

    public function ultimaDe(int $hermanoId, int $anioCofradeId): ?SolicitudTunica
    {
        return $this->consulta()->where('hermano_id', $hermanoId)->where('anio_cofrade_id', $anioCofradeId)->latest('id')->first();
    }

    public function contarPendientes(): int
    {
        return $this->consulta()->where('estado', 'pendiente')->count();
    }
}
