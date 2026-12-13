<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\ActividadDaoInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

class ActividadDao implements ActividadDaoInterface
{
    public function deSujeto(Model $sujeto, int $limite = 50): Collection
    {
        return Activity::query()
            ->with('causer')
            ->where('subject_type', $sujeto->getMorphClass())
            ->where('subject_id', $sujeto->getKey())
            ->latest('id')
            ->limit($limite)
            ->get();
    }

    public function borrarDeSujeto(Model $sujeto): int
    {
        return Activity::query()
            ->where('subject_type', $sujeto->getMorphClass())
            ->where('subject_id', $sujeto->getKey())
            ->delete();
    }

    public function deRegistro(string $nombre, int $limite = 10): Collection
    {
        return Activity::query()
            ->with('causer')
            ->where('log_name', $nombre)
            ->latest('id')
            ->limit($limite)
            ->get();
    }

    public function paginar(array $filtro, int $porPagina): LengthAwarePaginator
    {
        $texto = trim((string) ($filtro['texto'] ?? ''));

        return Activity::query()
            ->with('causer')
            ->when(($filtro['modulo'] ?? null) !== null, fn (Builder $q) => $q->where('log_name', $filtro['modulo']))
            ->when(($filtro['usuario'] ?? null) !== null, fn (Builder $q) => $q->where('causer_type', (new User)->getMorphClass())->where('causer_id', $filtro['usuario']))
            ->when(($filtro['desde'] ?? null) !== null, fn (Builder $q) => $q->whereDate('created_at', '>=', $filtro['desde']))
            ->when(($filtro['hasta'] ?? null) !== null, fn (Builder $q) => $q->whereDate('created_at', '<=', $filtro['hasta']))
            ->when($texto !== '', fn (Builder $q) => $q->where('description', 'like', '%'.addcslashes($texto, '\\%_').'%'))
            ->latest('id')
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function modulos(): array
    {
        return Activity::query()->whereNotNull('log_name')->distinct()->orderBy('log_name')->pluck('log_name')->map(fn ($m) => (string) $m)->values()->all();
    }
}
