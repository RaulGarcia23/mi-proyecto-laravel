<?php

namespace App\DAO\Contracts;

use App\Models\AnioCofrade;
use App\Models\ImporteCuota;

/**
 * @extends DaoInterface<ImporteCuota>
 */
interface ImporteCuotaDaoInterface extends DaoInterface
{
    public function vigentePara(AnioCofrade $anio): ?ImporteCuota;

    /** @param array{importe_mayor: float|string, importe_menor: float|string, edad_mayoria: int} $datos */
    public function guardarPara(AnioCofrade $anio, array $datos): ImporteCuota;
}
