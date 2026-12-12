<?php

namespace App\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\VentaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VentaService
{
    public function __construct(
        private readonly VentaDaoInterface $ventas,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly TesoreriaService $tesoreria,
        private readonly AnioCofradeService $anios,
    ) {}

    /** @return Collection<int, Producto> */
    public function productos(bool $soloActivos = false): Collection
    {
        return $this->ventas->productos($soloActivos);
    }

    public function producto(int $id): Producto
    {
        return $this->ventas->producto($id);
    }

    /** @param array<string, mixed> $datos */
    public function guardarProducto(?Producto $producto, array $datos): Producto
    {
        $nombre = trim((string) $datos['nombre']);
        if ($this->ventas->existeProducto($nombre, $producto?->id)) {
            throw new ReglaNegocioException("Ya existe el producto «{$nombre}».");
        }

        $datos = [
            'nombre' => $nombre,
            'precio' => round((float) $datos['precio'], 2),
            'activo' => (bool) ($datos['activo'] ?? true),
        ] + ($producto === null ? ['stock' => (int) ($datos['stock'] ?? 0)] : []);

        return $producto === null ? $this->ventas->crearProducto($datos) : $this->ventas->actualizarProducto($producto, $datos);
    }

    public function reponer(Producto $producto, int $cantidad): Producto
    {
        if ($cantidad === 0) {
            throw new ReglaNegocioException('Indica cuántas unidades entran o salen.');
        }
        if ($producto->stock + $cantidad < 0) {
            throw new ReglaNegocioException("Solo quedan {$producto->stock} unidades de «{$producto->nombre}».");
        }

        return $this->ventas->moverStock($producto, $cantidad);
    }

    /** @param array{cantidad: int, precio?: mixed, comprador?: ?string, fecha?: ?string} $datos */
    public function vender(Producto $producto, array $datos): Venta
    {
        $cantidad = (int) $datos['cantidad'];
        if (! $producto->activo) {
            throw new ReglaNegocioException("«{$producto->nombre}» no está a la venta.");
        }
        if ($cantidad > $producto->stock) {
            throw new ReglaNegocioException("Solo quedan {$producto->stock} unidades de «{$producto->nombre}».");
        }

        $precio = isset($datos['precio']) && $datos['precio'] !== '' ? round((float) $datos['precio'], 2) : (float) $producto->precio;
        $fecha = empty($datos['fecha']) ? Carbon::today() : Carbon::parse($datos['fecha']);

        return DB::transaction(function () use ($producto, $cantidad, $precio, $fecha, $datos) {
            $this->ventas->moverStock($producto, -$cantidad);

            return $this->ventas->crear([
                'fecha' => $fecha->toDateString(),
                'anio_cofrade_id' => $this->anios->paraFecha($fecha)->id,
                'producto_id' => $producto->id,
                'cantidad' => $cantidad,
                'precio' => $precio,
                'importe' => round($precio * $cantidad, 2),
                'comprador' => isset($datos['comprador']) && trim((string) $datos['comprador']) !== '' ? trim((string) $datos['comprador']) : null,
            ]);
        });
    }

    public function venta(int $id): Venta
    {
        return $this->ventas->obtenerPorId($id);
    }

    public function anular(Venta $venta): void
    {
        if ($venta->movimiento_id !== null) {
            throw new ReglaNegocioException('Esta venta ya está pasada a tesorería y no se puede anular.');
        }

        DB::transaction(function () use ($venta) {
            $this->ventas->moverStock($this->ventas->producto($venta->producto_id), $venta->cantidad);
            $this->ventas->eliminar($venta);
        });
    }

    /** @return Collection<int, Venta> */
    public function deAnio(AnioCofrade $anio): Collection
    {
        return $this->ventas->deAnio($anio->id);
    }

    /**
     * @param  Collection<int, Venta>  $ventas
     * @return array{total: float, unidades: int, sin_liquidar: float, por_producto: list<array{producto: string, unidades: int, importe: float}>}
     */
    public function resumen(Collection $ventas): array
    {
        return [
            'total' => round((float) $ventas->sum(fn (Venta $v) => (float) $v->importe), 2),
            'unidades' => (int) $ventas->sum('cantidad'),
            'sin_liquidar' => round((float) $ventas->whereNull('movimiento_id')->sum(fn (Venta $v) => (float) $v->importe), 2),
            'por_producto' => $ventas->groupBy('producto_id')
                ->map(fn ($grupo) => [
                    'producto' => $grupo->first()->producto->nombre,
                    'unidades' => (int) $grupo->sum('cantidad'),
                    'importe' => round((float) $grupo->sum(fn (Venta $v) => (float) $v->importe), 2),
                ])
                ->sortByDesc('importe')
                ->values()
                ->all(),
        ];
    }

    public function liquidar(AnioCofrade $anio, int $cuentaId, ?User $autor): float
    {
        $pendientes = $this->ventas->sinLiquidar($anio->id);
        $total = round((float) $pendientes->sum(fn (Venta $v) => (float) $v->importe), 2);
        if ($total <= 0) {
            throw new ReglaNegocioException('No hay ventas pendientes de pasar a tesorería.');
        }

        $categoria = $this->categorias->buscarPorNombre('Ventas') ?? $this->categorias->buscarPorNombre('Recuerdos');
        $categoria = $categoria instanceof CategoriaMovimiento && $categoria->tipo === 'ingreso' ? $categoria : $this->categorias->deTipo('ingreso')->first();
        if ($categoria === null) {
            throw new ReglaNegocioException('No hay categorías de ingreso en tesorería.');
        }

        DB::transaction(function () use ($pendientes, $total, $anio, $cuentaId, $autor, $categoria) {
            $movimiento = $this->tesoreria->crear([
                'tipo' => 'ingreso',
                'fecha' => Carbon::today()->toDateString(),
                'concepto' => "Venta de recuerdos {$anio->nombre}",
                'categoria_id' => $categoria->id,
                'cuenta_id' => $cuentaId,
                'anio_cofrade_id' => $anio->id,
                'importe' => $total,
                'estado' => 'pagado',
                'con_iva' => false,
            ], null, $autor);
            $this->ventas->asignarMovimiento($pendientes->modelKeys(), $movimiento->id);
        });

        return $total;
    }
}
