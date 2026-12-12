<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\MiembroJuntaDaoInterface;
use App\Models\AnioCofrade;
use App\Models\MiembroJunta;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<MiembroJunta>
 */
class MiembroJuntaDao extends EloquentDao implements MiembroJuntaDaoInterface
{
    protected function modelo(): string
    {
        return MiembroJunta::class;
    }

    public function deAnio(AnioCofrade $anio): Collection
    {
        return $this->consulta()
            ->with(['cargo', 'hermano'])
            ->join('cargos', 'cargos.id', '=', 'junta_directiva.cargo_id')
            ->where('junta_directiva.anio_cofrade_id', $anio->getKey())
            ->orderBy('cargos.orden')
            ->orderBy('cargos.nombre')
            ->select('junta_directiva.*')
            ->get();
    }
}
