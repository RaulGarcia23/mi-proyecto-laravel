<?php

namespace Tests;

use App\Models\AnioCofrade;
use App\Models\ImporteCuota;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected bool $seed = true;

    protected string $seeder = RolesPermisosSeeder::class;

    protected function usuarioConRol(string $rol = 'admin'): User
    {
        $usuario = User::factory()->create();
        $usuario->assignRole($rol);

        return $usuario;
    }

    protected function entrarComo(string $rol = 'admin'): User
    {
        $usuario = $this->usuarioConRol($rol);
        $this->actingAs($usuario, 'web');

        return $usuario;
    }

    protected function anioActualConImporte(float $mayor = 12, float $menor = 6, int $edadMayoria = 18): AnioCofrade
    {
        $anio = AnioCofrade::factory()->actual()->create(['anio_inicio' => (int) now()->format('Y')]);
        ImporteCuota::query()->create([
            'anio_cofrade_id' => $anio->id,
            'importe_mayor' => $mayor,
            'importe_menor' => $menor,
            'edad_mayoria' => $edadMayoria,
        ]);

        return $anio;
    }
}
