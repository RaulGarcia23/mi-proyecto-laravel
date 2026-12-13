<?php

namespace App\Services;

use App\DAO\Contracts\ArqueoDaoInterface;
use App\DAO\Contracts\CuentaDaoInterface;
use App\DAO\Contracts\MovimientoDaoInterface;
use App\Models\Arqueo;
use App\Models\Cuenta;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ArqueoService
{
    public function __construct(
        private readonly ArqueoDaoInterface $arqueos,
        private readonly CuentaDaoInterface $cuentas,
        private readonly MovimientoDaoInterface $movimientos,
    ) {}

    /** @return list<array{cuenta: Cuenta, saldo: float}> */
    public function cuentasConSaldo(): array
    {
        $hoy = Carbon::today();

        return $this->cuentas->todos()
            ->sortBy(fn (Cuenta $c) => [$c->tipo === 'caja' ? 0 : 1, $c->nombre])
            ->map(fn (Cuenta $c) => ['cuenta' => $c, 'saldo' => $this->movimientos->saldoCuentaEn($c, $hoy)])
            ->values()
            ->all();
    }

    /** @return Collection<int, Arqueo> */
    public function recientes(): Collection
    {
        return $this->arqueos->recientes(30);
    }

    public function registrar(int $cuentaId, Carbon $fecha, float $contado, ?string $observaciones, ?User $autor): Arqueo
    {
        $cuenta = $this->cuentas->obtenerPorId($cuentaId);

        return $this->arqueos->crear([
            'cuenta_id' => $cuenta->id,
            'fecha' => $fecha->toDateString(),
            'contado' => round($contado, 2),
            'saldo' => $this->movimientos->saldoCuentaEn($cuenta, $fecha),
            'observaciones' => $observaciones,
            'user_id' => $autor?->id,
        ]);
    }

    public function eliminar(int $id): void
    {
        $this->arqueos->eliminar($this->arqueos->obtenerPorId($id));
    }
}
