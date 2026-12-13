<?php

namespace App\Services;

use App\DAO\Contracts\SolicitudTunicaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\Hermano;
use App\Models\SolicitudTunica;
use Illuminate\Database\Eloquent\Collection;

class SolicitudTunicaService
{
    public function __construct(
        private readonly SolicitudTunicaDaoInterface $solicitudes,
        private readonly AnioCofradeService $anios,
    ) {}

    /** @param array{talla?: ?string, altura_cm?: int|string|null, observaciones?: ?string} $datos */
    public function solicitar(Hermano $hermano, array $datos): SolicitudTunica
    {
        $anio = $this->anios->actual();
        if ($this->solicitudes->ultimaDe($hermano->id, $anio->id)?->estado === 'pendiente') {
            throw new ReglaNegocioException('Ya has pedido la túnica este año. Te la prepararán en breve.');
        }

        $solicitud = $this->solicitudes->crear([
            'hermano_id' => $hermano->id,
            'anio_cofrade_id' => $anio->id,
            'talla' => $datos['talla'] ?? null,
            'altura_cm' => empty($datos['altura_cm']) ? null : (int) $datos['altura_cm'],
            'observaciones' => $datos['observaciones'] ?? null,
            'estado' => 'pendiente',
        ]);
        activity('tunicas')->performedOn($hermano)->log('Pide túnica desde la zona de hermanos');

        return $solicitud;
    }

    public function deEsteAnio(Hermano $hermano): ?SolicitudTunica
    {
        return $this->solicitudes->ultimaDe($hermano->id, $this->anios->actual()->id);
    }

    /** @return Collection<int, SolicitudTunica> */
    public function pendientes(): Collection
    {
        return $this->solicitudes->pendientes();
    }

    public function contarPendientes(): int
    {
        return $this->solicitudes->contarPendientes();
    }

    public function cerrar(int $id, string $estado): SolicitudTunica
    {
        $solicitud = $this->solicitudes->obtenerPorId($id);
        if ($solicitud->estado !== 'pendiente') {
            throw new ReglaNegocioException('Esta petición de túnica ya estaba atendida.');
        }

        return $this->solicitudes->actualizar($solicitud, ['estado' => $estado])->load('hermano');
    }
}
