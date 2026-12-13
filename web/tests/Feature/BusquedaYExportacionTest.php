<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Cargo;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Hermano;
use App\Models\MiembroJunta;
use App\Models\Movimiento;
use App\Models\Reunion;
use App\Models\Trono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusquedaYExportacionTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
    }

    private function hermano(array $datos): Hermano
    {
        return Hermano::factory()->create($datos + ['anio_alta_id' => $this->anio->id, 'codigo_postal' => '23680', 'localidad' => 'Alcalá la Real']);
    }

    public function test_el_buscador_devuelve_hermanos_y_paginas(): void
    {
        $this->entrarComo('secretaria');
        $this->hermano(['numero' => 77, 'nombre' => 'Eustaquio', 'apellido1' => 'Pino']);

        $this->getJson('/buscar?q=eusta')
            ->assertOk()
            ->assertJsonPath('0.grupo', 'Hermanos')
            ->assertJsonPath('0.titulo', '77 · Pino '.Hermano::query()->sole()->apellido2.', Eustaquio')
            ->assertJsonPath('0.url', route('hermanos.show', Hermano::query()->sole()->id));

        $this->getJson('/buscar?q=costaleros')->assertJsonFragment(['grupo' => 'Ir a…', 'titulo' => 'Listados']);
        $this->getJson('/buscar?q=77')->assertJsonPath('0.titulo', fn (string $t) => str_starts_with($t, '77 · '));
        $this->getJson('/buscar?q=e')->assertExactJson([]);
    }

    public function test_el_buscador_respeta_los_permisos(): void
    {
        Movimiento::factory()->create(['concepto' => 'Flores del triduo', 'anio_cofrade_id' => $this->anio->id]);
        Reunion::query()->create(['anio_cofrade_id' => $this->anio->id, 'fecha' => '2026-03-01', 'titulo' => 'Cabildo de flores']);

        $this->entrarComo('consulta');
        $grupos = collect($this->getJson('/buscar?q=flores')->json())->pluck('grupo')->unique()->values()->all();
        $this->assertSame(['Reuniones'], $grupos);
        $this->getJson('/buscar?q=usuarios')->assertJsonMissing(['titulo' => 'Usuarios']);

        $this->entrarComo('tesoreria');
        $this->assertContains('Tesorería', collect($this->getJson('/buscar?q=flores')->json())->pluck('grupo')->all());

        auth()->logout();
        $this->getJson('/buscar?q=flores')->assertUnauthorized();
    }

    public function test_uno_por_domicilio_columnas_y_emails(): void
    {
        $this->entrarComo('secretaria');
        $this->hermano(['numero' => 1, 'nombre' => 'Padre', 'domicilio' => 'C/ Real, 1', 'email' => 'padre@example.com']);
        $this->hermano(['numero' => 2, 'nombre' => 'Hija', 'domicilio' => 'Calle Real 1', 'email' => 'PADRE@example.com']);
        $this->hermano(['numero' => 3, 'nombre' => 'Vecino', 'domicilio' => 'Calle Real 3', 'email' => null]);

        $this->get('/listados/numerico?por_domicilio=1&col[]=numero&col[]=nombre_completo&col[]=email')
            ->assertOk()
            ->assertSee('Hermanos en el domicilio')
            ->assertSee('Padre')
            ->assertDontSee('Hija ')
            ->assertSee('Vecino')
            ->assertSee('Emails (1)');

        $this->get('/listados/numerico?con_email=1')->assertSee('Padre')->assertDontSee('Vecino');

        $excel = $this->get('/listados/numerico?formato=xlsx&por_domicilio=1');
        $excel->assertOk();
        $this->assertStringContainsString('uno-por-domicilio', (string) $excel->headers->get('content-disposition'));
    }

    public function test_listado_personalizado_combina_filtros(): void
    {
        $this->entrarComo('secretaria');
        $palio = Trono::query()->create(['nombre' => 'Palio']);
        $this->hermano(['numero' => 1, 'nombre' => 'Costalera', 'costalero' => true, 'trono_id' => $palio->id, 'sexo' => 'M']);
        $this->hermano(['numero' => 2, 'nombre' => 'Otro', 'sexo' => 'H']);

        $this->get('/listados/personalizado?sexo=M&costalero=1&col[]=nombre_completo&col[]=trono')
            ->assertOk()
            ->assertSee('Costalera')
            ->assertDontSee('Otro')
            ->assertSee('Trono');
    }

    public function test_exportaciones_excel_adicionales(): void
    {
        $this->entrarComo('admin');
        $cargo = Cargo::query()->create(['nombre' => 'Presidente/a', 'orden' => 1]);
        MiembroJunta::query()->create(['anio_cofrade_id' => $this->anio->id, 'cargo_id' => $cargo->id, 'nombre' => 'Ana']);
        Reunion::query()->create(['anio_cofrade_id' => $this->anio->id, 'fecha' => '2026-03-01', 'titulo' => 'Cabildo']);
        Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco']);
        CategoriaMovimiento::query()->create(['nombre' => 'Flores', 'tipo' => 'gasto']);
        $this->hermano(['numero' => 1, 'cabeza_familia' => 'FAMILIA']);

        foreach ([
            "/junta/pdf?formato=xlsx&anio_cofrade_id={$this->anio->id}",
            "/cuotas/familias?formato=xlsx&anio_cofrade_id={$this->anio->id}",
            '/reuniones/exportar',
            '/catalogos/cargos/exportar',
            '/catalogos/cuentas/exportar',
            '/catalogos/anios/exportar',
        ] as $url) {
            $respuesta = $this->get($url)->assertOk();
            $this->assertStringContainsString('spreadsheetml', (string) $respuesta->headers->get('content-type'), $url);
        }
    }

    public function test_exportar_un_catalogo_requiere_su_permiso(): void
    {
        $this->entrarComo('secretaria');

        $this->get('/catalogos/cuentas/exportar')->assertForbidden();
        $this->get('/catalogos/tronos/exportar')->assertOk();
    }

    public function test_cabeceras_ordenables_y_exportar_lo_filtrado(): void
    {
        $this->entrarComo('admin');
        $this->hermano(['numero' => 5, 'nombre' => 'Zoe']);

        $this->get('/hermanos?orden=numerico&q=zoe')
            ->assertOk()
            ->assertSee('orden=edad', false)
            ->assertSee('listados/personalizado?q=zoe', false);
    }

    public function test_paginas_con_escudo_y_modo_oscuro(): void
    {
        $this->get('/login')->assertSee('img/escudo.jpg', false)->assertSee("localStorage.getItem('tema')", false);

        $this->entrarComo('admin');
        $this->get('/gestion')->assertSee('data-alternar-tema', false)->assertSee('modal-busqueda', false);
    }
}
