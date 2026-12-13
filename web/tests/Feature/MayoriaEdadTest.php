<?php

namespace Tests\Feature;

use App\Models\Hermano;
use App\Services\CuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MayoriaEdadTest extends TestCase
{
    use RefreshDatabase;

    public function test_hermanos_que_cumplen_la_mayoria_en_el_anio_cofrade(): void
    {
        $anio = $this->anioActualConImporte();
        $inicio = $anio->fechaInicio();
        $cumpleAlEmpezar = Hermano::factory()->create(['numero' => 1, 'fecha_nacimiento' => $inicio->copy()->subYears(18)->toDateString()]);
        $cumpleAlFinal = Hermano::factory()->create(['numero' => 2, 'fecha_nacimiento' => $anio->fechaFin()->subYears(18)->toDateString()]);
        Hermano::factory()->create(['numero' => 3, 'fecha_nacimiento' => $inicio->copy()->subYears(18)->subDay()->toDateString()]);
        Hermano::factory()->create(['numero' => 4, 'fecha_nacimiento' => $anio->fechaFin()->subYears(18)->addDay()->toDateString()]);
        Hermano::factory()->deBaja()->create(['numero' => 5, 'fecha_nacimiento' => $inicio->copy()->subYears(18)->addMonth()->toDateString()]);

        $lista = app(CuotaService::class)->cumplenMayoria($anio);

        $this->assertSame([$cumpleAlEmpezar->id, $cumpleAlFinal->id], $lista->map(fn (array $f) => $f['hermano']->id)->all());
        $this->assertSame($inicio->toDateString(), $lista->first()['fecha']->toDateString());

        $this->entrarComo('tesoreria');
        $this->get('/gestion')->assertOk()->assertSee('2 hermanos cumplen');
        $this->get('/cuotas')->assertOk()->assertSee($cumpleAlFinal->nombre_listado);
        $this->get('/cuotas/mayoria')->assertOk();
    }

    public function test_al_poner_iban_se_fecha_la_orden_de_domiciliacion(): void
    {
        $anio = $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['anio_alta_id' => $anio->id]);
        $this->entrarComo('secretaria');

        $datos = $hermano->only(['numero', 'nombre', 'apellido1', 'apellido2', 'sexo', 'domicilio', 'localidad', 'provincia', 'anio_alta_id']) + [
            'fecha_nacimiento' => '1980-01-01',
            'iban' => CobroCuotasTest::IBAN,
            'fecha_mandato' => '',
            'titular_nombre' => 'Padre del hermano',
        ];

        $this->put("/hermanos/{$hermano->id}", $datos)->assertSessionHas('ok');
        $hermano->refresh();
        $this->assertSame(now()->toDateString(), $hermano->fecha_mandato?->toDateString());
        $this->assertSame('Padre del hermano', $hermano->titular_nombre);

        $this->put("/hermanos/{$hermano->id}", ['fecha_mandato' => '2019-03-01'] + $datos)->assertSessionHas('ok');
        $this->assertSame('2019-03-01', $hermano->fresh()?->fecha_mandato?->toDateString());
    }
}
