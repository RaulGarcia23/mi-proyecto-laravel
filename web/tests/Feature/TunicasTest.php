<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Models\PrestamoTunica;
use App\Models\Tunica;
use App\Services\TunicaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TunicasTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
    }

    public function test_alta_en_lote_prestamo_y_devolucion(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 5, 'apellido1' => 'Ortega']);
        $otro = Hermano::factory()->create(['numero' => 6]);
        Hermano::factory()->deBaja()->create(['numero' => 7]);
        $this->entrarComo('secretaria');

        $this->get('/tunicas/nueva')->assertOk()->assertSee('T-0001');
        $this->post('/tunicas', ['cantidad' => 3, 'talla' => 'M', 'tipo' => 'Nazareno'])->assertSessionHas('ok', 'Añadidas 3 túnicas de talla M.');
        $this->post('/tunicas', ['codigo' => '', 'talla' => 'L'])->assertRedirect();
        $this->post('/tunicas', ['codigo' => 't-0001', 'talla' => 'S'])->assertSessionHas('error', 'Ya existe una túnica con el código T-0001.');
        $this->assertSame(['T-0001', 'T-0002', 'T-0003', 'T-0004'], Tunica::query()->orderBy('codigo')->pluck('codigo')->all());

        [$t1, $t2] = Tunica::query()->orderBy('codigo')->get()->all();
        $this->post("/tunicas/{$t1->id}/prestar", ['numero' => 99])->assertSessionHas('error', 'No existe ningún hermano con el número 99.');
        $this->post("/tunicas/{$t1->id}/prestar", ['numero' => 7])->assertSessionHas('error', 'El hermano nº 7 está de baja.');
        $this->post("/tunicas/{$t1->id}/prestar", ['numero' => 5, 'fianza' => 20])->assertSessionHas('ok', "Túnica T-0001 entregada a {$hermano->nombre_completo}.");
        $this->post("/tunicas/{$t2->id}/prestar", ['numero' => 5])->assertSessionHas('error', "{$hermano->nombre_completo} ya tiene la túnica T-0001 sin devolver.");
        $this->post("/tunicas/{$t1->id}/prestar", ['numero' => 6])->assertSessionHas('error', "La túnica T-0001 ya está prestada a {$hermano->nombre_completo}.");

        $prestamo = PrestamoTunica::query()->sole();
        $this->assertSame([$this->anio->id, '20.00', now()->toDateString()], [$prestamo->anio_cofrade_id, $prestamo->fianza, $prestamo->fecha_entrega->toDateString()]);

        $this->get('/tunicas')->assertOk()->assertSee($hermano->nombre_listado);
        $resumen = collect(app(TunicaService::class)->resumen())->keyBy('talla');
        $this->assertSame(['total' => 3, 'prestadas' => 1, 'disponibles' => 2], array_intersect_key($resumen['M'], array_flip(['total', 'prestadas', 'disponibles'])));
        $this->get('/tunicas?prestadas=0')->assertOk()->assertDontSee($hermano->nombre_listado)->assertSee('T-0002');
        $this->get('/tunicas?q=ortega')->assertOk()->assertSee('T-0001')->assertDontSee('T-0002');
        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertSee('T-0001')->assertSee('La tiene');
        $this->get('/tunicas/prestadas')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/tunicas/prestadas?formato=xlsx')->assertOk();

        $this->put("/tunicas/{$t1->id}", ['talla' => 'M', 'estado' => 'baja'])->assertSessionHas('error', 'No se puede dar de baja una túnica que está prestada.');

        $this->post("/tunicas/prestamos/{$prestamo->id}/devolver", ['fecha_devolucion' => now()->subYear()->toDateString()])->assertSessionHas('error', 'La fecha de devolución no puede ser anterior a la de entrega.');
        $this->post("/tunicas/prestamos/{$prestamo->id}/devolver", ['fecha_devolucion' => now()->toDateString(), 'fianza_devuelta' => '0', 'observaciones' => 'Mancha en la capa'])->assertSessionHas('ok', 'Túnica T-0001 devuelta.');
        $this->post("/tunicas/prestamos/{$prestamo->id}/devolver", ['fecha_devolucion' => now()->toDateString()])->assertSessionHas('error', 'Esta túnica ya estaba devuelta.');
        $this->get('/tunicas')->assertOk()->assertSee('pendientes de devolver')->assertSee('20,00');
        $this->post("/tunicas/prestamos/{$prestamo->id}/fianza")->assertSessionHas('ok', 'Fianza devuelta.');
        $this->post("/tunicas/prestamos/{$prestamo->id}/fianza")->assertSessionHas('error', 'No hay fianza pendiente de devolver.');
        $this->get("/tunicas/{$t1->id}")->assertOk()->assertSee('Mancha en la capa');

        $this->post("/tunicas/{$t1->id}/prestar", ['numero' => 6])->assertSessionHas('ok');
        $this->delete("/tunicas/{$t1->id}")->assertSessionHas('error');
        $this->delete("/tunicas/{$t2->id}")->assertRedirect('/tunicas');
        $this->assertSame(3, Tunica::query()->count());
        $this->assertSame($otro->id, PrestamoTunica::query()->whereNull('fecha_devolucion')->value('hermano_id'));
    }

    public function test_aviso_de_tunicas_de_anios_anteriores_y_permisos(): void
    {
        $anterior = AnioCofrade::factory()->create(['anio_inicio' => $this->anio->anio_inicio - 1]);
        $tunica = Tunica::query()->create(['codigo' => 'T-0001', 'talla' => 'S']);
        PrestamoTunica::query()->create(['tunica_id' => $tunica->id, 'hermano_id' => Hermano::factory()->create()->id, 'anio_cofrade_id' => $anterior->id, 'fecha_entrega' => now()->subYear()->toDateString(), 'fianza' => 0]);

        $this->entrarComo('tesoreria');
        $this->get('/gestion')->assertOk()->assertSee('1 túnica de años anteriores sin devolver');
        $this->get('/tunicas')->assertOk()->assertDontSee('Añadir túnicas');
        $this->get("/tunicas/{$tunica->id}")->assertOk()->assertDontSee('Registrar devolución');
        $this->post('/tunicas', ['talla' => 'M'])->assertForbidden();
    }
}
