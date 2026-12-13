<?php

namespace Tests\Feature;

use App\Models\Hermano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AutorizacionTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: string, 2: int}> */
    public static function accesos(): array
    {
        return [
            'consulta ve su familia' => ['consulta', '/hermanos', 200],
            'consulta no da altas' => ['consulta', '/hermanos/nuevo', 403],
            'consulta no ve listados' => ['consulta', '/listados', 403],
            'consulta no ve cuotas' => ['consulta', '/cuotas', 403],
            'consulta ve costaleros' => ['consulta', '/costaleros', 200],
            'consulta ve su lotería' => ['consulta', '/loteria', 200],
            'consulta no ve enseres' => ['consulta', '/enseres', 403],
            'consulta no edita junta' => ['consulta', '/junta/nuevo', 403],
            'consulta no crea reuniones' => ['consulta', '/reuniones/nueva', 403],
            'consulta no gestiona catálogos' => ['consulta', '/catalogos', 403],
            'consulta no gestiona usuarios' => ['consulta', '/usuarios', 403],
            'secretaría da altas' => ['secretaria', '/hermanos/nuevo', 200],
            'secretaría ve listados' => ['secretaria', '/listados', 200],
            'secretaría no ve cuotas' => ['secretaria', '/cuotas', 403],
            'secretaría no ve tesorería' => ['secretaria', '/tesoreria/movimientos', 403],
            'secretaría gestiona catálogos' => ['secretaria', '/catalogos', 200],
            'secretaría no gestiona usuarios' => ['secretaria', '/usuarios', 403],
            'tesorería no da altas' => ['tesoreria', '/hermanos/nuevo', 403],
            'tesorería ve el censo' => ['tesoreria', '/hermanos', 200],
            'tesorería no ve listados' => ['tesoreria', '/listados', 403],
            'tesorería no ve etiquetas' => ['tesoreria', '/etiquetas', 403],
            'tesorería ve cuotas' => ['tesoreria', '/cuotas', 200],
            'admin gestiona usuarios' => ['admin', '/usuarios', 200],
        ];
    }

    #[DataProvider('accesos')]
    public function test_permisos_por_rol(string $rol, string $url, int $estado): void
    {
        $this->anioActualConImporte();
        $this->entrarComo($rol);

        $this->get($url)->assertStatus($estado);
    }

    public function test_tesoreria_puede_cambiar_importes_y_consulta_no(): void
    {
        $anio = $this->anioActualConImporte();
        $datos = ['anio_cofrade_id' => $anio->id, 'importe_mayor' => 15, 'importe_menor' => 5, 'edad_mayoria' => 18];

        $this->entrarComo('consulta');
        $this->post('/cuotas/importes', $datos)->assertForbidden();

        $this->entrarComo('tesoreria');
        $this->post('/cuotas/importes', $datos)->assertRedirect();
        $this->assertDatabaseHas('importes_cuota', ['anio_cofrade_id' => $anio->id, 'importe_mayor' => 15]);
    }

    public function test_el_menu_solo_muestra_las_secciones_permitidas(): void
    {
        $this->anioActualConImporte();
        $this->entrarComo('consulta');

        $this->get('/gestion')
            ->assertOk()
            ->assertSee('Hermanos')
            ->assertDontSee('Usuarios')
            ->assertDontSee('Alta de hermano');
    }

    public function test_la_directiva_solo_ve_su_ficha_su_familia_y_la_hermandad(): void
    {
        $anio = $this->anioActualConImporte();
        $direccion = ['codigo_postal' => '23680', 'localidad' => 'Alcalá la Real', 'anio_alta_id' => $anio->id];
        $yo = Hermano::factory()->create(['numero' => 1, 'nombre' => 'Padre', 'domicilio' => 'C/ Real, 1'] + $direccion);
        $hija = Hermano::factory()->create(['numero' => 2, 'nombre' => 'Hija', 'domicilio' => 'Calle Real 1'] + $direccion);
        $vecino = Hermano::factory()->create(['numero' => 3, 'nombre' => 'Vecino', 'domicilio' => 'Calle Real 3'] + $direccion);
        $usuario = $this->usuarioConRol('consulta');
        $usuario->forceFill(['hermano_id' => $yo->id])->save();
        $this->actingAs($usuario->refresh(), 'web');

        $this->get('/hermanos')->assertOk()->assertSee('Mi ficha y mi familia')->assertSee($yo->nombre_listado)->assertSee($hija->nombre_listado)->assertDontSee($vecino->nombre_listado);
        $this->get("/hermanos/{$hija->id}")->assertOk()->assertSee($hija->nombre_completo)->assertDontSee('Ficha PDF');
        $this->get("/hermanos/{$vecino->id}")->assertForbidden();
        $this->get("/hermanos/{$yo->id}/ficha")->assertForbidden();
        $this->get('/hermanos/buscar?q=Vecino')->assertForbidden();

        $inicio = $this->get('/gestion')->assertOk()->assertSee('Próximos actos')->assertSee('Hermanos activos');
        foreach (['Agenda', 'Junta directiva', 'Reuniones y cabildos', 'Papeletas de sitio', 'Costaleros', 'Mi lotería'] as $texto) {
            $inicio->assertSee($texto);
        }
        foreach (['Listados', 'Cuotas y recibos', 'Inventario de enseres', 'Bienhechores', 'Ventas de recuerdos', 'Resumen económico', 'Accesos rápidos'] as $texto) {
            $inicio->assertDontSee($texto);
        }
    }

    public function test_secretaria_no_ve_tesoreria_y_tesoreria_no_ve_secretaria(): void
    {
        $this->anioActualConImporte();

        $this->entrarComo('secretaria');
        $this->get('/gestion')->assertOk()->assertSee('Listados')->assertSee('Memoria anual')->assertSee('Mi lotería')
            ->assertDontSee('Cuotas y recibos')->assertDontSee('Remesas SEPA')->assertDontSee('Resumen económico');

        $this->entrarComo('tesoreria');
        $this->get('/gestion')->assertOk()->assertSee('Cuotas y recibos')->assertSee('Resumen económico')
            ->assertDontSee('Memoria anual')->assertDontSee('Estadísticas')->assertDontSee('Mi lotería');
    }
}
