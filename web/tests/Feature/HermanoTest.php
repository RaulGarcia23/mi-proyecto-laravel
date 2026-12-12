<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\CausaBaja;
use App\Models\Hermano;
use App\Models\Trono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class HermanoTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
        $this->entrarComo('secretaria');
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Ana',
            'apellido1' => 'Ruiz',
            'apellido2' => 'Sol',
            'dni' => '12345678z',
            'sexo' => 'M',
            'fecha_nacimiento' => '1990-05-10',
            'email' => 'ana@example.com',
            'telefono' => '600 000 000',
            'domicilio' => 'C/ Real 1',
            'codigo_postal' => '23680',
            'localidad' => 'Alcalá la Real',
            'provincia' => 'Jaén',
            'iban' => 'ES91 2100 0418 4502 0005 1332',
            'costalero' => '0',
            'anio_alta_id' => $this->anio->id,
        ];
    }

    public function test_listado_y_busqueda(): void
    {
        Hermano::factory()->create(['numero' => 5, 'nombre' => 'Bartolomé', 'anio_alta_id' => $this->anio->id]);
        Hermano::factory()->create(['numero' => 6, 'nombre' => 'Casimiro', 'anio_alta_id' => $this->anio->id]);

        $this->get('/hermanos?q=bartolo')->assertOk()->assertSee('Bartolomé')->assertDontSee('Casimiro');
    }

    public function test_alta_con_numero_automatico(): void
    {
        Hermano::factory()->create(['numero' => 41, 'anio_alta_id' => $this->anio->id]);

        $respuesta = $this->post('/hermanos', $this->datos());

        $hermano = Hermano::query()->where('numero', 42)->firstOrFail();
        $respuesta->assertRedirect(route('hermanos.show', $hermano->id))->assertSessionHas('ok');
        $this->assertSame('12345678Z', $hermano->dni);
        $this->assertSame('ES9121000418450200051332', $hermano->iban);
        $this->assertFalse($hermano->baja);
    }

    public function test_el_alta_queda_registrada_en_el_historial(): void
    {
        $this->post('/hermanos', $this->datos());

        $actividad = Activity::query()->sole();
        $this->assertSame('created', $actividad->event);
        $this->assertSame(auth()->id(), $actividad->causer_id);
    }

    public function test_validacion_del_alta(): void
    {
        Hermano::factory()->create(['numero' => 7, 'anio_alta_id' => $this->anio->id]);

        $this->post('/hermanos', $this->datos([
            'numero' => 7,
            'nombre' => '',
            'dni' => '12345678A',
            'iban' => 'ES0000000000000000000000',
            'fecha_nacimiento' => now()->addDay()->toDateString(),
            'codigo_postal' => '123',
            'costalero' => '1',
            'sexo' => 'X',
        ]))->assertSessionHasErrors(['numero', 'nombre', 'dni', 'iban', 'fecha_nacimiento', 'codigo_postal', 'trono_id', 'sexo']);

        $this->assertSame(1, Hermano::query()->count());
    }

    public function test_costalero_con_trono(): void
    {
        $trono = Trono::query()->create(['nombre' => 'Misterio']);

        $this->post('/hermanos', $this->datos(['costalero' => '1', 'trono_id' => $trono->id]))->assertSessionHasNoErrors();

        $this->assertSame($trono->id, Hermano::query()->sole()->trono_id);
    }

    public function test_ver_ficha_y_pdf(): void
    {
        $hermano = Hermano::factory()->create(['anio_alta_id' => $this->anio->id, 'iban' => 'ES9121000418450200051332']);

        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertSee($hermano->nombre_completo)->assertSee('ES91 2100 0418 4502 0005 1332');
        $this->get("/hermanos/{$hermano->id}/ficha")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/hermanos/999999')->assertNotFound();
    }

    public function test_modificar(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 3, 'anio_alta_id' => $this->anio->id]);

        $this->put("/hermanos/{$hermano->id}", $this->datos(['numero' => 3, 'nombre' => 'Modificada']))
            ->assertRedirect(route('hermanos.show', $hermano->id));

        $this->assertSame('Modificada', $hermano->fresh()->nombre);
        $this->assertSame('updated', Activity::query()->where('event', 'updated')->sole()->event);
    }

    public function test_baja_y_reactivacion(): void
    {
        $hermano = Hermano::factory()->create(['anio_alta_id' => $this->anio->id]);
        $causa = CausaBaja::query()->create(['nombre' => 'Voluntaria']);

        $this->post("/hermanos/{$hermano->id}/baja", ['fecha_baja' => '2026-01-10', 'causa_baja_id' => $causa->id])
            ->assertSessionHas('ok');
        $this->assertTrue($hermano->fresh()->baja);
        $this->assertSame($causa->id, $hermano->fresh()->causa_baja_id);

        $this->post("/hermanos/{$hermano->id}/baja", ['fecha_baja' => '2026-01-10', 'causa_baja_id' => $causa->id])
            ->assertSessionHas('error', 'El hermano ya está de baja.');

        $this->post("/hermanos/{$hermano->id}/reactivar")->assertSessionHas('ok');
        $this->assertFalse($hermano->fresh()->baja);
        $this->assertNull($hermano->fresh()->causa_baja_id);
    }

    public function test_buscador_json(): void
    {
        Hermano::factory()->create(['numero' => 15, 'nombre' => 'Eustaquio', 'apellido1' => 'Pino', 'anio_alta_id' => $this->anio->id]);

        $this->getJson('/hermanos/buscar?q=eusta')
            ->assertOk()
            ->assertJsonPath('0.numero', 15)
            ->assertJsonPath('0.texto', fn (string $texto) => str_contains($texto, 'Pino'));
    }

    public function test_los_datos_se_escapan_en_html(): void
    {
        $hermano = Hermano::factory()->create(['nombre' => '<script>alert(1)</script>', 'anio_alta_id' => $this->anio->id]);

        $this->get("/hermanos/{$hermano->id}")
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
