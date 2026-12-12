<?php

namespace App\DAO\Contracts;

use App\Models\Ayuda;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<Ayuda>
 */
interface AyudaDaoInterface extends DaoInterface
{
    /** @return Collection<int, Ayuda> */
    public function deAnio(int $anioId, ?string $tipo = null, ?string $texto = null): Collection;

    /** @return list<string> */
    public function entidades(): array;
}
