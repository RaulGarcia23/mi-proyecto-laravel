<?php

namespace Database\Factories;

use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Movimiento;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Movimiento>
 */
class MovimientoFactory extends Factory
{
    protected $model = Movimiento::class;

    public function definition(): array
    {
        return [
            'tipo' => 'gasto',
            'fecha' => fake()->dateTimeBetween('-6 months')->format('Y-m-d'),
            'concepto' => fake()->sentence(3),
            'categoria_id' => fn (array $a) => CategoriaMovimiento::query()->create(['nombre' => 'Cat '.Str::random(8), 'tipo' => $a['tipo']])->id,
            'cuenta_id' => fn () => Cuenta::query()->firstOrCreate(['nombre' => 'Banco'], ['tipo' => 'banco'])->id,
            'anio_cofrade_id' => AnioCofrade::factory(),
            'importe' => fake()->randomFloat(2, 5, 500),
            'estado' => 'pagado',
        ];
    }

    public function ingreso(): static
    {
        return $this->state(fn () => ['tipo' => 'ingreso']);
    }
}
