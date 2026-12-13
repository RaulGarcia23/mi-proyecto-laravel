<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\MovimientoDaoInterface;
use App\DTO\FiltroMovimientos;
use App\Models\Cuenta;
use App\Models\Movimiento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends EloquentDao<Movimiento>
 */
class MovimientoDao extends EloquentDao implements MovimientoDaoInterface
{
    private const RELACIONES = ['categoria', 'cuenta', 'anioCofrade', 'proveedor'];

    protected function modelo(): string
    {
        return Movimiento::class;
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderByDesc('fecha')->orderByDesc('id');
    }

    public function paginar(FiltroMovimientos $filtro, int $porPagina): LengthAwarePaginator
    {
        $consulta = $this->filtrada($filtro)->with(self::RELACIONES);
        $this->ordenPorDefecto($consulta);

        return $consulta->paginate($porPagina)->withQueryString();
    }

    public function listar(FiltroMovimientos $filtro): Collection
    {
        $consulta = $this->filtrada($filtro)->with(self::RELACIONES);
        $this->ordenPorDefecto($consulta);

        return $consulta->get();
    }

    public function obtenerConDetalle(int $id): Movimiento
    {
        return $this->consulta()->with([...self::RELACIONES, 'autor'])->findOrFail($id);
    }

    public function pendientes(array $ids): Collection
    {
        return $this->consulta()->whereKey($ids)->where('estado', 'pendiente')->get();
    }

    public function entreFechas(Carbon $desde, Carbon $hasta): Collection
    {
        return $this->consulta()
            ->whereDate('fecha', '>=', $desde->toDateString())
            ->whereDate('fecha', '<=', $hasta->toDateString())
            ->get(['id', 'tipo', 'fecha', 'concepto', 'cuenta_id', 'importe']);
    }

    public function buscarRapido(string $texto, int $limite): Collection
    {
        $consulta = $this->filtrada(new FiltroMovimientos(texto: $texto))->with(['categoria']);
        $this->ordenPorDefecto($consulta);

        return $consulta->limit($limite)->get();
    }

    public function totales(FiltroMovimientos $filtro): array
    {
        $fila = $this->filtrada($filtro)
            ->toBase()
            ->selectRaw("SUM(CASE WHEN tipo = 'ingreso' AND estado = 'pagado' THEN importe ELSE 0 END) AS ingresos")
            ->selectRaw("SUM(CASE WHEN tipo = 'gasto' AND estado = 'pagado' THEN importe ELSE 0 END) AS gastos")
            ->selectRaw("SUM(CASE WHEN tipo = 'ingreso' AND estado = 'pendiente' THEN importe ELSE 0 END) AS pendiente_cobro")
            ->selectRaw("SUM(CASE WHEN tipo = 'gasto' AND estado = 'pendiente' THEN importe ELSE 0 END) AS pendiente_pago")
            ->selectRaw("SUM(CASE WHEN tipo = 'gasto' THEN COALESCE(iva_importe, 0) ELSE 0 END) AS iva_soportado")
            ->selectRaw('COUNT(*) AS movimientos')
            ->first();

        return [
            'ingresos' => round((float) ($fila->ingresos ?? 0), 2),
            'gastos' => round((float) ($fila->gastos ?? 0), 2),
            'pendiente_cobro' => round((float) ($fila->pendiente_cobro ?? 0), 2),
            'pendiente_pago' => round((float) ($fila->pendiente_pago ?? 0), 2),
            'iva_soportado' => round((float) ($fila->iva_soportado ?? 0), 2),
            'movimientos' => (int) ($fila->movimientos ?? 0),
        ];
    }

    public function totalesPorCategoriaDeAnio(int $anioId): array
    {
        return $this->consulta()
            ->toBase()
            ->where('anio_cofrade_id', $anioId)
            ->where('estado', 'pagado')
            ->selectRaw('categoria_id, SUM(importe) AS total')
            ->groupBy('categoria_id')
            ->pluck('total', 'categoria_id')
            ->map(fn ($total) => round((float) $total, 2))
            ->all();
    }

