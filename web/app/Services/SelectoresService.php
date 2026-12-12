<?php

namespace App\Services;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\CargoDaoInterface;
use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\CausaBajaDaoInterface;
use App\DAO\Contracts\CuentaDaoInterface;
use App\DAO\Contracts\EntidadPagoDaoInterface;
use App\DAO\Contracts\ProveedorDaoInterface;
use App\DAO\Contracts\TronoDaoInterface;
use App\Models\AnioCofrade;
use App\Models\Cargo;
use App\Models\CategoriaMovimiento;
use App\Models\CausaBaja;
use App\Models\Cuenta;
use App\Models\EntidadPago;
use App\Models\Proveedor;
use App\Models\Trono;
use Illuminate\Database\Eloquent\Collection;

class SelectoresService
{
    public function __construct(
        private readonly AnioCofradeDaoInterface $anios,
        private readonly TronoDaoInterface $tronos,
        private readonly CausaBajaDaoInterface $causasBaja,
        private readonly EntidadPagoDaoInterface $entidadesPago,
        private readonly CargoDaoInterface $cargos,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly CuentaDaoInterface $cuentas,
        private readonly ProveedorDaoInterface $proveedores,
    ) {}

    /** @return Collection<int, AnioCofrade> */
    public function anios(): Collection
    {
        return $this->anios->todos();
    }

    /** @return Collection<int, Trono> */
    public function tronos(): Collection
    {
        return $this->tronos->todos();
    }

    /** @return Collection<int, CausaBaja> */
    public function causasBaja(): Collection
    {
        return $this->causasBaja->todos();
    }

    /** @return Collection<int, EntidadPago> */
    public function entidadesPago(): Collection
    {
        return $this->entidadesPago->todos();
    }

    /** @return Collection<int, Cargo> */
    public function cargos(): Collection
    {
        return $this->cargos->todos();
    }

    /** @return Collection<int, Cuenta> */
    public function cuentas(): Collection
    {
        return $this->cuentas->todos();
    }

    /** @return array{anios: Collection<int, AnioCofrade>, tronos: Collection<int, Trono>, entidadesPago: Collection<int, EntidadPago>} */
    public function paraHermano(): array
    {
        return [
            'anios' => $this->anios(),
            'tronos' => $this->tronos(),
            'entidadesPago' => $this->entidadesPago(),
        ];
    }

    /** @return array{anios: Collection<int, AnioCofrade>, categorias: Collection<int, CategoriaMovimiento>, cuentas: Collection<int, Cuenta>, proveedores: Collection<int, Proveedor>} */
    public function paraTesoreria(): array
    {
        return [
            'anios' => $this->anios(),
            'categorias' => $this->categorias->todos(),
            'cuentas' => $this->cuentas->todos(),
            'proveedores' => $this->proveedores->todos(),
        ];
    }
}
