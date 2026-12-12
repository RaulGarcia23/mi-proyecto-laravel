<?php

namespace App\DTO;

final class ResultadoImportacion
{
    /** @var array<string, int> */
    public array $totales = [];

    /** @var list<string> */
    public array $avisos = [];

    public function sumar(string $tabla, int $cantidad = 1): void
    {
        $this->totales[$tabla] = ($this->totales[$tabla] ?? 0) + $cantidad;
    }

    public function avisar(string $mensaje): void
    {
        $this->avisos[] = $mensaje;
    }
}
