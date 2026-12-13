<?php

namespace App\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\MovimientoDaoInterface;
use App\DTO\FiltroMovimientos;
use App\Exceptions\ReglaNegocioException;
use App\Models\Movimiento;
use App\Models\User;
use App\Support\TipoImagen;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TesoreriaService
{
    public const CARPETA_FACTURAS = 'facturas';

    public function __construct(
        private readonly MovimientoDaoInterface $movimientos,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly AnioCofradeService $anios,
        private readonly AlmacenamientoService $almacenamiento,
    ) {}

    /** @return LengthAwarePaginator<int, Movimiento> */
    public function paginar(FiltroMovimientos $filtro): LengthAwarePaginator
    {
        return $this->movimientos->paginar($filtro, (int) config('resucitado.por_pagina', 25));
    }

    /** @return Collection<int, Movimiento> */
    public function listar(FiltroMovimientos $filtro): Collection
    {
        return $this->movimientos->listar($filtro);
    }

    /** @return array{ingresos: float, gastos: float, pendiente_cobro: float, pendiente_pago: float, iva_soportado: float, movimientos: int} */
    public function totales(FiltroMovimientos $filtro): array
    {
        return $this->movimientos->totales($filtro);
    }

    public function obtener(int $id): Movimiento
    {
        return $this->movimientos->obtenerConDetalle($id);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array{con_iva: bool, base_imponible: float|null, iva_porcentaje: float|null, iva_importe: float|null, importe: float}
     */
    public static function calcularImportes(array $datos): array
    {
        if (! empty($datos['con_iva'])) {
            $base = round((float) ($datos['base_imponible'] ?? 0), 2);
            $porcentaje = round((float) ($datos['iva_porcentaje'] ?? 0), 2);
            $iva = round($base * $porcentaje / 100, 2);

            return [
                'con_iva' => true,
                'base_imponible' => $base,
                'iva_porcentaje' => $porcentaje,
                'iva_importe' => $iva,
                'importe' => round($base + $iva, 2),
            ];
        }

        return [
            'con_iva' => false,
            'base_imponible' => null,
            'iva_porcentaje' => null,
            'iva_importe' => null,
            'importe' => round((float) ($datos['importe'] ?? 0), 2),
        ];
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos, ?UploadedFile $factura, ?User $autor): Movimiento
    {
        $datos = $this->preparar($datos);
        $datos['creado_por'] = $autor?->id;

        if ($factura !== null) {
            $datos += $this->guardarFactura($factura, $datos['fecha']);
        }

        try {
            return DB::transaction(fn () => $this->movimientos->crear($datos));
        } catch (\Throwable $e) {
            $this->borrarFactura($datos['factura_ruta'] ?? null);
            throw $e;
        }
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Movimiento $movimiento, array $datos, ?UploadedFile $factura, bool $quitarFactura = false): Movimiento
    {
        $datos = $this->preparar($datos);
        $anterior = $movimiento->factura_ruta;

        if ($factura !== null) {
            $datos = $this->guardarFactura($factura, $datos['fecha']) + $datos;
        } elseif ($quitarFactura) {
            $datos['factura_ruta'] = null;
            $datos['factura_nombre'] = null;
        }

        $this->movimientos->actualizar($movimiento, $datos);

        if (array_key_exists('factura_ruta', $datos) && $anterior !== $datos['factura_ruta']) {
            $this->borrarFactura($anterior);
        }

        return $movimiento;
    }

    public function eliminar(Movimiento $movimiento): void
    {
        $ruta = $movimiento->factura_ruta;
        $this->movimientos->eliminar($movimiento);
        $this->borrarFactura($ruta);
    }

    /** @param list<int> $ids */
    public function marcarPagados(array $ids): int
    {
        $pendientes = $this->movimientos->pendientes($ids);
        if ($pendientes->isEmpty()) {
            throw new ReglaNegocioException('Marca al menos un movimiento pendiente.');
        }

        DB::transaction(fn () => $pendientes->each(fn (Movimiento $m) => $this->movimientos->actualizar($m, ['estado' => 'pagado'])));

        return $pendientes->count();
    }

    public function rutaFactura(Movimiento $movimiento): ?string
    {
        return $this->almacenamiento->existe($movimiento->factura_ruta) ? $movimiento->factura_ruta : null;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function preparar(array $datos): array
    {
        unset($datos['factura'], $datos['quitar_factura']);

        $categoria = $this->categorias->obtenerPorId((int) $datos['categoria_id']);
        if ($categoria->tipo !== $datos['tipo']) {
            $tipo = mb_strtolower(Movimiento::TIPOS[$datos['tipo']] ?? $datos['tipo']);
            throw new ReglaNegocioException("La categoría «{$categoria->nombre}» no es de tipo {$tipo}.");
        }

        $datos['fecha'] = Carbon::parse($datos['fecha'])->startOfDay();
        if (empty($datos['anio_cofrade_id'])) {
            $datos['anio_cofrade_id'] = $this->anios->paraFecha($datos['fecha'])->id;
        }

        if (empty($datos['proveedor_id'])) {
            $datos['proveedor_id'] = null;
        }

        return array_merge($datos, self::calcularImportes($datos));
    }

    /** @return array{factura_ruta: string, factura_nombre: string} */
    private function guardarFactura(UploadedFile $factura, Carbon $fecha): array
    {
        $nombre = Str::slug(pathinfo($factura->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'factura';
        $ruta = $this->almacenamiento->guardar($factura, self::CARPETA_FACTURAS.'/'.$fecha->format('Y'), TipoImagen::Documento);
        $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION) ?: $factura->getClientOriginalExtension());

        return [
            'factura_ruta' => $ruta,
            'factura_nombre' => Str::limit($nombre, 150, '').'.'.$extension,
        ];
    }

    private function borrarFactura(?string $ruta): void
    {
        $this->almacenamiento->borrar($ruta);
    }
}
