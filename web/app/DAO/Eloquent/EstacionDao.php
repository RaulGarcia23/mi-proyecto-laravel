<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\EstacionDaoInterface;
use App\Models\AnioCofrade;
use App\Models\Estacion;
use App\Models\Papeleta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<Estacion>
 */
class EstacionDao extends EloquentDao implements EstacionDaoInterface
{
    protected function modelo(): string
    {
        return Estacion::class;
    }

    public function deAnio(AnioCofrade $anio): ?Estacion
    {
        return $this->consulta()->with(['anioCofrade', 'movimiento'])->where('anio_cofrade_id', $anio->id)->first();
    }

    public function obtenerOCrear(AnioCofrade $anio): Estacion
    {
        $estacion = $this->consulta()->firstOrCreate(['anio_cofrade_id' => $anio->id]);
        $estacion->setRelation('anioCofrade', $anio);
        $estacion->loadMissing('movimiento');

        return $estacion;
    }

    public function papeletas(Estacion $estacion, array $filtro = []): Collection
    {
        $consulta = Papeleta::query()
            ->with(['hermano', 'sitio', 'trono'])
            ->join('hermanos', 'hermanos.id', '=', 'papeletas.hermano_id')
            ->join('sitios_cortejo', 'sitios_cortejo.id', '=', 'papeletas.sitio_cortejo_id')
            ->select('papeletas.*')
            ->where('papeletas.estacion_id', $estacion->id)
            ->when(($filtro['sitio'] ?? null) !== null, fn (Builder $q) => $q->where('papeletas.sitio_cortejo_id', $filtro['sitio']))
            ->when(($filtro['trono'] ?? null) !== null, fn (Builder $q) => $q->where('papeletas.trono_id', $filtro['trono']))
            ->when(($filtro['pagada'] ?? null) !== null, fn (Builder $q) => $q->where('papeletas.pagada', $filtro['pagada']));

        $texto = trim((string) ($filtro['texto'] ?? ''));
        if ($texto !== '') {
            if (ctype_digit($texto)) {
                $consulta->where('hermanos.numero', (int) $texto);
            } else {
                $like = '%'.addcslashes($texto, '\\%_').'%';
                $consulta->where(fn (Builder $q) => $q->where('hermanos.nombre', 'like', $like)->orWhere('hermanos.apellido1', 'like', $like)->orWhere('hermanos.apellido2', 'like', $like));
            }
        }

        return $consulta
            ->orderBy('papeletas.trono_id')
            ->orderBy('papeletas.tramo')
            ->orderByRaw('papeletas.orden IS NULL')
            ->orderBy('papeletas.orden')
            ->orderBy('sitios_cortejo.orden')
            ->orderBy('hermanos.apellido1')
            ->orderBy('hermanos.apellido2')
            ->orderBy('hermanos.nombre')
            ->get();
    }

    public function papeleta(int $id): Papeleta
    {
        return Papeleta::query()->with(['hermano', 'sitio', 'trono', 'estacion.anioCofrade'])->findOrFail($id);
    }

    public function papeletaDeHermano(Estacion $estacion, int $hermanoId): ?Papeleta
    {
        return Papeleta::query()->where('estacion_id', $estacion->id)->where('hermano_id', $hermanoId)->first();
    }

    public function crearPapeleta(array $datos): Papeleta
    {
        return Papeleta::query()->create($datos);
    }

    public function actualizarPapeleta(Papeleta $papeleta, array $datos): Papeleta
    {
        $papeleta->update($datos);

        return $papeleta;
    }

    public function eliminarPapeleta(Papeleta $papeleta): void
    {
        $papeleta->delete();
    }

    public function siguienteNumero(Estacion $estacion): int
    {
        return ((int) Papeleta::query()->where('estacion_id', $estacion->id)->max('numero')) + 1;
    }

    public function existeNumero(Estacion $estacion, int $numero, ?int $exceptoId = null): bool
    {
        return Papeleta::query()
            ->where('estacion_id', $estacion->id)
            ->where('numero', $numero)
            ->when($exceptoId !== null, fn (Builder $q) => $q->whereKeyNot($exceptoId))
            ->exists();
    }

    public function renumerar(Estacion $estacion, int $desde): int
    {
        $ids = Papeleta::query()->where('estacion_id', $estacion->id)->orderBy('numero')->orderBy('id')->pluck('id')->all();
        $desplazamiento = $this->siguienteNumero($estacion) + $desde + count($ids);

        Papeleta::query()->where('estacion_id', $estacion->id)->increment('numero', $desplazamiento);
        foreach ($ids as $i => $id) {
            Papeleta::query()->whereKey($id)->update(['numero' => $desde + $i]);
        }

        return count($ids);
    }

    public function paraOrganizar(Estacion $estacion, int $tronoId, array $sitioIds, bool $soloSinTramo): Collection
    {
        return Papeleta::query()
            ->with(['hermano', 'sitio'])
            ->where('estacion_id', $estacion->id)
            ->where('trono_id', $tronoId)
            ->whereIn('sitio_cortejo_id', $sitioIds)
            ->when($soloSinTramo, fn (Builder $q) => $q->whereNull('tramo'))
            ->get();
    }

    public function asignarTramos(array $asignaciones): void
    {
        foreach ($asignaciones as $fila) {
            Papeleta::query()->whereKey($fila['id'])->update(['tramo' => $fila['tramo'], 'orden' => $fila['orden']]);
        }
    }

    public function ocupadas(Estacion $estacion, int $sitioId): int
    {
        return Papeleta::query()->where('estacion_id', $estacion->id)->where('sitio_cortejo_id', $sitioId)->count();
    }

    public function marcarPagadas(Estacion $estacion, array $ids, string $fecha): int
    {
        $papeletas = Papeleta::query()->where('estacion_id', $estacion->id)->whereKey($ids)->where('pagada', false)->get();
        foreach ($papeletas as $papeleta) {
            $papeleta->update(['pagada' => true, 'fecha_pago' => $fecha]);
        }

        return $papeletas->count();
    }

    public function papeletasDeHermano(int $hermanoId): Collection
    {
        return Papeleta::query()->with(['estacion.anioCofrade', 'sitio', 'trono'])->where('hermano_id', $hermanoId)->orderBy('estacion_id')->get();
    }

    public function sinPagar(Estacion $estacion): int
    {
        return Papeleta::query()->where('estacion_id', $estacion->id)->where('pagada', false)->count();
    }

    public function resumen(Estacion $estacion): array
    {
        return Papeleta::query()
            ->toBase()
            ->join('sitios_cortejo', 'sitios_cortejo.id', '=', 'papeletas.sitio_cortejo_id')
            ->where('papeletas.estacion_id', $estacion->id)
            ->groupBy('sitios_cortejo.id', 'sitios_cortejo.nombre', 'sitios_cortejo.orden')
            ->orderBy('sitios_cortejo.orden')
            ->selectRaw('sitios_cortejo.nombre AS sitio, COUNT(*) AS papeletas, SUM(CASE WHEN papeletas.pagada = 1 THEN 1 ELSE 0 END) AS pagadas')
            ->selectRaw('SUM(papeletas.importe) AS importe, SUM(CASE WHEN papeletas.pagada = 1 THEN papeletas.importe ELSE 0 END) AS cobrado')
            ->get()
            ->map(fn (object $f) => [
                'sitio' => (string) $f->sitio,
                'papeletas' => (int) $f->papeletas,
                'pagadas' => (int) $f->pagadas,
                'importe' => round((float) $f->importe, 2),
                'cobrado' => round((float) $f->cobrado, 2),
            ])
            ->values()
            ->all();
    }
}
