<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\SolicitudCertificadoDaoInterface;
use App\Models\SolicitudCertificado;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<SolicitudCertificado>
 */
class SolicitudCertificadoDao extends EloquentDao implements SolicitudCertificadoDaoInterface
{
    protected function modelo(): string
    {
        return SolicitudCertificado::class;
    }

    public function pendientes(): Collection
    {
        return $this->consulta()->with('hermano')->where('estado', 'pendiente')->orderBy('created_at')->orderBy('id')->get();
    }

    public function deHermano(int $hermanoId, int $limite): Collection
    {
        return $this->consulta()->where('hermano_id', $hermanoId)->latest('id')->limit($limite)->get();
    }

    public function pendienteDe(int $hermanoId): ?SolicitudCertificado
    {
        return $this->consulta()->where('hermano_id', $hermanoId)->where('estado', 'pendiente')->latest('id')->first();
    }

    public function contarPendientes(): int
    {
        return $this->consulta()->where('estado', 'pendiente')->count();
    }
}
