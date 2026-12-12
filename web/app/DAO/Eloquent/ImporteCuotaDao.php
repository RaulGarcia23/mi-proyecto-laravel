<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\ImporteCuotaDaoInterface;
use App\Models\AnioCofrade;
use App\Models\ImporteCuota;

/**
 * @extends EloquentDao<ImporteCuota>
 */
class ImporteCuotaDao extends EloquentDao implements ImporteCuotaDaoInterface
{
    protected function modelo(): string
    {
        return ImporteCuota::class;
    }

    public function vigentePara(AnioCofrade $anio): ?ImporteCuota
    {
        return $this->consulta()
            ->join('anios_cofrades', 'anios_cofrades.id', '=', 'importes_cuota.anio_cofrade_id')
            ->where('anios_cofrades.anio_inicio', '<=', $anio->anio_inicio)
            ->orderByDesc('anios_cofrades.anio_inicio')
            ->select('importes_cuota.*')
            ->first();
    }

    public function guardarPara(AnioCofrade $anio, array $datos): ImporteCuota
    {
        return $this->consulta()->updateOrCreate(['anio_cofrade_id' => $anio->getKey()], $datos);
    }
}
