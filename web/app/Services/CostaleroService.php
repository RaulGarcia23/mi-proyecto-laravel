<?php

namespace App\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\DTO\FiltroHermanos;
use App\Models\AnioCofrade;
use App\Models\Hermano;
use Illuminate\Support\Collection;

class CostaleroService
{
    public const TIPOS_ENSAYO = ['ensayo', 'iguala'];

    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly ReunionDaoInterface $reuniones,
    ) {}

    /** @return Collection<string, array{costaleros: Collection<int, Hermano>, trabajaderas: Collection<int|string, Collection<int, Hermano>>, altura_media: ?float}> */
    public function cuadrante(?int $tronoId = null): Collection
    {
        return $this->hermanos->listar(new FiltroHermanos(costalero: true, tronoId: $tronoId, orden: 'numerico'))
            ->toBase()
            ->sortBy([
                fn (Hermano $a, Hermano $b) => ($a->trabajadera ?? 99) <=> ($b->trabajadera ?? 99),
                fn (Hermano $a, Hermano $b) => ($b->altura_cm ?? 0) <=> ($a->altura_cm ?? 0),
            ])
            ->groupBy(fn (Hermano $h) => $h->trono->nombre ?? 'Sin paso asignado')
            ->sortKeys()
            ->map(function (Collection $grupo) {
                $alturas = $grupo->pluck('altura_cm')->filter();

                return [
                    'costaleros' => $grupo->values(),
                    'trabajaderas' => $grupo->groupBy(fn (Hermano $h) => $h->trabajadera ?? 'Sin trabajadera'),
                    'altura_media' => $alturas->isEmpty() ? null : round((float) $alturas->avg(), 1),
                ];
            });
    }

    /** @return array<int, int> */
    public function asistencias(AnioCofrade $anio): array
    {
        return $this->reuniones->asistenciasPorHermano($anio->id, self::TIPOS_ENSAYO);
    }
}
