<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\AjusteDaoInterface;
use App\Models\Ajuste;
use Illuminate\Support\Facades\DB;

class AjusteDao implements AjusteDaoInterface
{
    public function valores(): array
    {
        return Ajuste::query()->pluck('valor', 'clave')->map(fn ($v) => $v === null ? null : (string) $v)->all();
    }

    public function guardar(array $valores): void
    {
        DB::transaction(function () use ($valores) {
            foreach ($valores as $clave => $valor) {
                Ajuste::query()->updateOrCreate(['clave' => $clave], ['valor' => $valor]);
            }
        });
    }
}
