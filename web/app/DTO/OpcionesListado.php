<?php

namespace App\DTO;

use App\Services\ListadoService;

final readonly class OpcionesListado
{
    /** @param list<string>|null $columnas */
    public function __construct(
        public ?array $columnas = null,
        public bool $unoPorDomicilio = false,
        public bool $soloConEmail = false,
        public bool $soloConTelefono = false,
    ) {}

    /** @param array<string, mixed> $datos */
    public static function desdeArray(array $datos): self
    {
        $columnas = null;
        if (isset($datos['col']) && is_array($datos['col'])) {
            $validas = array_keys(ListadoService::COLUMNAS);
            $columnas = array_values(array_unique(array_filter($datos['col'], fn ($c) => is_string($c) && in_array($c, $validas, true))));
            $columnas = $columnas === [] ? null : $columnas;
        }

        $activo = static fn (string $clave): bool => isset($datos[$clave]) && in_array($datos[$clave], ['1', 1, true, 'on'], true);

        return new self(
            columnas: $columnas,
            unoPorDomicilio: $activo('por_domicilio'),
            soloConEmail: $activo('con_email'),
            soloConTelefono: $activo('con_telefono'),
        );
    }

    /** @return array<string, mixed> */
    public function aQuery(): array
    {
        return array_filter([
            'col' => $this->columnas,
            'por_domicilio' => $this->unoPorDomicilio ? '1' : null,
            'con_email' => $this->soloConEmail ? '1' : null,
            'con_telefono' => $this->soloConTelefono ? '1' : null,
        ], static fn ($valor) => $valor !== null);
    }

    public function activas(): bool
    {
        return $this->columnas !== null || $this->unoPorDomicilio || $this->soloConEmail || $this->soloConTelefono;
    }
}
