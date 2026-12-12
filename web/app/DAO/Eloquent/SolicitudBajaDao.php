<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\SolicitudBajaDaoInterface;
use App\Models\SolicitudBaja;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<SolicitudBaja>
 */
class SolicitudBajaDao extends EloquentDao implements SolicitudBajaDaoInterface
{
    protected function modelo(): string
    {
        return SolicitudBaja::class;
    }

    public function pendientes(): Collection
    {
        return $this->consulta()->with('hermano')->where('estado', 'pendiente')->orderBy('created_at')->orderBy('id')->get();
    }

    public function pendienteDe(int $hermanoId): ?SolicitudBaja
    {
        return $this->consulta()->where('hermano_id', $hermanoId)->where('estado', 'pendiente')->latest('id')->first();
    }

    public function contarPendientes(): int
    {
        return $this->consulta()->where('estado', 'pendiente')->count();
    }
}
