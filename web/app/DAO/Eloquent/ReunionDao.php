<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\ReunionDaoInterface;
use App\Models\Hermano;
use App\Models\Reunion;
use App\Models\ReunionPunto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @extends EloquentDao<Reunion>
 */
class ReunionDao extends EloquentDao implements ReunionDaoInterface
{
    protected function modelo(): string
    {
        return Reunion::class;
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderByDesc('fecha');
    }

    public function paginar(?int $anioCofradeId, int $porPagina): LengthAwarePaginator
    {
        return $this->consulta()
            ->with('anioCofrade')
            ->withCount('asistentes')
            ->when($anioCofradeId !== null, fn (Builder $q) => $q->where('anio_cofrade_id', $anioCofradeId))
            ->orderByDesc('fecha')
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function listarConAsistentes(?int $anioCofradeId): Collection
    {
        return $this->consulta()
            ->with('anioCofrade')
            ->withCount('asistentes')
            ->when($anioCofradeId !== null, fn (Builder $q) => $q->where('anio_cofrade_id', $anioCofradeId))
            ->orderByDesc('fecha')
            ->get();
    }

    public function buscarRapido(string $texto, int $limite): Collection
    {
        $like = '%'.addcslashes(trim($texto), '\\%_').'%';

        return $this->consulta()
            ->where(fn (Builder $q) => $q->where('titulo', 'like', $like)->orWhere('lugar', 'like', $like))
            ->orderByDesc('fecha')
            ->limit($limite)
            ->get();
    }

    public function asistentes(Reunion $reunion, string $orden = 'alfabetico'): Collection
    {
        $relacion = $reunion->asistentes();

        if ($orden === 'numerico') {
            $relacion->orderBy('hermanos.numero');
        } else {
            $relacion->orderBy('hermanos.apellido1')->orderBy('hermanos.apellido2')->orderBy('hermanos.nombre');
        }

        return $relacion->get();
    }

    public function registrarAsistente(Reunion $reunion, Hermano $hermano, int $edad, bool $sorteo = false): void
    {
        $reunion->asistentes()->syncWithoutDetaching([
            $hermano->getKey() => ['edad' => $edad, 'sorteo' => $sorteo],
        ]);
    }

    public function quitarAsistente(Reunion $reunion, Hermano $hermano): void
    {
        $reunion->asistentes()->detach($hermano->getKey());
    }

    public function marcarSorteo(Reunion $reunion, Hermano $hermano, bool $sorteo): void
    {
        $reunion->asistentes()->updateExistingPivot($hermano->getKey(), ['sorteo' => $sorteo]);
    }

    public function obtenerConPuntos(int $id): Reunion
    {
        return $this->consulta()->with(['anioCofrade', 'puntos'])->findOrFail($id);
    }

    public function sincronizarPuntos(Reunion $reunion, array $titulos): void
    {
        DB::transaction(function () use ($reunion, $titulos) {
            $existentes = $reunion->puntos()->get()->values();

            foreach ($titulos as $i => $titulo) {
                $punto = $existentes->get($i);
                if ($punto instanceof ReunionPunto) {
                    $punto->update(['orden' => $i + 1, 'titulo' => $titulo]);
                } else {
                    $reunion->puntos()->create(['orden' => $i + 1, 'titulo' => $titulo]);
                }
            }

            $sobrantes = $existentes->slice(count($titulos))->modelKeys();
            if ($sobrantes !== []) {
                ReunionPunto::query()->whereKey($sobrantes)->delete();
            }
        });

        $reunion->unsetRelation('puntos');
    }

    public function guardarContenidoPuntos(Reunion $reunion, array $contenido): void
    {
        DB::transaction(function () use ($reunion, $contenido) {
            foreach ($reunion->puntos()->get() as $punto) {
                if (array_key_exists($punto->id, $contenido)) {
                    $punto->update($contenido[$punto->id]);
                }
            }
        });

        $reunion->unsetRelation('puntos');
    }

    public function siguienteNumeroActa(int $anioCofradeId, array $tipos): int
    {
        return ((int) $this->consulta()
            ->where('anio_cofrade_id', $anioCofradeId)
            ->whereIn('tipo', $tipos)
            ->max('numero_acta')) + 1;
    }

    public function actasDeLibro(int $anioCofradeId, array $tipos): Collection
    {
        return $this->consulta()
            ->with([
                'anioCofrade',
                'puntos',
                'asistentes' => fn (BelongsToMany $q) => $q->orderBy('hermanos.apellido1')->orderBy('hermanos.apellido2')->orderBy('hermanos.nombre'),
            ])
            ->where('anio_cofrade_id', $anioCofradeId)
            ->whereIn('tipo', $tipos)
            ->orderBy('fecha')
            ->orderBy('numero_acta')
            ->get();
    }

    public function entre(Carbon $desde, Carbon $hasta): Collection
    {
        return $this->consulta()
            ->whereDate('fecha', '>=', $desde->toDateString())
            ->whereDate('fecha', '<=', $hasta->toDateString())
            ->orderBy('fecha')
            ->get();
    }

    public function asistenciasPorHermano(int $anioCofradeId, array $tipos): array
    {
        return DB::table('reunion_asistentes')
            ->join('reuniones', 'reuniones.id', '=', 'reunion_asistentes.reunion_id')
            ->where('reuniones.anio_cofrade_id', $anioCofradeId)
            ->whereIn('reuniones.tipo', $tipos)
            ->groupBy('reunion_asistentes.hermano_id')
            ->selectRaw('reunion_asistentes.hermano_id, COUNT(*) AS total')
            ->pluck('total', 'hermano_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    public function asistidasPor(int $hermanoId): Collection
    {
        return $this->consulta()
            ->whereHas('asistentes', fn (Builder $q) => $q->whereKey($hermanoId))
            ->orderBy('fecha')
            ->get();
    }

    public function actasSinAprobar(Carbon $anterioresA): int
    {
        return $this->consulta()
            ->whereIn('tipo', [...Reunion::tiposDeLibro('cabildos'), ...Reunion::tiposDeLibro('junta')])
            ->where('estado_acta', '!=', 'aprobada')
            ->whereDate('fecha', '<', $anterioresA->toDateString())
            ->count();
    }
}
