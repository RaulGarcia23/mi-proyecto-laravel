<?php

namespace App\DAO\Contracts;

use App\Models\SolicitudCertificado;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<SolicitudCertificado>
 */
interface SolicitudCertificadoDaoInterface extends DaoInterface
{
    /** @return Collection<int, SolicitudCertificado> */
    public function pendientes(): Collection;

    /** @return Collection<int, SolicitudCertificado> */
    public function deHermano(int $hermanoId, int $limite): Collection;

    public function pendienteDe(int $hermanoId): ?SolicitudCertificado;

    public function contarPendientes(): int;
}
