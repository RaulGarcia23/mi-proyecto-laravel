<?php

namespace App\DTO;

use App\Models\Movimiento;
use Illuminate\Support\Carbon;
use Throwable;

final readonly class FiltroMovimientos
{
    public function __construct(
        public ?int $anioCofradeId = null,
        public ?string $tipo = null,
        public ?int $categoriaId = null,
        public ?int $cuentaId = null,
        public ?int $proveedorId = null,
        public ?string $estado = null,
        public ?Carbon $desde = null,
        public ?Carbon $hasta = null,
        public ?string $texto = null,
        public ?bool $conFactura = null,
    ) {}

    /** @param array<string, mixed> $datos */
    public static function desdeArray(array $datos): self
    {
        $entero = static fn (string $clave): ?int => isset($datos[$clave]) && is_numeric($datos[$clave]) ? (int) $datos[$clave] : null;
        $texto = static fn (string $clave): ?string => isset($datos[$clave]) && is_scalar($datos[$clave]) && trim((string) $datos[$clave]) !== '' ? trim((string) $datos[$clave]) : null;
        $fecha = static function (string $clave) use ($texto): ?Carbon {
            $valor = $texto($clave);
            if ($valor === null) {
                return null;
            }
            try {
                return Carbon::createFromFormat('!Y-m-d', $valor) ?: null;
            } catch (Throwable) {
                return null;
            }
        };

        $tipo = $texto('tipo');
        $estado = $texto('estado');
        $conFactura = $texto('con_factura');

        return new self(
            anioCofradeId: $entero('anio_cofrade_id'),
            tipo: array_key_exists((string) $tipo, Movimiento::TIPOS) ? $tipo : null,
            categoriaId: $entero('categoria_id'),
            cuentaId: $entero('cuenta_id'),
            proveedorId: $entero('proveedor_id'),
            estado: array_key_exists((string) $estado, Movimiento::ESTADOS) ? $estado : null,
            desde: $fecha('desde'),
            hasta: $fecha('hasta'),
            texto: $texto('q'),
            conFactura: $conFactura === null ? null : $conFactura === '1',
        );
    }

    /** @return array<string, string|int> */
    public function aQuery(): array
    {
        return array_filter([
            'anio_cofrade_id' => $this->anioCofradeId,
            'tipo' => $this->tipo,
            'categoria_id' => $this->categoriaId,
            'cuenta_id' => $this->cuentaId,
            'proveedor_id' => $this->proveedorId,
            'estado' => $this->estado,
            'desde' => $this->desde?->toDateString(),
            'hasta' => $this->hasta?->toDateString(),
            'q' => $this->texto,
            'con_factura' => $this->conFactura === null ? null : ($this->conFactura ? '1' : '0'),
        ], static fn ($valor) => $valor !== null);
    }

    /** @param array<string, mixed> $cambios */
    public function con(array $cambios): self
    {
        return new self(...array_merge(get_object_vars($this), $cambios));
    }
}
