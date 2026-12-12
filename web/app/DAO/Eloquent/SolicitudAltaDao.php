<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\SolicitudAltaDaoInterface;
use App\Models\SolicitudAlta;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<SolicitudAlta>
 */
class SolicitudAltaDao extends EloquentDao implements SolicitudAltaDaoInterface
{
    protected function modelo(): string
    {
        return SolicitudAlta::class;
    }

    public function pendientes(): Collection
    {
        return $this->consulta()->where('estado', 'pendiente')->orderBy('created_at')->orderBy('id')->get();
    }

    public function tramitadasRecientes(int $limite): Collection
    {
        return $this->consulta()->with('hermano')->where('estado', '!=', 'pendiente')->orderByDesc('updated_at')->orderByDesc('id')->limit($limite)->get();
    }

    public function contarPendientes(): int
    {
        return $this->consulta()->where('estado', 'pendiente')->count();
    }
}
