<?php

namespace App\DAO\Contracts;

use App\Models\Hermano;
use Illuminate\Database\Eloquent\Collection;

interface DuplicadoDaoInterface
{
    /** @return Collection<int, Hermano> */
    public function candidatos(): Collection;

    /** @return list<string> claves "menorId-mayorId" */
    public function descartados(): array;

    public function descartar(int $idA, int $idB): void;

    /** @return array<string, int> tabla => filas que se mueven */
    public function referencias(Hermano $hermano): array;

    /** @return array<string, int> tabla => filas movidas */
    public function moverReferencias(Hermano $principal, Hermano $secundario): array;
}
