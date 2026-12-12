<?php

namespace Tests\Feature;

use App\Models\Hermano;
use App\Services\CopiaSeguridadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;
use ZipArchive;

class ProteccionDatosYCopiasTest extends TestCase
{
    use RefreshDatabase;

    public function test_informe_de_datos_personales(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['consentimiento_fecha' => '2025-01-10', 'consentimiento_imagen' => true]);
        $this->entrarComo('secretaria');

        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertSee('Sus datos (RGPD)')->assertDontSee('Anonimizar');
        $this->get("/hermanos/{$hermano->id}/datos-personales")->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->entrarComo('consulta');
        $this->get("/hermanos/{$hermano->id}/datos-personales")->assertForbidden();
    }

    public function test_anonimizar_solo_bajas_y_borra_su_historial(): void
    {
        $this->anioActualConImporte();
        $activo = Hermano::factory()->create(['numero' => 1]);
        $baja = Hermano::factory()->deBaja()->create(['numero' => 2, 'dni' => '12345678Z', 'iban' => CobroCuotasTest::IBAN, 'email' => 'a@b.es']);
        $baja->update(['telefono' => '600000000']);
        $this->assertGreaterThan(0, Activity::query()->where('subject_id', $baja->id)->where('subject_type', $baja->getMorphClass())->count());
        $this->entrarComo('admin');

        $this->post("/hermanos/{$activo->id}/anonimizar")->assertSessionHas('error', 'Solo se pueden anonimizar hermanos dados de baja.');
        $this->get("/hermanos/{$baja->id}")->assertOk()->assertSee('Anonimizar');
        $this->post("/hermanos/{$baja->id}/anonimizar")->assertRedirect("/hermanos/{$baja->id}");

        $baja->refresh();
        $this->assertSame(['Anonimizado', 'Hermano 2', null, null, null, null, 2], [$baja->nombre, $baja->apellido1, $baja->dni, $baja->iban, $baja->email, $baja->telefono, $baja->numero]);
        $this->assertNotNull($baja->anonimizado_en);
        $this->assertNotNull($baja->fecha_baja);
        $this->assertSame(0, Activity::query()->where('subject_id', $baja->id)->where('subject_type', $baja->getMorphClass())->count());
        $this->post("/hermanos/{$baja->id}/anonimizar")->assertSessionHas('error', 'Este hermano ya está anonimizado.');

        $this->entrarComo('secretaria');
        $this->post("/hermanos/{$activo->id}/anonimizar")->assertForbidden();
        $this->get('/proteccion-datos')->assertForbidden();
    }

    public function test_anonimizar_bajas_antiguas_en_bloque(): void
    {
        $this->anioActualConImporte();
        $antigua = Hermano::factory()->deBaja()->create(['numero' => 1]);
        $antigua->forceFill(['fecha_baja' => now()->subYears(6)->toDateString()])->save();
        $reciente = Hermano::factory()->deBaja()->create(['numero' => 2]);
        Hermano::factory()->create(['numero' => 3, 'consentimiento_fecha' => null]);
        $this->entrarComo('admin');

        $this->get('/proteccion-datos')->assertOk()->assertSee($antigua->nombre_listado)->assertDontSee($reciente->nombre_listado);
        $this->post('/proteccion-datos/anonimizar', ['anios' => 5])->assertSessionHasErrors('confirmar');
        $this->post('/proteccion-datos/anonimizar', ['anios' => 5, 'confirmar' => '1'])->assertSessionHas('ok', '1 hermano anonimizado.');

        $this->assertNotNull($antigua->fresh()?->anonimizado_en);
        $this->assertNull($reciente->fresh()?->anonimizado_en);
        $this->get('/proteccion-datos')->assertOk()->assertSee('No hay bajas tan antiguas');
        $this->get('/gestion')->assertOk()->assertSee('sin la cláusula de protección de datos firmada');
    }

    public function test_copias_automaticas_en_el_servidor(): void
    {
        Storage::fake('local');
        $this->entrarComo('admin');
        $this->get('/gestion')->assertOk()->assertSee('Todavía no se ha hecho ninguna copia de seguridad');

        Storage::disk('local')->put('junta/foto.jpg', 'imagen');
        config(['resucitado.copias.conservar' => 2]);
        foreach (['2020-01-01-000000', '2020-01-08-000000'] as $fecha) {
            Storage::disk('local')->put("copias/copia-{$fecha}.zip", 'vieja');
        }
        Storage::disk('local')->put('copias/otro.txt', 'x');

        $this->post('/copias/automaticas')->assertRedirect('/copias');

        $copias = app(CopiaSeguridadService::class)->automaticas();
        $this->assertCount(2, $copias);
        $this->assertSame('copia-2020-01-08-000000.zip', $copias[1]['nombre']);
        Storage::disk('local')->assertMissing('copias/copia-2020-01-01-000000.zip');

        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path('copias/'.$copias[0]['nombre'])));
        $this->assertSame('imagen', $zip->getFromName('ficheros/junta/foto.jpg'));
        $this->assertFalse($zip->getFromName('ficheros/copias/copia-2020-01-08-000000.zip'));
        $zip->close();

        $this->get('/copias')->assertOk()->assertSee($copias[0]['nombre']);
        $this->get('/copias/automaticas/'.$copias[0]['nombre'])->assertOk()->assertHeader('content-type', 'application/zip');
        $this->get('/copias/automaticas/otro.txt')->assertNotFound();
        $this->get('/copias/automaticas/..%2F.env')->assertNotFound();
        $this->delete('/copias/automaticas/copia-2020-01-08-000000.zip')->assertRedirect('/copias');
        Storage::disk('local')->assertMissing('copias/copia-2020-01-08-000000.zip');
        $this->get('/gestion')->assertOk()->assertDontSee('copia de seguridad es del');
    }

    public function test_copia_automatica_solo_cuando_toca(): void
    {
        Storage::fake('local');
        $copias = app(CopiaSeguridadService::class);

        config(['resucitado.copias.automaticas' => false]);
        $this->assertNull($copias->crearSiToca());

        config(['resucitado.copias.automaticas' => true, 'resucitado.copias.dias' => 7]);
        $this->assertNotNull($copias->crearSiToca());
        $this->assertNull($copias->crearSiToca());
        $this->assertCount(1, $copias->automaticas());

        $this->artisan('resucitado:copia')->assertSuccessful();
    }
}
