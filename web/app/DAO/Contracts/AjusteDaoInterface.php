<?php

namespace App\DAO\Contracts;

interface AjusteDaoInterface
{
    /** @return array<string, string|null> */
    public function valores(): array;

    /** @param array<string, string|null> $valores */
    public function guardar(array $valores): void;
}
