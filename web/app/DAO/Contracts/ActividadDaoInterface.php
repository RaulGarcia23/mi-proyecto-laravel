<?php

namespace App\DAO\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

interface ActividadDaoInterface
{
    /** @return Collection<int, Activity> */
    public function deSujeto(Model $sujeto, int $limite = 50): Collection;

    /** @return Collection<int, Activity> */
    public function deRegistro(string $nombre, int $limite = 10): Collection;

    public function borrarDeSujeto(Model $sujeto): int;

    /**
     * @param  array{modulo?: ?string, usuario?: ?int, desde?: ?string, hasta?: ?string, texto?: ?string}  $filtro
     * @return LengthAwarePaginator<int, Activity>
     */
    public function paginar(array $filtro, int $porPagina): LengthAwarePaginator;

    /** @return list<string> */
    public function modulos(): array;
}
