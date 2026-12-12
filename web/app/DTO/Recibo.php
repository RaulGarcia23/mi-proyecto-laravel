<?php

namespace App\DTO;

use App\Models\AnioCofrade;
use App\Models\Hermano;

final readonly class Recibo
{
    public function __construct(
        public Hermano $hermano,
        public AnioCofrade $anio,
        public float $importe,
        public bool $mayorDeEdad,
    ) {}

    public function numero(): string
    {
        return $this->anio->anio_inicio.'-'.str_pad((string) $this->hermano->numero, 5, '0', STR_PAD_LEFT);
    }
}
