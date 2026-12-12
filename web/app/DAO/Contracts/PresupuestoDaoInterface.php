<?php

namespace App\DAO\Contracts;

interface PresupuestoDaoInterface
{
    /** @return array<int, float> categoria_id => importe */
    public function deAnio(int $anioId): array;

    /** @param array<int, float> $importes categoria_id => importe */
    public function guardar(int $anioId, array $importes): void;
}
