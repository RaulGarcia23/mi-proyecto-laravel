<?php

namespace App\DTO;

final readonly class Etiqueta
{
    /** @param list<string> $lineas */
    public function __construct(public array $lineas, public int $nombres = 1) {}
}
