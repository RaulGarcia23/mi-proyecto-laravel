<?php

namespace App\DAO\Contracts;

use App\Models\Donativo;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<Donativo>
 */
interface DonativoDaoInterface extends DaoInterface
{
    /** @return Collection<int, Donativo> */
    public function deAnio(int $anioId, ?string $tipo = null, ?string $texto = null): Collection;

    /** @return Collection<int, Donativo> */
    public function deHermano(int $hermanoId): Collection;

    /** @return list<string> */
    public function destinos(): array;
}
