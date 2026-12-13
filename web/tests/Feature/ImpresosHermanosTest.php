<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Services\HermanoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImpresosHermanosTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
        $this->entrarComo('tesoreria');
    }

    public function test_solicitud_de_alta_en_blanco_y_rellena(): void
    {
        $hermano = Hermano::factory()->create(['anio_alta_id' => $this->anio->id]);

        $this->get('/hermanos/solicitud')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/hermanos/{$hermano->id}/solicitud")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/hermanos/999999/solicitud')->assertNotFound();
    }

    public function test_fichas_por_rango_de_numero(): void
    {
        foreach ([3, 4, 5, 9] as $numero) {
            Hermano::factory()->create(['numero' => $numero, 'anio_alta_id' => $this->anio->id]);
        }

        $this->get('/hermanos/fichas?desde=3&hasta=5')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/hermanos/fichas?desde=6&hasta=8')->assertSessionHas('error', 'No hay hermanos con número entre 6 y 8.');
        $this->get('/hermanos/fichas?desde=5&hasta=3')->assertSessionHasErrors('hasta');
        $this->get('/hermanos/fichas')->assertSessionHasErrors(['desde', 'hasta']);
    }

    public function test_el_filtro_por_rango_respeta_bajas(): void
    {
        Hermano::factory()->create(['numero' => 1, 'anio_alta_id' => $this->anio->id]);
        $baja = Hermano::factory()->create(['numero' => 2, 'anio_alta_id' => $this->anio->id]);
        $baja->forceFill(['baja' => true])->save();

        $servicio = app(HermanoService::class);

        $this->assertSame([1], $servicio->fichasPorNumero(1, 2, false)->pluck('numero')->all());
        $this->assertSame([1, 2], $servicio->fichasPorNumero(1, 2, true)->pluck('numero')->all());
    }
}
