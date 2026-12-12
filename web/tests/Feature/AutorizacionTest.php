<?php

namespace Tests\Feature;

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
            'consulta ve hermanos' => ['consulta', '/hermanos', 200],
            'consulta no da altas' => ['consulta', '/hermanos/nuevo', 403],
            'consulta ve listados' => ['consulta', '/listados', 200],
            'consulta ve cuotas' => ['consulta', '/cuotas', 200],
            'consulta no edita junta' => ['consulta', '/junta/nuevo', 403],
            'consulta no crea reuniones' => ['consulta', '/reuniones/nueva', 403],
            'consulta no gestiona catálogos' => ['consulta', '/catalogos', 403],
            'consulta no gestiona usuarios' => ['consulta', '/usuarios', 403],
            'secretaría da altas' => ['secretaria', '/hermanos/nuevo', 200],
            'secretaría gestiona catálogos' => ['secretaria', '/catalogos', 200],
            'secretaría no gestiona usuarios' => ['secretaria', '/usuarios', 403],
            'tesorería no da altas' => ['tesoreria', '/hermanos/nuevo', 403],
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
}
