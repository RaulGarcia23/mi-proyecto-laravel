<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\SorteoLoteriaDaoInterface;
use App\Models\SorteoLoteria;
use App\Models\Talonario;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<SorteoLoteria>
 */
class SorteoLoteriaDao extends EloquentDao implements SorteoLoteriaDaoInterface
{
    protected function modelo(): string
    {
        return SorteoLoteria::class;
    }

    public function listar(): Collection
    {
        return $this->consulta()
            ->withCount('talonarios')
            ->withSum('talonarios', 'participaciones')
            ->withSum('talonarios', 'devueltas')
            ->withSum('talonarios', 'liquidado')
            ->orderByDesc('fecha_sorteo')
            ->orderByDesc('id')
            ->get();
    }

    public function obtenerConTalonarios(int $id): SorteoLoteria
    {
        return $this->consulta()->with(['talonarios.hermano', 'movimiento'])->findOrFail($id);
    }

    public function talonario(int $id): Talonario
    {
        return Talonario::query()->with(['sorteo', 'hermano'])->findOrFail($id);
    }

    public function actualizarTalonario(Talonario $talonario, array $datos): Talonario
    {
        $talonario->update($datos);

        return $talonario;
    }

    public function siguienteTalonario(SorteoLoteria $sorteo): int
    {
        return ((int) Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->max('numero')) + 1;
    }

    public function numerosTalonarios(SorteoLoteria $sorteo, ?int $exceptoId = null): array
    {
        return array_values(array_map('intval', Talonario::query()
            ->where('sorteo_loteria_id', $sorteo->id)
            ->when($exceptoId !== null, fn ($q) => $q->whereKeyNot($exceptoId))
            ->pluck('numero')
            ->all()));
    }

    public function eliminarTalonario(Talonario $talonario): void
    {
        $talonario->delete();
    }

    public function eliminarTalonarios(SorteoLoteria $sorteo, array $ids): int
    {
        $total = 0;
        foreach (Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->whereKey($ids)->get() as $talonario) {
            $talonario->delete();
            $total++;
        }
        $sorteo->unsetRelation('talonarios');

        return $total;
    }

    public function renumerar(SorteoLoteria $sorteo, int $desde): int
    {
        $ids = Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->orderBy('numero')->orderBy('id')->pluck('id')->all();
        $desplazamiento = ((int) Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->max('numero')) + $desde + count($ids) + 1;

        Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->increment('numero', $desplazamiento);
        foreach ($ids as $i => $id) {
            Talonario::query()->whereKey($id)->update(['numero' => $desde + $i]);
        }
        $sorteo->unsetRelation('talonarios');

        return count($ids);
    }

    public function crearTalonarios(SorteoLoteria $sorteo, array $filas): void
    {
        $ahora = now();
        Talonario::query()->insert(array_map(fn (array $f) => $f + [
            'sorteo_loteria_id' => $sorteo->id,
            'devueltas' => 0,
            'liquidado' => 0,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ], $filas));
        $sorteo->unsetRelation('talonarios');
    }

    public function talonariosDeHermano(int $hermanoId): Collection
    {
        return Talonario::query()->with('sorteo')->where('hermano_id', $hermanoId)->orderBy('id')->get();
    }

    public function talonariosSinLiquidar(): Collection
    {
        return Talonario::query()
            ->with(['sorteo', 'hermano'])
            ->where(fn ($q) => $q->whereNotNull('hermano_id')->orWhereNotNull('responsable'))
            ->whereNull('fecha_liquidacion')
            ->get();
    }
}
