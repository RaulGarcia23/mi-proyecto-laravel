<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\TunicaDaoInterface;
use App\Models\PrestamoTunica;
use App\Models\Tunica;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<Tunica>
 */
class TunicaDao extends EloquentDao implements TunicaDaoInterface
{
    protected function modelo(): string
    {
        return Tunica::class;
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy('codigo');
    }

    public function listar(array $filtro): Collection
    {
        $talla = $filtro['talla'] ?? null;
        $estado = $filtro['estado'] ?? null;
        $prestadas = $filtro['prestadas'] ?? null;

        $consulta = $this->consulta()
            ->with('prestamoActivo.hermano')
            ->when($talla !== null, fn (Builder $q) => $q->where('talla', $talla))
            ->when($estado !== null, fn (Builder $q) => $q->where('estado', $estado))
            ->when($estado === null, fn (Builder $q) => $q->where('estado', '!=', 'baja'))
            ->when($prestadas === true, fn (Builder $q) => $q->whereHas('prestamos', fn (Builder $p) => $p->whereNull('fecha_devolucion')))
            ->when($prestadas === false, fn (Builder $q) => $q->whereDoesntHave('prestamos', fn (Builder $p) => $p->whereNull('fecha_devolucion')));

        foreach (preg_split('/\s+/', trim((string) ($filtro['texto'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $palabra) {
            $like = '%'.addcslashes($palabra, '\\%_').'%';
            $consulta->where(fn (Builder $q) => $q->where('codigo', 'like', $like)
                ->orWhere('tipo', 'like', $like)
                ->orWhere('observaciones', 'like', $like)
                ->orWhereHas('prestamos', fn (Builder $p) => $p->whereNull('fecha_devolucion')->whereHas('hermano', fn (Builder $h) => $h
                    ->where('nombre', 'like', $like)
                    ->orWhere('apellido1', 'like', $like)
                    ->orWhere('apellido2', 'like', $like)
                    ->orWhere('numero', $palabra))));
        }

        return $consulta->orderBy('codigo')->get();
    }

    public function obtenerConDetalle(int $id): Tunica
    {
        return $this->consulta()->with(['prestamos.hermano', 'prestamos.anioCofrade', 'prestamoActivo.hermano'])->findOrFail($id);
    }

    public function existeCodigo(string $codigo, ?int $exceptoId = null): bool
    {
        return $this->consulta()
            ->where('codigo', $codigo)
            ->when($exceptoId !== null, fn (Builder $q) => $q->whereKeyNot($exceptoId))
            ->exists();
    }

    public function siguienteNumero(): int
    {
        $numero = 0;
        foreach ($this->consulta()->where('codigo', 'like', 'T-%')->pluck('codigo') as $codigo) {
            $numero = max($numero, (int) substr((string) $codigo, 2));
        }

        return $numero + 1;
    }

    public function crearVarias(array $filas): void
    {
        foreach ($filas as $fila) {
            $this->consulta()->create($fila);
        }
    }

    public function resumenPorTalla(): array
    {
        $prestadas = PrestamoTunica::query()->whereNull('fecha_devolucion')->pluck('tunica_id')->flip();
        $filas = [];
        foreach ($this->consulta()->where('estado', '!=', 'baja')->get(['id', 'talla', 'estado']) as $tunica) {
            $fila = $filas[$tunica->talla] ?? ['talla' => $tunica->talla, 'total' => 0, 'prestadas' => 0, 'disponibles' => 0, 'arreglar' => 0];
            $fila['total']++;
            if ($prestadas->has($tunica->id)) {
                $fila['prestadas']++;
            } elseif ($tunica->estado === 'arreglar') {
                $fila['arreglar']++;
            } else {
                $fila['disponibles']++;
            }
            $filas[$tunica->talla] = $fila;
        }
        uksort($filas, 'strnatcasecmp');

        return array_values($filas);
    }

    public function tallas(): array
    {
        $tallas = array_values(array_map('strval', $this->consulta()->distinct()->pluck('talla')->all()));
        natcasesort($tallas);

        return array_values($tallas);
    }

    public function tipos(): array
    {
        return array_values(array_map('strval', $this->consulta()->whereNotNull('tipo')->where('tipo', '!=', '')->distinct()->orderBy('tipo')->pluck('tipo')->all()));
    }

    public function prestar(Tunica $tunica, array $datos): PrestamoTunica
    {
        $prestamo = $tunica->prestamos()->create($datos);
        $tunica->unsetRelation('prestamoActivo');
        $tunica->unsetRelation('prestamos');

        return $prestamo;
    }

    public function prestamo(int $id): PrestamoTunica
    {
        return PrestamoTunica::query()->with(['tunica', 'hermano'])->findOrFail($id);
    }

    public function actualizarPrestamo(PrestamoTunica $prestamo, array $datos): PrestamoTunica
    {
        $prestamo->update($datos);

        return $prestamo;
    }

    public function eliminarPrestamo(PrestamoTunica $prestamo): void
    {
        $prestamo->delete();
    }

    public function prestamosActivos(): Collection
    {
        return PrestamoTunica::query()
            ->with(['tunica', 'hermano', 'anioCofrade'])
            ->whereNull('fecha_devolucion')
            ->join('tunicas', 'tunicas.id', '=', 'prestamos_tunica.tunica_id')
            ->orderBy('tunicas.codigo')
            ->select('prestamos_tunica.*')
            ->get();
    }

    public function prestamosDeHermano(int $hermanoId): Collection
    {
        return PrestamoTunica::query()->with(['tunica', 'anioCofrade'])->where('hermano_id', $hermanoId)->orderByDesc('fecha_entrega')->get();
    }

    public function prestamoActivoDeHermano(int $hermanoId): ?PrestamoTunica
    {
        return PrestamoTunica::query()->with('tunica')->where('hermano_id', $hermanoId)->whereNull('fecha_devolucion')->latest('id')->first();
    }

    public function sinDevolverDeAniosAnteriores(int $anioActualId): int
    {
        return PrestamoTunica::query()->whereNull('fecha_devolucion')->where('anio_cofrade_id', '!=', $anioActualId)->count();
    }

    public function fianzasPendientes(): float
    {
        return round((float) PrestamoTunica::query()->where('fianza_devuelta', false)->where('fianza', '>', 0)->sum('fianza'), 2);
    }
}
