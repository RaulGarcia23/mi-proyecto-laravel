<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\CuentaPortalDaoInterface;
use App\Models\CuentaPortal;

/**
 * @extends EloquentDao<CuentaPortal>
 */
class CuentaPortalDao extends EloquentDao implements CuentaPortalDaoInterface
{
    protected function modelo(): string
    {
        return CuentaPortal::class;
    }

    public function buscarPorEmail(string $email): ?CuentaPortal
    {
        return $this->consulta()->where('email', $email)->first();
    }

    public function obtenerOCrear(string $email): CuentaPortal
    {
        return $this->consulta()->firstOrCreate(['email' => $email]);
    }

    public function registrarAcceso(CuentaPortal $cuenta): void
    {
        $cuenta->forceFill(['ultimo_acceso_en' => now()])->save();
    }
}
