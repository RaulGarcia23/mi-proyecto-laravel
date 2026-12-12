<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\AyudaDaoInterface;
use App\Models\Ayuda;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<Ayuda>
 */
class AyudaDao extends EloquentDao implements AyudaDaoInterface
{
    protected function modelo(): string
    {
        return Ayuda::class;
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderByDesc('fecha')->orderByDesc('id');
    }

    public function deAnio(int $anioId, ?string $tipo = null, ?string $texto = null): Collection
    {
        $consulta = $this->consulta()
            ->with('movimiento')
            ->where('anio_cofrade_id', $anioId)
            ->when($tipo !== null, fn (Builder $q) => $q->where('tipo', $tipo));

        foreach (preg_split('/\s+/', trim((string) $texto), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $palabra) {
            $like = '%'.addcslashes($palabra, '\\%_').'%';
            $consulta->where(fn (Builder $q) => $q->where('destinatario', 'like', $like)
                ->orWhere('entidad', 'like', $like)
                ->orWhere('descripcion', 'like', $like));
        }

        return $consulta->orderByDesc('fecha')->orderByDesc('id')->get();
    }

    public function entidades(): array
    {
        return array_values(array_map('strval', $this->consulta()->whereNotNull('entidad')->where('entidad', '!=', '')->distinct()->orderBy('entidad')->pluck('entidad')->all()));
    }
}
