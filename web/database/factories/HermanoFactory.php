<?php

namespace Database\Factories;

use App\Models\AnioCofrade;
use App\Models\Hermano;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hermano>
 */
class HermanoFactory extends Factory
{
    protected $model = Hermano::class;

    public function definition(): array
    {
        $sexo = fake()->randomElement(['H', 'M']);

        return [
            'numero' => fake()->unique()->numberBetween(1, 99999),
            'nombre' => $sexo === 'H' ? fake()->firstNameMale() : fake()->firstNameFemale(),
            'apellido1' => fake()->lastName(),
            'apellido2' => fake()->lastName(),
            'dni' => null,
            'sexo' => $sexo,
            'fecha_nacimiento' => fake()->dateTimeBetween('-80 years', '-1 year')->format('Y-m-d'),
            'email' => fake()->optional()->safeEmail(),
            'telefono' => fake()->numerify('6########'),
            'domicilio' => fake()->streetAddress(),
            'codigo_postal' => '23680',
            'localidad' => 'Alcalá la Real',
            'provincia' => 'Jaén',
            'cabeza_familia' => null,
            'costalero' => false,
            'anio_alta_id' => AnioCofrade::factory(),
        ];
    }

    public function edad(int $anios): static
    {
        return $this->state(fn () => ['fecha_nacimiento' => now()->subYears($anios)->subDays(10)->toDateString()]);
    }

    public function deBaja(): static
    {
        return $this->afterCreating(function (Hermano $hermano) {
            $hermano->forceFill(['baja' => true, 'fecha_baja' => now()->toDateString()])->save();
        });
    }
}
