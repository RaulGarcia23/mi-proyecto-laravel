<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\EnserDaoInterface;
use App\DTO\FiltroEnseres;
use App\Models\Enser;
use App\Models\PrestamoEnser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends EloquentDao<Enser>
 */
class EnserDao extends EloquentDao implements EnserDaoInterface
{
    protected function modelo(): string
    {
        return Enser::class;
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy('codigo');
    }

    public function paginar(FiltroEnseres $filtro, int $porPagina): LengthAwarePaginator
    {
        return $this->filtrada($filtro)->paginate($porPagina)->withQueryString();
    }

    public function listar(FiltroEnseres $filtro): Collection
    {
        return $this->filtrada($filtro)->get();
    }

    public function obtenerConDetalle(int $id): Enser
    {
        return $this->consulta()->with(['prestamos', 'prestamoActivo'])->findOrFail($id);
    }

    public function categorias(): array
    {
        return $this->distintos('categoria');
    }

    public function ubicaciones(): array
    {
        return $this->distintos('ubicacion');
    }

    public function existeCodigo(string $codigo, ?int $exceptoId = null): bool
    {
        return $this->consulta()
            ->where('codigo', $codigo)
            ->when($exceptoId !== null, fn (Builder $q) => $q->whereKeyNot($exceptoId))
            ->exists();
    }

    public function siguienteCodigo(): string
    {
        $numero = 0;
        foreach ($this->consulta()->where('codigo', 'like', 'INV-%')->pluck('codigo') as $codigo) {
            $numero = max($numero, (int) substr((string) $codigo, 4));
        }

        return 'INV-'.str_pad((string) ($numero + 1), 4, '0', STR_PAD_LEFT);
    }

    public function adquiridosEntre(Carbon $desde, Carbon $hasta): Collection
    {
        return $this->consulta()
            ->whereDate('fecha_adquisicion', '>=', $desde->toDateString())
            ->whereDate('fecha_adquisicion', '<=', $hasta->toDateString())
            ->orderBy('fecha_adquisicion')
            ->get();
    }

    public function contadores(): array
    {
        $fila = $this->consulta()
            ->toBase()
            ->where('estado', '!=', 'baja')
            ->selectRaw('COUNT(*) AS total, COALESCE(SUM(cantidad), 0) AS piezas, COALESCE(SUM(valor * cantidad), 0) AS valor')
            ->selectRaw("SUM(CASE WHEN estado = 'restauracion' THEN 1 ELSE 0 END) AS restauracion")
            ->first();

        return [
            'total' => (int) ($fila->total ?? 0),
            'piezas' => (int) ($fila->piezas ?? 0),
            'prestados' => PrestamoEnser::query()->whereNull('fecha_devolucion')->distinct()->count('enser_id'),
            'valor' => round((float) ($fila->valor ?? 0), 2),
            'restauracion' => (int) ($fila->restauracion ?? 0),
        ];
    }

    public function registrarPrestamo(Enser $enser, array $datos): PrestamoEnser
    {
        $prestamo = $enser->prestamos()->create($datos);
        $enser->unsetRelation('prestamoActivo');
        $enser->unsetRelation('prestamos');

        return $prestamo;
    }

    public function cerrarPrestamo(PrestamoEnser $prestamo, Carbon $fecha, ?string $observaciones): PrestamoEnser
    {
        $prestamo->update([
            'fecha_devolucion' => $fecha,
            'observaciones' => $observaciones ?? $prestamo->observaciones,
        ]);

        return $prestamo;
    }

    public function prestamosRetrasados(): int
    {
        return PrestamoEnser::query()
            ->whereNull('fecha_devolucion')
            ->whereNotNull('fecha_prevista')
            ->whereDate('fecha_prevista', '<', Carbon::today()->toDateString())
            ->count();
    }

    public function prestamo(int $id): PrestamoEnser
    {
        return PrestamoEnser::query()->with('enser')->findOrFail($id);
    }

    public function actualizarPrestamo(PrestamoEnser $prestamo, array $datos): PrestamoEnser
    {
        $prestamo->update($datos);

        return $prestamo;
    }

    public function eliminarPrestamo(PrestamoEnser $prestamo): void
    {
        $prestamo->delete();
    }

    public function visiblesEnWeb(): Collection
    {
        return $this->consulta()
            ->where('visible_web', true)
            ->where('estado', '!=', 'baja')
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->get();
    }

    /** @return list<string> */
    private function distintos(string $columna): array
    {
        return array_values(array_map('strval', $this->consulta()
            ->whereNotNull($columna)
            ->where($columna, '!=', '')
            ->distinct()
            ->orderBy($columna)
            ->pluck($columna)
            ->all()));
    }

    /** @return Builder<Enser> */
    private function filtrada(FiltroEnseres $filtro): Builder
    {
        $consulta = $this->consulta()
            ->with('prestamoActivo')
            ->when($filtro->categoria !== null, fn (Builder $q) => $q->where('categoria', $filtro->categoria))
            ->when($filtro->estado !== null, fn (Builder $q) => $q->where('estado', $filtro->estado))
            ->when($filtro->estado === null, fn (Builder $q) => $q->where('estado', '!=', 'baja'))
            ->when($filtro->soloPrestados, fn (Builder $q) => $q->whereHas('prestamos', fn (Builder $p) => $p->whereNull('fecha_devolucion')));

        foreach (preg_split('/\s+/', trim((string) $filtro->texto), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $palabra) {
            $like = '%'.addcslashes($palabra, '\\%_').'%';
            $consulta->where(fn (Builder $q) => $q->where('nombre', 'like', $like)
                ->orWhere('codigo', 'like', $like)
                ->orWhere('descripcion', 'like', $like)
                ->orWhere('ubicacion', 'like', $like)
                ->orWhere('procedencia', 'like', $like));
        }

        return $consulta->orderBy('categoria')->orderBy('nombre');
    }
}