    public function totalesPorCategoria(FiltroMovimientos $filtro): array
    {
        return $this->filtrada($filtro)
            ->toBase()
            ->where('movimientos.estado', 'pagado')
            ->join('categorias_movimiento', 'categorias_movimiento.id', '=', 'movimientos.categoria_id')
            ->selectRaw('categorias_movimiento.nombre AS categoria, movimientos.tipo AS tipo, SUM(movimientos.importe) AS total, COUNT(*) AS movimientos')
            ->groupBy('categorias_movimiento.nombre', 'movimientos.tipo')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($f) => [
                'categoria' => (string) $f->categoria,
                'tipo' => (string) $f->tipo,
                'total' => round((float) $f->total, 2),
                'movimientos' => (int) $f->movimientos,
            ])
            ->values()
            ->all();
    }

    public function totalesPorProveedor(FiltroMovimientos $filtro, int $limite): array
    {
        return $this->filtrada($filtro->con(['tipo' => 'gasto']))
            ->toBase()
            ->where('movimientos.estado', 'pagado')
            ->join('proveedores', 'proveedores.id', '=', 'movimientos.proveedor_id')
            ->selectRaw('proveedores.nombre AS proveedor, SUM(movimientos.importe) AS total, COUNT(*) AS movimientos')
            ->groupBy('proveedores.nombre')
            ->orderByDesc('total')
            ->limit($limite)
            ->get()
            ->map(fn ($f) => [
                'proveedor' => (string) $f->proveedor,
                'total' => round((float) $f->total, 2),
                'movimientos' => (int) $f->movimientos,
            ])
            ->values()
            ->all();
    }

    public function totalesPorAnio(): array
    {
        $resultado = [];
        $filas = $this->consulta()
            ->toBase()
            ->where('estado', 'pagado')
            ->selectRaw('anio_cofrade_id, tipo, SUM(importe) AS total')
            ->groupBy('anio_cofrade_id', 'tipo')
            ->get();

        foreach ($filas as $fila) {
            $id = (int) $fila->anio_cofrade_id;
            $resultado[$id] ??= ['ingresos' => 0.0, 'gastos' => 0.0];
            $resultado[$id][$fila->tipo === 'ingreso' ? 'ingresos' : 'gastos'] = round((float) $fila->total, 2);
        }

        return $resultado;
    }

    public function saldoCuentaEn(Cuenta $cuenta, Carbon $fecha): float
    {
        $totales = $this->consulta()
            ->toBase()
            ->where('cuenta_id', $cuenta->id)
            ->where('estado', 'pagado')
            ->whereDate('fecha', '<=', $fecha->toDateString())
            ->selectRaw('tipo, SUM(importe) AS total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        return round((float) $cuenta->saldo_inicial + (float) ($totales['ingreso'] ?? 0) - (float) ($totales['gasto'] ?? 0), 2);
    }

    public function saldosPorCuenta(): array
    {
        $totales = $this->consulta()
            ->toBase()
            ->where('estado', 'pagado')
            ->selectRaw('cuenta_id, tipo, SUM(importe) AS total')
            ->groupBy('cuenta_id', 'tipo')
            ->get()
            ->groupBy('cuenta_id');

        return Cuenta::query()->orderBy('nombre')->get()->map(function (Cuenta $cuenta) use ($totales) {
            $filas = $totales->get($cuenta->id, collect());
            $ingresos = round((float) $filas->where('tipo', 'ingreso')->sum('total'), 2);
            $gastos = round((float) $filas->where('tipo', 'gasto')->sum('total'), 2);

            return [
                'cuenta' => $cuenta,
                'ingresos' => $ingresos,
                'gastos' => $gastos,
                'saldo' => round((float) $cuenta->saldo_inicial + $ingresos - $gastos, 2),
            ];
        })->values()->all();
    }

    public function importesConFecha(FiltroMovimientos $filtro): array
    {
        return $this->filtrada($filtro)
            ->where('estado', 'pagado')
            ->orderBy('fecha')
            ->get(['fecha', 'tipo', 'importe'])
            ->map(fn (Movimiento $m) => [
                'fecha' => $m->fecha,
                'tipo' => $m->tipo,
                'importe' => (float) $m->importe,
            ])
            ->values()
            ->all();
    }

    /** @return Builder<Movimiento> */
    private function filtrada(FiltroMovimientos $filtro): Builder
    {
        $consulta = $this->consulta();

        $consulta
            ->when($filtro->anioCofradeId !== null, fn (Builder $q) => $q->where('movimientos.anio_cofrade_id', $filtro->anioCofradeId))
            ->when($filtro->tipo !== null, fn (Builder $q) => $q->where('movimientos.tipo', $filtro->tipo))
            ->when($filtro->categoriaId !== null, fn (Builder $q) => $q->where('movimientos.categoria_id', $filtro->categoriaId))
            ->when($filtro->cuentaId !== null, fn (Builder $q) => $q->where('movimientos.cuenta_id', $filtro->cuentaId))
            ->when($filtro->proveedorId !== null, fn (Builder $q) => $q->where('movimientos.proveedor_id', $filtro->proveedorId))
            ->when($filtro->estado !== null, fn (Builder $q) => $q->where('movimientos.estado', $filtro->estado))
            ->when($filtro->desde !== null, fn (Builder $q) => $q->whereDate('movimientos.fecha', '>=', $filtro->desde?->toDateString()))
            ->when($filtro->hasta !== null, fn (Builder $q) => $q->whereDate('movimientos.fecha', '<=', $filtro->hasta?->toDateString()))
            ->when($filtro->conFactura === true, fn (Builder $q) => $q->whereNotNull('movimientos.factura_ruta'))
            ->when($filtro->conFactura === false, fn (Builder $q) => $q->whereNull('movimientos.factura_ruta'));

        $texto = trim((string) $filtro->texto);
        if ($texto !== '') {
            $like = '%'.addcslashes($texto, '\\%_').'%';
            $consulta->where(fn (Builder $q) => $q
                ->where('movimientos.concepto', 'like', $like)
                ->orWhere('movimientos.numero_factura', 'like', $like)
                ->orWhere('movimientos.observaciones', 'like', $like));
        }

        return $consulta;
    }
}
