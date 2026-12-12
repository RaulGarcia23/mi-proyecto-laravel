<?php

namespace App\DTO;

use App\Models\ReciboCuota;

final readonly class FiltroRecibos
{
    public function __construct(
        public ?int $anioCofradeId = null,
        public ?string $estado = null,
        public ?string $formaPago = null,
        public ?string $texto = null,
        public ?int $remesaId = null,
    ) {}

    /** @param array<string, mixed> $datos */
    public static function desdeArray(array $datos, ?int $anioCofradeId): self
    {
        $texto = static fn (string $clave): ?string => isset($datos[$clave]) && is_scalar($datos[$clave]) && trim((string) $datos[$clave]) !== '' ? trim((string) $datos[$clave]) : null;
        $estado = $texto('estado');
        $forma = $texto('forma_pago');

        return new self(
            anioCofradeId: $anioCofradeId,
            estado: array_key_exists((string) $estado, ReciboCuota::ESTADOS) ? $estado : null,
            formaPago: array_key_exists((string) $forma, ReciboCuota::FORMAS_PAGO) ? $forma : null,
            texto: $texto('q'),
        );
    }

    /** @return array<string, string|int> */
    public function aQuery(): array
    {
        return array_filter([
            'anio_cofrade_id' => $this->anioCofradeId,
            'estado' => $this->estado,
            'forma_pago' => $this->formaPago,
            'q' => $this->texto,
        ], static fn ($valor) => $valor !== null);
    }
}
