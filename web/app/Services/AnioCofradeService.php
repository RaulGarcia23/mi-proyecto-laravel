<?php

namespace App\Services;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\Models\AnioCofrade;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class AnioCofradeService
{
    public function __construct(private readonly AnioCofradeDaoInterface $anios) {}

    public function anioInicioParaFecha(Carbon $fecha): int
    {
        $mesInicio = (int) config('resucitado.mes_inicio_anio_cofrade', 9);

        return $fecha->month >= $mesInicio ? $fecha->year : $fecha->year - 1;
    }

    public function paraFecha(Carbon $fecha): AnioCofrade
    {
        return $this->anios->obtenerOCrearPorAnioInicio($this->anioInicioParaFecha($fecha));
    }

    public function actual(): AnioCofrade
    {
        return $this->anios->actual() ?? $this->paraFecha(Carbon::today());
    }

    /** @return Collection<int, AnioCofrade> */
    public function todos(): Collection
    {
        return $this->anios->todos();
    }

    public function obtener(?int $id): AnioCofrade
    {
        return $id === null ? $this->actual() : $this->anios->obtenerPorId($id);
    }

    public function marcarComoActual(AnioCofrade $anio): void
    {
        $this->anios->marcarComoActual($anio);
    }
}
