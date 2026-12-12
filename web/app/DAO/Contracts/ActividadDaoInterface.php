<?php

namespace App\DAO\Contracts;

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
}
