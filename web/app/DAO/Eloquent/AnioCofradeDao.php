<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\Models\AnioCofrade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @extends EloquentCatalogoDao<AnioCofrade>
 */
class AnioCofradeDao extends EloquentCatalogoDao implements AnioCofradeDaoInterface
{
    protected function modelo(): string
    {
        return AnioCofrade::class;
    }

    protected function relacionesDeUso(): array
    {
        return ['hermanosAlta', 'importeCuota', 'miembrosJunta', 'reuniones'];
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderByDesc('anio_inicio');
    }

    public function buscarPorNombre(string $nombre): ?Model
    {
        if (preg_match('/^(\d{4})/', trim($nombre), $m) !== 1) {
            return null;
        }

        return $this->buscarPorAnioInicio((int) $m[1]);
    }

    public function actual(): ?AnioCofrade
    {
        return $this->consulta()->where('actual', true)->first()
            ?? $this->consulta()->orderByDesc('anio_inicio')->first();
    }

    public function buscarPorAnioInicio(int $anioInicio): ?AnioCofrade
    {
        return $this->consulta()->where('anio_inicio', $anioInicio)->first();
    }

    public function obtenerOCrearPorAnioInicio(int $anioInicio): AnioCofrade
    {
        return $this->consulta()->firstOrCreate(['anio_inicio' => $anioInicio]);
    }

    public function marcarComoActual(AnioCofrade $anio): void
    {
        DB::transaction(function () use ($anio) {
            $this->consulta()->whereKeyNot($anio->getKey())->update(['actual' => false]);
            $anio->forceFill(['actual' => true])->save();
        });
    }
}
