<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\CausaBaja;
use App\Models\Hermano;
use App\Services\EstadisticasHermanosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstadisticasHermanosTest extends TestCase
{
    use RefreshDatabase;

    public function test_altas_bajas_y_censo_por_anio_cofrade(): void
    {
        $actual = $this->anioActualConImporte();
        $hace2 = AnioCofrade::factory()->create(['anio_inicio' => $actual->anio_inicio - 2]);
        $hace1 = AnioCofrade::factory()->create(['anio_inicio' => $actual->anio_inicio - 1]);
        $causa = CausaBaja::query()->create(['nombre' => 'Voluntaria']);

        Hermano::factory()->create(['anio_alta_id' => $hace2->id, 'sexo' => 'H', 'fecha_alta' => null, 'fecha_nacimiento' => ($hace2->anio_inicio - 24).'-09-01']);
        $this->baja(Hermano::factory()->create(['anio_alta_id' => $hace2->id, 'sexo' => 'M', 'fecha_nacimiento' => null]), ($hace1->anio_inicio).'-10-15', $causa);
        Hermano::factory()->create(['anio_alta_id' => $hace1->id, 'sexo' => 'M']);
        Hermano::factory()->create(['anio_alta_id' => $actual->id, 'sexo' => 'H']);
        $this->baja(Hermano::factory()->create(['anio_alta_id' => $actual->id, 'sexo' => 'H']), ($actual->anio_inicio + 1).'-01-10', $causa);

        $resumen = app(EstadisticasHermanosService::class)->resumen();
        [$primero, $segundo, $tercero] = $resumen['anios'];

        $this->assertCount(3, $resumen['anios']);
        $this->assertSame($hace2->nombre, $primero['nombre']);
        $this->assertSame([2, 1, 1, 0, 2, null], [$primero['altas'], $primero['altas_hombres'], $primero['altas_mujeres'], $primero['bajas'], $primero['censo'], $primero['variacion']]);
        $this->assertSame(24.0, $primero['edad_media_alta']);
        $this->assertSame([1, 1, 0, 2, 0.0, 50.0], [$segundo['altas'], $segundo['bajas'], $segundo['saldo'], $segundo['censo'], $segundo['variacion'], $segundo['tasa_bajas']]);
        $this->assertSame([2, 1, 1, 3, 50.0], [$tercero['altas'], $tercero['bajas'], $tercero['saldo'], $tercero['censo'], $tercero['variacion']]);
        $this->assertSame(['Voluntaria' => 2], $resumen['bajasPorCausa']);
        $this->assertSame(3, $resumen['antiguedad']['Menos de 5 años']);
        $this->assertSame([true, false, false], array_column($resumen['anios'], 'inicial'));

        $this->entrarComo('secretaria');
        $this->get('/estadisticas')->assertOk()->assertSee('Censo inicial');
        $this->get('/gestion')->assertOk()->assertSee('Sin contar '.$hace2->nombre.', el censo inicial (2 hermanos)');
    }

    public function test_pagina_y_excel(): void
    {
        $this->anioActualConImporte();
        $this->entrarComo('secretaria');

        $this->get('/estadisticas')->assertOk()->assertSee('Evolución del censo');
        $this->get('/estadisticas/exportar')->assertOk();
    }

    private function baja(Hermano $hermano, string $fecha, CausaBaja $causa): void
    {
        $hermano->forceFill(['baja' => true, 'fecha_baja' => $fecha, 'causa_baja_id' => $causa->id])->save();
    }
}
