<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Cargo;
use App\Models\Hermano;
use App\Models\MiembroJunta;
use App\Models\Reunion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JuntaYReunionesTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
        $this->entrarComo('secretaria');
    }

    public function test_cargos_vacantes_y_copia_del_anio_anterior(): void
    {
        Storage::fake('local');
        $presidencia = Cargo::query()->create(['nombre' => 'Presidente/a', 'orden' => 1]);
        $secretaria = Cargo::query()->create(['nombre' => 'Secretaría', 'orden' => 3]);
        $prioste = Cargo::query()->create(['nombre' => 'Prioste', 'orden' => 7]);
        $anterior = AnioCofrade::factory()->create(['anio_inicio' => $this->anio->anio_inicio - 1]);
        Storage::disk('local')->put('junta/vieja.jpg', 'foto');
        MiembroJunta::query()->create(['anio_cofrade_id' => $anterior->id, 'cargo_id' => $presidencia->id, 'nombre' => 'Ana Presidenta', 'foto' => 'junta/vieja.jpg']);
        MiembroJunta::query()->create(['anio_cofrade_id' => $anterior->id, 'cargo_id' => $secretaria->id, 'nombre' => 'Luis Secretario']);
        MiembroJunta::query()->create(['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $secretaria->id, 'nombre' => 'Nuevo Secretario']);

        $this->get("/junta?anio_cofrade_id={$this->anio->id}")->assertOk()
            ->assertSee('Vacante')->assertSee('Prioste')->assertSee('Copiar de '.$anterior->nombre)
            ->assertSee("cargo_id={$prioste->id}", false);
        $this->get("/junta/nuevo?anio_cofrade_id={$this->anio->id}&cargo_id={$prioste->id}")->assertOk()->assertSee('value="'.$prioste->id.'" selected', false);

        $this->post('/junta/copiar', ['anio_cofrade_id' => $this->anio->id])->assertSessionHas('ok', 'Copiados 1 cargos del año anterior. Revisa los que cambien.');
        $copia = MiembroJunta::query()->where('anio_cofrade_id', $this->anio->id)->where('cargo_id', $presidencia->id)->sole();
        $this->assertSame('Ana Presidenta', $copia->nombre);
        $this->assertNotSame('junta/vieja.jpg', $copia->foto);
        Storage::disk('local')->assertExists((string) $copia->foto);
        $this->assertSame('Nuevo Secretario', MiembroJunta::query()->where('anio_cofrade_id', $this->anio->id)->where('cargo_id', $secretaria->id)->value('nombre'));

        $this->delete("/junta/{$copia->id}")->assertSessionHas('ok');
        Storage::disk('local')->assertExists('junta/vieja.jpg');

        $this->post('/junta/copiar', ['anio_cofrade_id' => $anterior->id])->assertSessionHas('error');
    }

    public function test_alta_de_miembro_con_foto_vinculado_a_hermano(): void
    {
        Storage::fake('local');
        $cargo = Cargo::query()->create(['nombre' => 'Presidente/a', 'orden' => 1]);
        $hermano = Hermano::factory()->create(['nombre' => 'Ana', 'apellido1' => 'Ruiz', 'apellido2' => null, 'anio_alta_id' => $this->anio->id]);

        $this->post('/junta', [
            'anio_cofrade_id' => $this->anio->id,
            'cargo_id' => $cargo->id,
            'hermano_id' => $hermano->id,
            'foto' => UploadedFile::fake()->image('foto.jpg', 200, 200),
        ])->assertRedirect()->assertSessionHas('ok');

        $miembro = MiembroJunta::query()->sole();
        $this->assertSame('Ana Ruiz', $miembro->nombre);
        Storage::disk('local')->assertExists((string) $miembro->foto);

        $this->get("/junta/{$miembro->id}/foto")->assertOk();
        $this->get("/junta?anio_cofrade_id={$this->anio->id}")->assertSee('Presidente/a')->assertSee('Ana Ruiz');
        $this->get("/junta/pdf?anio_cofrade_id={$this->anio->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/junta/pdf?anio_cofrade_id={$this->anio->id}&formato=fotos")->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->delete("/junta/{$miembro->id}")->assertSessionHas('ok');
        Storage::disk('local')->assertMissing((string) $miembro->foto);
    }

    public function test_no_se_repite_un_cargo_en_el_mismo_anio(): void
    {
        $cargo = Cargo::query()->create(['nombre' => 'Prioste', 'orden' => 7]);
        MiembroJunta::query()->create(['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $cargo->id, 'nombre' => 'Uno']);

        $this->from('/junta/nuevo')->post('/junta', ['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $cargo->id, 'nombre' => 'Dos'])
            ->assertRedirect('/junta/nuevo')
            ->assertSessionHas('error');

        $this->assertSame(1, MiembroJunta::query()->count());
    }

    public function test_la_foto_debe_ser_una_imagen(): void
    {
        $cargo = Cargo::query()->create(['nombre' => 'Prioste', 'orden' => 7]);

        $this->post('/junta', [
            'anio_cofrade_id' => $this->anio->id,
            'cargo_id' => $cargo->id,
            'nombre' => 'X',
            'foto' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('foto');
    }

    public function test_crear_reunion_asigna_el_anio_por_la_fecha(): void
    {
        $this->post('/reuniones', ['tipo' => 'cabildo_ordinario', 'fecha' => '2026-10-01', 'titulo' => 'Cabildo general'])->assertRedirect();

        $reunion = Reunion::query()->sole();
        $this->assertSame(2026, $reunion->anioCofrade->anio_inicio);
    }

    public function test_registro_de_asistentes_y_sorteo(): void
    {
        $reunion = Reunion::query()->create(['anio_cofrade_id' => $this->anio->id, 'fecha' => '2026-03-01', 'titulo' => 'Cabildo']);
        $hermano = Hermano::factory()->create(['numero' => 77, 'fecha_nacimiento' => '2000-03-02', 'anio_alta_id' => $this->anio->id]);
        $deBaja = Hermano::factory()->create(['numero' => 78, 'anio_alta_id' => $this->anio->id]);
        $deBaja->forceFill(['baja' => true])->save();

        $this->post("/reuniones/{$reunion->id}/asistentes", ['numero' => 77])->assertSessionHas('ok');
        $this->post("/reuniones/{$reunion->id}/asistentes", ['numero' => 78])->assertSessionHas('error', 'El hermano nº 78 está de baja.');
        $this->post("/reuniones/{$reunion->id}/asistentes", ['numero' => 999])->assertSessionHas('error');

        $asistente = $reunion->asistentes()->sole();
        $this->assertSame(25, (int) $asistente->pivot->edad);

        $this->patch("/reuniones/{$reunion->id}/asistentes/{$hermano->id}/sorteo", ['sorteo' => '1']);
        $this->assertTrue((bool) $reunion->asistentes()->sole()->pivot->sorteo);

        $this->get("/reuniones/{$reunion->id}")->assertOk()->assertSee($hermano->nombre_listado);
        $this->get("/reuniones/{$reunion->id}/listado")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/reuniones/{$reunion->id}/listado?formato=xlsx&orden=numerico")->assertOk();

        $this->delete("/reuniones/{$reunion->id}/asistentes/{$hermano->id}")->assertSessionHas('ok');
        $this->assertSame(0, $reunion->asistentes()->count());

        $this->delete("/reuniones/{$reunion->id}")->assertRedirect(route('reuniones.index'));
        $this->assertSame(0, Reunion::query()->count());
    }
}
