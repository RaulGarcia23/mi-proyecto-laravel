<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\SorteoLoteriaDaoInterface;
use App\Models\SorteoLoteria;
use App\Models\Talonario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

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
            ->withCount(['talonarios' => fn ($q) => $q->select(DB::raw('COUNT(DISTINCT numero)'))])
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

    public function numerosTalonarios(SorteoLoteria $sorteo, ?int $exceptoNumero = null): array
    {
        return array_values(array_unique(array_map('intval', Talonario::query()
            ->where('sorteo_loteria_id', $sorteo->id)
            ->when($exceptoNumero !== null, fn ($q) => $q->where('numero', '!=', $exceptoNumero))
            ->pluck('numero')
            ->all())));
    }

    public function partes(Talonario $talonario): Collection
    {
        return Talonario::query()
            ->where('sorteo_loteria_id', $talonario->sorteo_loteria_id)
            ->where('numero', $talonario->numero)
            ->orderBy('id')
            ->get();
    }

    public function crearTalonario(SorteoLoteria $sorteo, array $datos): Talonario
    {
        $talonario = Talonario::query()->create($datos + ['sorteo_loteria_id' => $sorteo->id]);
        $sorteo->unsetRelation('talonarios');

        return $talonario;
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
        $filas = Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->orderBy('numero')->orderBy('id')->get(['id', 'numero']);
        $nuevos = array_flip(array_values(array_unique($filas->pluck('numero')->map(fn ($n) => (int) $n)->all())));
        $desplazamiento = ((int) $filas->max('numero')) + $desde + count($nuevos) + 1;

        Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->increment('numero', $desplazamiento);
        foreach ($filas as $fila) {
            Talonario::query()->whereKey($fila->id)->update(['numero' => $desde + $nuevos[(int) $fila->numero]]);
        }
        $sorteo->unsetRelation('talonarios');

        return count($nuevos);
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
