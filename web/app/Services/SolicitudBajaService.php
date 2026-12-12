<?php

namespace App\Services;

use App\DAO\Contracts\SolicitudBajaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\Hermano;
use App\Models\SolicitudBaja;
use Illuminate\Database\Eloquent\Collection;

class SolicitudBajaService
{
    public function __construct(private readonly SolicitudBajaDaoInterface $bajas) {}

    public function solicitar(Hermano $hermano, ?string $motivo): SolicitudBaja
    {
        if ($hermano->baja) {
            throw new ReglaNegocioException('Ya figuras de baja en la hermandad.');
        }
        if ($this->bajas->pendienteDe($hermano->id) !== null) {
            throw new ReglaNegocioException('Ya has solicitado la baja. Secretaría la tramitará en breve.');
        }

        $solicitud = $this->bajas->crear(['hermano_id' => $hermano->id, 'motivo' => $motivo, 'estado' => 'pendiente']);
        activity('hermanos')->performedOn($hermano)->log('Solicita la baja desde la zona de hermanos');

        return $solicitud;
    }

    public function pendienteDe(Hermano $hermano): ?SolicitudBaja
    {
        return $this->bajas->pendienteDe($hermano->id);
    }

    public function anular(Hermano $hermano): void
    {
        $solicitud = $this->bajas->pendienteDe($hermano->id)
            ?? throw new ReglaNegocioException('No tienes ninguna solicitud de baja pendiente.');
        $this->bajas->eliminar($solicitud);
    }

    /** @return Collection<int, SolicitudBaja> */
    public function pendientes(): Collection
    {
        return $this->bajas->pendientes();
    }

    public function contarPendientes(): int
    {
        return $this->bajas->contarPendientes();
    }

    public function tramitarPendienteDe(Hermano $hermano): void
    {
        $solicitud = $this->bajas->pendienteDe($hermano->id);
        if ($solicitud !== null) {
            $this->bajas->actualizar($solicitud, ['estado' => 'tramitada']);
        }
    }

    public function cerrar(int $id, string $estado): SolicitudBaja
    {
        $solicitud = $this->bajas->obtenerPorId($id);
        if ($solicitud->estado !== 'pendiente') {
            throw new ReglaNegocioException('Esta solicitud de baja ya estaba cerrada.');
        }

        return $this->bajas->actualizar($solicitud, ['estado' => $estado]);
    }
}
