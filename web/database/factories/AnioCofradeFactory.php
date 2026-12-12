<?php

namespace Database\Factories;

use App\Models\AnioCofrade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnioCofrade>
 */
class AnioCofradeFactory extends Factory
{
    protected $model = AnioCofrade::class;

    public function definition(): array
    {
        return [
            'anio_inicio' => fake()->unique()->numberBetween(1900, 1999),
            'actual' => false,
        ];
    }

    public function actual(): static
    {
        return $this->state(fn () => ['actual' => true]);
    }
}
