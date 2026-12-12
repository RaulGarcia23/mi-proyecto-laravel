<?php

namespace App\DTO;

final readonly class FiltroHermanos
{
    public const ESTADOS = ['activos' => 'Activos', 'bajas' => 'De baja', 'todos' => 'Todos'];

    public const ORDENES = [
        'alfabetico' => 'Alfabético',
        'numerico' => 'Número de hermano',
        'domicilio' => 'Domicilio',
        'familia' => 'Cabeza de familia',
        'edad' => 'Edad',
    ];

    public function __construct(
        public ?string $texto = null,
        public string $estado = 'activos',
        public ?string $sexo = null,
        public ?int $edadMinima = null,
        public ?int $edadMaxima = null,
        public ?bool $costalero = null,
        public ?int $tronoId = null,
        public ?int $anioAltaId = null,
        public ?int $entidadPagoId = null,
        public string $orden = 'alfabetico',
        public ?int $numeroDesde = null,
        public ?int $numeroHasta = null,
    ) {}

    /** @param array<string, mixed> $datos */
    public static function desdeArray(array $datos): self
    {
        $entero = static fn (string $clave): ?int => isset($datos[$clave]) && $datos[$clave] !== '' && is_numeric($datos[$clave]) ? (int) $datos[$clave] : null;
        $texto = static fn (string $clave): ?string => isset($datos[$clave]) && is_scalar($datos[$clave]) && trim((string) $datos[$clave]) !== '' ? trim((string) $datos[$clave]) : null;

        $estado = $texto('estado') ?? 'activos';
        $orden = $texto('orden') ?? 'alfabetico';
        $sexo = $texto('sexo');
        $costalero = $texto('costalero');

        return new self(
            texto: $texto('q'),
            estado: array_key_exists($estado, self::ESTADOS) ? $estado : 'activos',
            sexo: in_array($sexo, ['H', 'M'], true) ? $sexo : null,
            edadMinima: $entero('edad_min'),
            edadMaxima: $entero('edad_max'),
            costalero: $costalero === null ? null : $costalero === '1',
            tronoId: $entero('trono_id'),
            anioAltaId: $entero('anio_alta_id'),
            entidadPagoId: $entero('entidad_pago_id'),
            orden: array_key_exists($orden, self::ORDENES) ? $orden : 'alfabetico',
            numeroDesde: $entero('num_desde'),
            numeroHasta: $entero('num_hasta'),
        );
    }

    /** @return array<string, string|int> */
    public function aQuery(): array
    {
        return array_filter([
            'q' => $this->texto,
            'estado' => $this->estado,
            'sexo' => $this->sexo,
            'edad_min' => $this->edadMinima,
            'edad_max' => $this->edadMaxima,
            'costalero' => $this->costalero === null ? null : ($this->costalero ? '1' : '0'),
            'trono_id' => $this->tronoId,
            'anio_alta_id' => $this->anioAltaId,
            'entidad_pago_id' => $this->entidadPagoId,
            'orden' => $this->orden,
            'num_desde' => $this->numeroDesde,
            'num_hasta' => $this->numeroHasta,
        ], static fn ($valor) => $valor !== null);
    }

    /** @param array<string, mixed> $cambios */
    public function con(array $cambios): self
    {
        return new self(...array_merge(get_object_vars($this), $cambios));
    }
}
