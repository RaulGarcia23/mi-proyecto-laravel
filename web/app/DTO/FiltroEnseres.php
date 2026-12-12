<?php

namespace App\DTO;

use App\Models\Enser;

final readonly class FiltroEnseres
{
    public function __construct(
        public ?string $texto = null,
        public ?string $categoria = null,
        public ?string $estado = null,
        public bool $soloPrestados = false,
    ) {}

    /** @param array<string, mixed> $datos */
    public static function desdeArray(array $datos): self
    {
        $texto = static fn (string $clave): ?string => isset($datos[$clave]) && is_scalar($datos[$clave]) && trim((string) $datos[$clave]) !== '' ? trim((string) $datos[$clave]) : null;
        $estado = $texto('estado');

        return new self(
            texto: $texto('q'),
            categoria: $texto('categoria'),
            estado: array_key_exists((string) $estado, Enser::ESTADOS) ? $estado : null,
            soloPrestados: ($datos['prestados'] ?? null) === '1',
        );
    }

    /** @return array<string, string> */
    public function aQuery(): array
    {
        return array_filter([
            'q' => $this->texto,
            'categoria' => $this->categoria,
            'estado' => $this->estado,
            'prestados' => $this->soloPrestados ? '1' : null,
        ], static fn ($valor) => $valor !== null);
    }
}
