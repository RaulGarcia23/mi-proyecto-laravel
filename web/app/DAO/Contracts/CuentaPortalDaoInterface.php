<?php

namespace App\DAO\Contracts;

use App\Models\CuentaPortal;

/**
 * @extends DaoInterface<CuentaPortal>
 */
interface CuentaPortalDaoInterface extends DaoInterface
{
    public function buscarPorEmail(string $email): ?CuentaPortal;

    public function obtenerOCrear(string $email): CuentaPortal;

    public function registrarAcceso(CuentaPortal $cuenta): void;
}
