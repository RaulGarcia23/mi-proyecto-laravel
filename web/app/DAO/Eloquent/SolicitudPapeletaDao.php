<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\SolicitudPapeletaDaoInterface;
use App\Models\Estacion;
use App\Models\SolicitudPapeleta;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<SolicitudPapeleta>
 */
class SolicitudPapeletaDao extends EloquentDao implements SolicitudPapeletaDaoInterface
{
    protected function modelo(): string
    {
        return SolicitudPapeleta::class;
    }

    public function deHermano(Estacion $estacion, int $hermanoId): ?SolicitudPapeleta
    {
        return $this->consulta()
            ->with(['sitio', 'trono', 'papeleta'])
            ->where('estacion_id', $estacion->id)
            ->where('hermano_id', $hermanoId)
            ->first();
    }

    public function pendientes(Estacion $estacion): Collection
    {
        return $this->consulta()
            ->with(['hermano', 'sitio', 'trono'])
            ->where('estacion_id', $estacion->id)
            ->where('estado', 'pendiente')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function rechazadas(Estacion $estacion): Collection
    {
        return $this->consulta()
            ->with(['hermano', 'sitio', 'trono'])
            ->where('estacion_id', $estacion->id)
            ->where('estado', 'rechazada')
            ->orderByDesc('updated_at')
            ->get();
    }

    public function obtenerConDetalle(int $id): SolicitudPapeleta
    {
        return $this->consulta()->with(['hermano', 'sitio', 'trono', 'estacion.anioCofrade'])->findOrFail($id);
    }
}
