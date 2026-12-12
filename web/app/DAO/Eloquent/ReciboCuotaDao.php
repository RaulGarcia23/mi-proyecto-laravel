<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\ReciboCuotaDaoInterface;
use App\DTO\FiltroRecibos;
use App\Models\ReciboCuota;
use App\Models\Remesa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<ReciboCuota>
 */
class ReciboCuotaDao extends EloquentDao implements ReciboCuotaDaoInterface
{
    protected function modelo(): string
    {
        return ReciboCuota::class;
    }

    public function paginar(FiltroRecibos $filtro, int $porPagina): LengthAwarePaginator
    {
        return $this->filtrada($filtro)->paginate($porPagina)->withQueryString();
    }

    public function listar(FiltroRecibos $filtro): Collection
    {
        return $this->filtrada($filtro)->get();
    }

    public function hermanosConRecibo(int $anioCofradeId): array
    {
        return array_values(array_map('intval', $this->consulta()->where('anio_cofrade_id', $anioCofradeId)->pluck('hermano_id')->all()));
    }

    public function insertarVarios(array $filas): void
    {
        $ahora = now();
        foreach (array_chunk($filas, 200) as $bloque) {
            ReciboCuota::query()->insert(array_map(fn (array $f) => $f + ['created_at' => $ahora, 'updated_at' => $ahora], $bloque));
        }
    }

    public function resumenPorEstado(int $anioCofradeId): array
    {
        $resumen = [];
        foreach (array_keys(ReciboCuota::ESTADOS) as $estado) {
            $resumen[$estado] = ['recibos' => 0, 'importe' => 0.0];
        }

        $filas = $this->consulta()
            ->toBase()
            ->where('anio_cofrade_id', $anioCofradeId)
            ->selectRaw('estado, COUNT(*) AS recibos, SUM(importe) AS importe')
            ->groupBy('estado')
            ->get();

        foreach ($filas as $fila) {
            $resumen[(string) $fila->estado] = ['recibos' => (int) $fila->recibos, 'importe' => round((float) $fila->importe, 2)];
        }

        return $resumen;
    }

    public function paraRemesa(int $anioCofradeId, bool $incluirDevueltos): Collection
    {
        return $this->consulta()
            ->with('hermano')
            ->where('anio_cofrade_id', $anioCofradeId)
            ->where('forma_pago', 'domiciliacion')
            ->where(function (Builder $q) use ($incluirDevueltos) {
                $q->where(fn (Builder $p) => $p->where('estado', 'pendiente')->whereNull('remesa_id'));
                if ($incluirDevueltos) {
                    $q->orWhere('estado', 'devuelto');
                }
            })
            ->orderBy('numero')
            ->get();
    }

    public function pendientesDeCobro(): Collection
    {
        return $this->consulta()
            ->with(['hermano', 'anioCofrade'])
            ->whereIn('estado', ['pendiente', 'devuelto'])
            ->join('hermanos', 'hermanos.id', '=', 'recibos.hermano_id')
            ->orderBy('hermanos.apellido1')
            ->orderBy('hermanos.apellido2')
            ->orderBy('hermanos.nombre')
            ->orderBy('recibos.numero')
            ->select('recibos.*')
            ->get();
    }

    public function anularPendientesDeHermano(int $hermanoId, string $observacion): int
    {
        $total = 0;
        foreach ($this->consulta()->where('hermano_id', $hermanoId)->whereIn('estado', ['pendiente', 'devuelto'])->get() as $recibo) {
            $recibo->update(['estado' => 'anulado', 'observaciones' => $observacion]);
            $total++;
        }

        return $total;
    }

    public function porIds(array $ids): Collection
    {
        return $this->consulta()->with('hermano')->whereKey($ids)->get();
    }

    public function asignarRemesa(array $ids, ?Remesa $remesa): void
    {
        foreach (array_chunk($ids, 500) as $bloque) {
            $this->consulta()->whereKey($bloque)->update(['remesa_id' => $remesa?->id]);
        }
    }

    public function deRemesa(Remesa $remesa): Collection
    {
        return $this->consulta()->with(['hermano', 'anioCofrade'])->where('remesa_id', $remesa->id)->orderBy('numero')->get();
    }

    public function deHermano(int $hermanoId): Collection
    {
        return $this->consulta()->with('anioCofrade')->where('hermano_id', $hermanoId)->orderBy('numero')->get();
    }

    public function contarDevueltos(): int
    {
        return $this->consulta()->where('estado', 'devuelto')->count();
    }

    /** @return Builder<ReciboCuota> */
    private function filtrada(FiltroRecibos $filtro): Builder
    {
        $consulta = $this->consulta()
            ->with(['hermano', 'anioCofrade', 'remesa'])
            ->join('hermanos', 'hermanos.id', '=', 'recibos.hermano_id')
            ->select('recibos.*')
            ->when($filtro->anioCofradeId !== null, fn (Builder $q) => $q->where('recibos.anio_cofrade_id', $filtro->anioCofradeId))
            ->when($filtro->estado !== null, fn (Builder $q) => $q->where('recibos.estado', $filtro->estado))
            ->when($filtro->formaPago !== null, fn (Builder $q) => $q->where('recibos.forma_pago', $filtro->formaPago))
            ->when($filtro->remesaId !== null, fn (Builder $q) => $q->where('recibos.remesa_id', $filtro->remesaId));

        $texto = trim((string) $filtro->texto);
        if ($texto !== '') {
            if (ctype_digit($texto)) {
                $consulta->where('hermanos.numero', (int) $texto);
            } else {
                foreach (preg_split('/\s+/', $texto) ?: [] as $palabra) {
                    $like = '%'.addcslashes($palabra, '\\%_').'%';
                    $consulta->where(fn (Builder $q) => $q->where('hermanos.nombre', 'like', $like)
                        ->orWhere('hermanos.apellido1', 'like', $like)
                        ->orWhere('hermanos.apellido2', 'like', $like)
                        ->orWhere('recibos.numero', 'like', $like));
                }
            }
        }

        return $consulta->orderBy('hermanos.apellido1')->orderBy('hermanos.apellido2')->orderBy('hermanos.nombre');
    }
}
