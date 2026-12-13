<?php

namespace App\DAO\Contracts;

use App\DTO\FiltroMovimientos;
use App\Models\Cuenta;
use App\Models\Movimiento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends DaoInterface<Movimiento>
 */
interface MovimientoDaoInterface extends DaoInterface
{
    /** @return LengthAwarePaginator<int, Movimiento> */
    public function paginar(FiltroMovimientos $filtro, int $porPagina): LengthAwarePaginator;

    /** @return Collection<int, Movimiento> */
    public function listar(FiltroMovimientos $filtro): Collection;

    /** @return Collection<int, Movimiento> */
    public function buscarRapido(string $texto, int $limite): Collection;

    public function obtenerConDetalle(int $id): Movimiento;

    public function saldoCuentaEn(Cuenta $cuenta, Carbon $fecha): float;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Movimiento>
     */
    public function pendientes(array $ids): Collection;

    /** @return Collection<int, Movimiento> */
    public function entreFechas(Carbon $desde, Carbon $hasta): Collection;

    /** @return array{ingresos: float, gastos: float, pendiente_cobro: float, pendiente_pago: float, iva_soportado: float, movimientos: int} */
    public function totales(FiltroMovimientos $filtro): array;

    /** @return list<array{categoria: string, tipo: string, total: float, movimientos: int}> */
    public function totalesPorCategoria(FiltroMovimientos $filtro): array;

    /** @return array<int, float> categoria_id => total cobrado o pagado */
    public function totalesPorCategoriaDeAnio(int $anioId): array;

    /** @return list<array{proveedor: string, total: float, movimientos: int}> */
    public function totalesPorProveedor(FiltroMovimientos $filtro, int $limite): array;

    /** @return array<int, array{ingresos: float, gastos: float}> anio_cofrade_id => totales */
    public function totalesPorAnio(): array;

    /** @return list<array{cuenta: Cuenta, ingresos: float, gastos: float, saldo: float}> */
    public function saldosPorCuenta(): array;

    /** @return list<array{fecha: Carbon, tipo: string, importe: float}> */
    public function importesConFecha(FiltroMovimientos $filtro): array;
}
