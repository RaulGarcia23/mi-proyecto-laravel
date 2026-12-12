<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Cargo;
use App\Models\Hermano;
use App\Models\MiembroJunta;
use App\Models\Reunion;
use App\Services\ActaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActasTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
        $this->entrarComo('secretaria');
    }

    public function test_crear_reunion_con_orden_del_dia_y_numeracion_por_libro(): void
    {
        $this->post('/reuniones', [
            'tipo' => 'cabildo_ordinario',
            'fecha' => '2026-10-10',
            'hora_primera' => '20:00',
            'hora_segunda' => '20:30',
            'titulo' => 'Cabildo de otoño',
            'orden_del_dia' => "1. Preces.\n\n2) Estado de cuentas.\n- Ruegos y preguntas.",
        ])->assertRedirect()->assertSessionHas('ok');

        $primera = Reunion::query()->with('puntos')->sole();
        $this->assertSame(1, $primera->numero_acta);
        $this->assertSame('borrador', $primera->estado_acta);
        $this->assertSame(['Preces.', 'Estado de cuentas.', 'Ruegos y preguntas.'], $primera->puntos->pluck('titulo')->all());
        $this->assertSame([1, 2, 3], $primera->puntos->pluck('orden')->all());

        $this->post('/reuniones', ['tipo' => 'cabildo_extraordinario', 'fecha' => '2026-11-10', 'titulo' => 'Extraordinario']);
        $this->post('/reuniones', ['tipo' => 'junta', 'fecha' => '2026-11-12', 'titulo' => 'Junta']);

        $this->assertSame(2, Reunion::query()->where('tipo', 'cabildo_extraordinario')->value('numero_acta'));
        $this->assertSame(1, Reunion::query()->where('tipo', 'junta')->value('numero_acta'));
    }

    public function test_la_segunda_convocatoria_debe_ser_posterior(): void
    {
        $this->post('/reuniones', [
            'tipo' => 'cabildo_ordinario', 'fecha' => '2026-10-10', 'titulo' => 'X', 'hora_primera' => '20:30', 'hora_segunda' => '20:00',
        ])->assertSessionHasErrors('hora_segunda');
    }

    public function test_editar_el_orden_del_dia_conserva_lo_redactado(): void
    {
        $reunion = $this->reunionConPuntos(['Uno', 'Dos', 'Tres']);
        $punto = $reunion->puntos->first();
        $punto?->update(['desarrollo' => 'Se trató el punto uno.']);

        $this->put("/reuniones/{$reunion->id}", [
            'tipo' => 'cabildo_ordinario', 'fecha' => '2026-10-10', 'titulo' => 'Cabildo', 'orden_del_dia' => "Uno revisado\nDos",
        ])->assertRedirect();

        $puntos = $reunion->puntos()->get();
        $this->assertSame(['Uno revisado', 'Dos'], $puntos->pluck('titulo')->all());
        $this->assertSame('Se trató el punto uno.', $puntos->first()?->desarrollo);
    }

    public function test_el_cargo_del_firmante_se_deduce_de_la_junta(): void
    {
        $vice = Cargo::query()->create(['nombre' => 'Vicepresidente/a', 'orden' => 1.1]);
        $secretaria = Cargo::query()->create(['nombre' => 'Secretaría', 'orden' => 3]);
        $prioste = Cargo::query()->create(['nombre' => 'Prioste', 'orden' => 7]);
        MiembroJunta::query()->create(['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $vice->id, 'nombre' => 'Vice Pérez']);
        MiembroJunta::query()->create(['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $secretaria->id, 'nombre' => 'Luis Secretario']);
        MiembroJunta::query()->create(['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $prioste->id, 'nombre' => 'Pepe Prioste']);
        $reunion = $this->reunionConPuntos([]);
        $actas = app(ActaService::class);

        $firmantes = $actas->firmantesSugeridos($reunion);
        $this->assertNull($firmantes['preside']);
        $this->assertSame('Presidente/a', $firmantes['cargo_preside']);
        $this->assertSame('Luis Secretario', $firmantes['secretario']);
        $this->assertSame('Secretario/a', $firmantes['cargo_secretario']);

        $reunion->forceFill(['preside' => 'vice perez', 'secretario' => 'Pepe Prioste'])->save();
        $firmantes = $actas->firmantesSugeridos($reunion);
        $this->assertSame('Vicepresidente/a', $firmantes['cargo_preside']);
        $this->assertSame('Secretario/a en funciones', $firmantes['cargo_secretario']);

        $reunion->forceFill(['secretario' => 'Alguien de fuera'])->save();
        $this->assertSame('Secretario/a', $actas->firmantesSugeridos($reunion)['cargo_secretario']);
        $this->assertCount(3, $actas->miembrosJunta($this->anio));
    }

    public function test_redactar_aprobar_y_reabrir_acta(): void
    {
        $presidente = Cargo::query()->create(['nombre' => 'Presidente/a', 'orden' => 1]);
        $vice = Cargo::query()->create(['nombre' => 'Vicepresidente/a', 'orden' => 1.1]);
        $secretaria = Cargo::query()->create(['nombre' => 'Secretaría', 'orden' => 3]);
        MiembroJunta::query()->create(['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $vice->id, 'nombre' => 'Vice Pérez']);
        MiembroJunta::query()->create(['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $presidente->id, 'nombre' => 'Ana Presidenta']);
        MiembroJunta::query()->create(['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $secretaria->id, 'nombre' => 'Luis Secretario']);

        $reunion = $this->reunionConPuntos(['Preces.', 'Ruegos y preguntas.']);
        [$uno, $dos] = $reunion->puntos->all();

        $this->get("/reuniones/{$reunion->id}/acta")->assertOk()->assertSee('value="Ana Presidenta"', false)->assertSee('value="Luis Secretario"', false)->assertDontSee('id="preside" name="preside" maxlength="150" list="miembros-junta" value="Vice Pérez"', false);

        $this->put("/reuniones/{$reunion->id}/acta", [
            'numero_acta' => 7,
            'convocatoria_celebrada' => 'segunda',
            'hora_inicio' => '20:35',
            'hora_fin' => '22:00',
            'preside' => 'Ana Presidenta',
            'secretario' => 'Luis Secretario',
            'estado_acta' => 'aprobada',
            'puntos' => [$uno->id => ['desarrollo' => '  Se rezó.  ', 'acuerdo' => ''], $dos->id => ['desarrollo' => 'Sin ruegos.', 'acuerdo' => 'Nada']],
        ])->assertSessionHasErrors('fecha_aprobacion');

        $this->put("/reuniones/{$reunion->id}/acta", [
            'numero_acta' => 7,
            'convocatoria_celebrada' => 'segunda',
            'hora_inicio' => '20:35',
            'hora_fin' => '22:00',
            'preside' => 'Ana Presidenta',
            'secretario' => 'Luis Secretario',
            'estado_acta' => 'aprobada',
            'fecha_aprobacion' => '2026-11-15',
            'puntos' => [$uno->id => ['desarrollo' => '  Se rezó.  ', 'acuerdo' => ''], $dos->id => ['desarrollo' => 'Sin ruegos.', 'acuerdo' => 'Nada']],
        ])->assertSessionHas('ok');

        $reunion->refresh();
        $this->assertSame(7, $reunion->numero_acta);
        $this->assertSame('20:35', $reunion->hora('hora_inicio'));
        $this->assertTrue($reunion->actaAprobada());
        $this->assertSame('Se rezó.', $uno->fresh()?->desarrollo);
        $this->assertNull($uno->fresh()?->acuerdo);
        $this->assertSame('Nada', $dos->fresh()?->acuerdo);

        $this->put("/reuniones/{$reunion->id}/acta", ['estado_acta' => 'borrador'])->assertSessionHas('error');
        $this->get("/reuniones/{$reunion->id}/editar")->assertSessionHas('error');
        $this->delete("/reuniones/{$reunion->id}")->assertSessionHas('error');
        $this->assertSame(1, Reunion::query()->count());

        $this->post("/reuniones/{$reunion->id}/acta/reabrir")->assertSessionHas('ok');
        $reunion->refresh();
        $this->assertSame('pendiente', $reunion->estado_acta);
        $this->assertNull($reunion->fecha_aprobacion);

        $this->put("/reuniones/{$reunion->id}/acta", ['estado_acta' => 'borrador', 'fecha_aprobacion' => '2026-11-15'])->assertSessionHas('ok');
        $this->assertNull($reunion->fresh()?->fecha_aprobacion);
        $this->post("/reuniones/{$reunion->id}/acta/reabrir")->assertSessionHas('error');
    }

    public function test_pdfs_de_acta_convocatoria_y_libro(): void
    {
        $reunion = $this->reunionConPuntos(['Preces.']);
        $hermano = Hermano::factory()->create(['numero' => 5, 'anio_alta_id' => $this->anio->id, 'domicilio' => 'Calle Real 1']);
        $reunion->asistentes()->attach($hermano->id, ['edad' => 30, 'sorteo' => false]);
        Reunion::query()->create(['anio_cofrade_id' => $this->anio->id, 'fecha' => '2026-03-01', 'titulo' => 'Junta', 'tipo' => 'junta']);

        $this->get("/reuniones/{$reunion->id}")->assertOk()->assertSee('Preces.')->assertSee('Borrador');
        $this->get("/reuniones/{$reunion->id}/acta/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/reuniones/{$reunion->id}/convocatoria")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/reuniones/{$reunion->id}/convocatoria?modo=domicilio")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/reuniones/libro-actas?anio_cofrade_id={$this->anio->id}&libro=cabildos")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/reuniones/libro-actas?libro=otras')->assertOk();
        $this->get('/reuniones/libro-actas?libro=inventado')->assertSessionHasErrors('libro');
        $this->get('/reuniones/exportar')->assertOk();
    }

    public function test_consulta_puede_ver_pero_no_redactar_actas(): void
    {
        $reunion = $this->reunionConPuntos(['Preces.']);
        $this->entrarComo('consulta');

        $this->get("/reuniones/{$reunion->id}/acta/pdf")->assertOk();
        $this->get("/reuniones/{$reunion->id}/acta")->assertForbidden();
        $this->put("/reuniones/{$reunion->id}/acta", ['estado_acta' => 'aprobada'])->assertForbidden();
    }

    /** @param list<string> $titulos */
    private function reunionConPuntos(array $titulos): Reunion
    {
        $reunion = Reunion::query()->create([
            'anio_cofrade_id' => $this->anio->id, 'fecha' => '2026-10-10', 'titulo' => 'Cabildo', 'tipo' => 'cabildo_ordinario', 'numero_acta' => 1,
        ]);
        foreach ($titulos as $i => $titulo) {
            $reunion->puntos()->create(['orden' => $i + 1, 'titulo' => $titulo]);
        }

        return $reunion->load('puntos');
    }
}
