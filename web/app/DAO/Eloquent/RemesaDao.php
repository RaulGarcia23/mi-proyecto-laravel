<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\RemesaDaoInterface;
use App\Models\AnioCofrade;
use App\Models\Remesa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<Remesa>
 */
class RemesaDao extends EloquentDao implements RemesaDaoInterface
{
    protected function modelo(): string
    {
        return Remesa::class;
    }

    public function listar(?int $anioCofradeId): Collection
    {
        return $this->consulta()
            ->with(['anioCofrade', 'cuenta'])
            ->withCount('recibos')
            ->withSum('recibos', 'importe')
            ->when($anioCofradeId !== null, fn (Builder $q) => $q->where('anio_cofrade_id', $anioCofradeId))
            ->orderByDesc('fecha_cobro')
            ->orderByDesc('id')
            ->get();
    }

    public function siguienteReferencia(AnioCofrade $anio): string
    {
        $prefijo = "REM-{$anio->anio_inicio}-";
        $ultima = $this->consulta()->where('referencia', 'like', $prefijo.'%')->max('referencia');
        $numero = $ultima === null ? 1 : ((int) substr((string) $ultima, strlen($prefijo))) + 1;

        return $prefijo.str_pad((string) $numero, 3, '0', STR_PAD_LEFT);
    }

    public function obtenerConDetalle(int $id): Remesa
    {
        return $this->consulta()->with(['anioCofrade', 'cuenta', 'movimiento'])->findOrFail($id);
    }
}
