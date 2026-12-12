<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\PresupuestoDaoInterface;
use App\Models\PartidaPresupuesto;

class PresupuestoDao implements PresupuestoDaoInterface
{
    public function deAnio(int $anioId): array
    {
        return PartidaPresupuesto::query()
            ->where('anio_cofrade_id', $anioId)
            ->pluck('importe', 'categoria_id')
            ->map(fn ($importe) => round((float) $importe, 2))
            ->all();
    }

    public function guardar(int $anioId, array $importes): void
    {
        foreach ($importes as $categoriaId => $importe) {
            if ($importe > 0) {
                PartidaPresupuesto::query()->updateOrCreate(
                    ['anio_cofrade_id' => $anioId, 'categoria_id' => $categoriaId],
                    ['importe' => round($importe, 2)],
                );
            } else {
                PartidaPresupuesto::query()->where('anio_cofrade_id', $anioId)->where('categoria_id', $categoriaId)->delete();
            }
        }
    }
}
