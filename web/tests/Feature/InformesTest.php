<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\EntidadPago;
use App\Models\Hermano;
use App\Services\ListadoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InformesTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte(12, 6);
        $banco = EntidadPago::query()->create(['nombre' => 'Unicaja', 'localidad' => 'Alcalá']);
        Hermano::factory()->create(['numero' => 1, 'nombre' => 'Mayor', 'cabeza_familia' => 'FAMILIA UNO', 'entidad_pago_id' => $banco->id, 'anio_alta_id' => $this->anio->id])->forceFill(['fecha_nacimiento' => '1980-01-01'])->save();
        Hermano::factory()->create(['numero' => 2, 'nombre' => 'Menor', 'cabeza_familia' => 'FAMILIA UNO', 'entidad_pago_id' => $banco->id, 'anio_alta_id' => $this->anio->id])->forceFill(['fecha_nacimiento' => now()->subYears(10)->toDateString()])->save();
        Hermano::factory()->create(['numero' => 3, 'nombre' => 'Baja', 'anio_alta_id' => $this->anio->id])->forceFill(['baja' => true])->save();
        $this->entrarComo('secretaria');
    }

    public function test_todos_los_listados_se_muestran(): void
    {
        foreach (array_keys(ListadoService::TIPOS) as $tipo) {
            $this->get("/listados/{$tipo}")->assertOk();
        }

        $this->get('/listados/inexistente')->assertNotFound();
    }

    public function test_listado_de_bajas_y_activos(): void
    {
        $this->get('/listados/alfabetico')->assertSee('Mayor')->assertDontSee('Baja,');
        $this->get('/listados/bajas')->assertSee('Baja')->assertDontSee('Mayor');
    }

    public function test_listado_por_familias_agrupa(): void
    {
        $this->get('/listados/familias')->assertSeeInOrder(['FAMILIA UNO', 'Mayor'])->assertSeeInOrder(['FAMILIA UNO', 'Menor']);
    }

    public function test_exportacion_pdf_y_excel(): void
    {
        $this->get('/listados/alfabetico?formato=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $excel = $this->get('/listados/numerico?formato=xlsx')->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excel->headers->get('content-type'));
        $this->assertStringContainsString('.xlsx', (string) $excel->headers->get('content-disposition'));
    }

    public function test_etiquetas(): void
    {
        $this->get('/etiquetas')->assertOk();
        $this->get('/etiquetas/pdf?modo=hermano')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/etiquetas/pdf?modo=familia&columnas=2&filas=5&saltar=3')->assertOk();
        $this->get('/etiquetas/pdf?modo=familia_nombres')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/etiquetas/pdf?modo=familia_sin_nombre')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/etiquetas/pdf?modo=otro')->assertSessionHasErrors('modo');
        $this->get('/etiquetas/pdf?modo=hermano&columnas=9')->assertSessionHasErrors('columnas');
    }

    public function test_cuotas_resumen_y_recibos(): void
    {
        $this->entrarComo('tesoreria');
        $this->get('/cuotas')->assertOk()->assertSee('Unicaja (Alcalá)')->assertSee('18,00 €')->assertSee('Recibos por hoja');
        $this->get('/cuotas/recibos')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/cuotas/recibos?por_hoja=1')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/cuotas/recibos?por_hoja=4')->assertSessionHasErrors('por_hoja');
        $this->get('/cuotas/recibos?formato=xlsx')->assertOk();
        $this->get('/cuotas/resumen')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/cuotas/resumen?formato=xlsx')->assertOk();
        $this->get('/cuotas/familias')->assertOk()->assertSee('FAMILIA UNO')->assertSee('18,00 €');
        $this->get('/cuotas/familias?formato=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_recibos_sin_importe_muestran_error(): void
    {
        $sinImporte = AnioCofrade::factory()->create(['anio_inicio' => 1990]);
        $this->entrarComo('tesoreria');
        $this->from('/cuotas')->get("/cuotas/recibos?anio_cofrade_id={$sinImporte->id}")
            ->assertRedirect('/cuotas')
            ->assertSessionHas('error');
    }

    public function test_dashboard(): void
    {
        $this->get('/gestion')->assertOk()->assertSee('Hermanos activos')->assertSee('Altas por año cofrade')->assertDontSee('Recaudación prevista');

        $this->entrarComo('tesoreria');
        $this->get('/gestion')->assertOk()->assertSee('Hermanos activos')->assertSee('18,00 €')->assertDontSee('Altas por año cofrade');

        $this->entrarComo('consulta');
        $this->get('/gestion')->assertOk()->assertSee('Próximos actos')->assertSee('Costaleros')
            ->assertDontSee('Pendiente')->assertDontSee('Recaudación prevista')->assertDontSee('Altas por año cofrade')->assertDontSee('Accesos rápidos');
    }
}
