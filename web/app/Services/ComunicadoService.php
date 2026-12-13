<?php

namespace App\Services;

use App\DAO\Contracts\ComunicadoDaoInterface;
use App\Models\Comunicado;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ComunicadoService
{
    public function __construct(private readonly ComunicadoDaoInterface $comunicados) {}

    /** @return LengthAwarePaginator<int, Comunicado> */
    public function paginar(): LengthAwarePaginator
    {
        return $this->comunicados->paginar((int) config('resucitado.por_pagina', 25));
    }

    /** @return Collection<int, Comunicado> */
    public function vigentes(): Collection
    {
        return $this->comunicados->vigentes(Carbon::today());
    }

    public function obtener(int $id): Comunicado
    {
        return $this->comunicados->obtenerPorId($id);
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos, ?User $autor): Comunicado
    {
        return $this->comunicados->crear($this->preparar($datos) + ['user_id' => $autor?->id]);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Comunicado $comunicado, array $datos): Comunicado
    {
        return $this->comunicados->actualizar($comunicado, $this->preparar($datos));
    }

    public function eliminar(Comunicado $comunicado): void
    {
        $this->comunicados->eliminar($comunicado);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function preparar(array $datos): array
    {
        return [
            'titulo' => $datos['titulo'],
            'texto' => $datos['texto'],
            'importante' => (bool) ($datos['importante'] ?? false),
            'visible_desde' => $datos['visible_desde'] ?? Carbon::today()->toDateString(),
            'visible_hasta' => $datos['visible_hasta'] ?? null,
        ];
    }
}
