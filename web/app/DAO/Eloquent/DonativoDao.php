<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\DonativoDaoInterface;
use App\Models\Donativo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<Donativo>
 */
class DonativoDao extends EloquentDao implements DonativoDaoInterface
{
    protected function modelo(): string
    {
        return Donativo::class;
    }

    public function obtenerPorId(int $id): Donativo
    {
        return $this->consulta()->with(['hermano', 'anioCofrade', 'movimiento'])->findOrFail($id);
    }

    public function deAnio(int $anioId, ?string $tipo = null, ?string $texto = null): Collection
    {
        $consulta = $this->consulta()
            ->with(['hermano', 'movimiento'])
            ->where('anio_cofrade_id', $anioId)
            ->when($tipo !== null, fn (Builder $q) => $q->where('tipo', $tipo));

        foreach (preg_split('/\s+/', trim((string) $texto), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $palabra) {
            $like = '%'.addcslashes($palabra, '\\%_').'%';
            $consulta->where(fn (Builder $q) => $q->where('donante', 'like', $like)
                ->orWhere('concepto', 'like', $like)
                ->orWhere('destino', 'like', $like)
                ->orWhereHas('hermano', fn (Builder $h) => $h->where('nombre', 'like', $like)->orWhere('apellido1', 'like', $like)->orWhere('apellido2', 'like', $like)));
        }

        return $consulta->orderByDesc('fecha')->orderByDesc('id')->get();
    }

    public function deHermano(int $hermanoId): Collection
    {
        return $this->consulta()->with('anioCofrade')->where('hermano_id', $hermanoId)->orderByDesc('fecha')->get();
    }

    public function destinos(): array
    {
        return array_values(array_map('strval', $this->consulta()->whereNotNull('destino')->where('destino', '!=', '')->distinct()->orderBy('destino')->pluck('destino')->all()));
    }
}
