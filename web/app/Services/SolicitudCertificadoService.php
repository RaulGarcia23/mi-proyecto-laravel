<?php

namespace App\Services;

use App\DAO\Contracts\SolicitudCertificadoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\Hermano;
use App\Models\SolicitudCertificado;
use Illuminate\Database\Eloquent\Collection;

class SolicitudCertificadoService
{
    public function __construct(private readonly SolicitudCertificadoDaoInterface $solicitudes) {}

    public function solicitar(Hermano $hermano, ?string $motivo): SolicitudCertificado
    {
        if ($this->solicitudes->pendienteDe($hermano->id) !== null) {
            throw new ReglaNegocioException('Ya has pedido un certificado. Secretaría lo preparará en breve.');
        }

        $solicitud = $this->solicitudes->crear(['hermano_id' => $hermano->id, 'motivo' => $motivo, 'estado' => 'pendiente']);
        activity('hermanos')->performedOn($hermano)->log('Pide un certificado de hermano desde la zona de hermanos');

        return $solicitud;
    }

    /** @return Collection<int, SolicitudCertificado> */
    public function deHermano(Hermano $hermano): Collection
    {
        return $this->solicitudes->deHermano($hermano->id, 5);
    }

    /** @return Collection<int, SolicitudCertificado> */
    public function pendientes(): Collection
    {
        return $this->solicitudes->pendientes();
    }

    public function contarPendientes(): int
    {
        return $this->solicitudes->contarPendientes();
    }

    public function cerrar(int $id, string $estado): SolicitudCertificado
    {
        $solicitud = $this->solicitudes->obtenerPorId($id);
        if ($solicitud->estado !== 'pendiente') {
            throw new ReglaNegocioException('Esta solicitud de certificado ya estaba atendida.');
        }

        return $this->solicitudes->actualizar($solicitud, ['estado' => $estado, 'atendida_en' => now()])->load('hermano');
    }
}
