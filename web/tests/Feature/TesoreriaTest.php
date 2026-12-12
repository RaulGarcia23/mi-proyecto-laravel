<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\Proveedor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class TesoreriaTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    private Cuenta $banco;

    private CategoriaMovimiento $flores;

    private CategoriaMovimiento $donativos;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->anio = $this->anioActualConImporte();
        $this->banco = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 0]);
        $this->flores = CategoriaMovimiento::query()->create(['nombre' => 'Flores', 'tipo' => 'gasto']);
        $this->donativos = CategoriaMovimiento::query()->create(['nombre' => 'Donativos', 'tipo' => 'ingreso']);
    }

    /** @return array<string, mixed> */
    private function gasto(array $cambios = []): array
    {
        return $cambios + [
            'tipo' => 'gasto',
            'fecha' => now()->toDateString(),
            'concepto' => 'Flores para el triduo',
            'categoria_id' => $this->flores->id,
            'cuenta_id' => $this->banco->id,
            'con_iva' => '0',
            'importe' => '45,50',
            'estado' => 'pagado',
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: int}> */
    public static function permisos(): array
    {
        return [
            'tesorería ve el resumen' => ['tesoreria', '/tesoreria', 200],
            'tesorería registra' => ['tesoreria', '/tesoreria/movimientos/nuevo', 200],
            'tesorería gestiona sus catálogos' => ['tesoreria', '/catalogos/proveedores', 200],
            'tesorería no gestiona otros catálogos' => ['tesoreria', '/catalogos/tronos', 403],
            'secretaría no ve el dinero' => ['secretaria', '/tesoreria', 403],
            'secretaría no ve catálogos de tesorería' => ['secretaria', '/catalogos/cuentas', 403],
            'consulta no ve movimientos' => ['consulta', '/tesoreria/movimientos', 403],
            'admin ve todo' => ['admin', '/tesoreria/movimientos', 200],
        ];
    }

    #[DataProvider('permisos')]
    public function test_permisos(string $rol, string $url, int $estado): void
    {
        $this->entrarComo($rol);

        $this->get($url)->assertStatus($estado);
    }

    public function test_registrar_un_gasto_sin_iva_con_coma_decimal(): void
    {
        $usuario = $this->entrarComo('tesoreria');

        $this->post('/tesoreria/movimientos', $this->gasto())->assertSessionHasNoErrors()->assertRedirect();

        $movimiento = Movimiento::query()->sole();
        $this->assertSame('45.50', $movimiento->importe);
        $this->assertFalse($movimiento->con_iva);
        $this->assertSame($this->anio->id, $movimiento->anio_cofrade_id);
        $this->assertSame($usuario->id, $movimiento->creado_por);
        $this->assertSame('tesoreria', Activity::query()->sole()->log_name);
    }

    public function test_registrar_un_gasto_con_iva_y_factura(): void
    {
        $this->entrarComo('tesoreria');
        $proveedor = Proveedor::query()->create(['nombre' => 'Floristería Rosa', 'nif' => 'B12345678']);

        $this->post('/tesoreria/movimientos', $this->gasto([
            'con_iva' => '1',
            'importe' => '',
            'base_imponible' => '200',
            'iva_porcentaje' => '21',
            'proveedor_id' => $proveedor->id,
            'numero_factura' => 'F-2026/15',
            'factura' => UploadedFile::fake()->create('Factura Rosa.pdf', 120, 'application/pdf'),
        ]))->assertSessionHasNoErrors();

        $movimiento = Movimiento::query()->sole();
        $this->assertSame('242.00', $movimiento->importe);
        $this->assertSame('42.00', $movimiento->iva_importe);
        $this->assertSame('factura-rosa.pdf', $movimiento->factura_nombre);
        Storage::disk('local')->assertExists((string) $movimiento->factura_ruta);

        $this->get("/tesoreria/movimientos/{$movimiento->id}")->assertOk()->assertSee('F-2026/15')->assertSee('242,00 €');
        $this->get("/tesoreria/movimientos/{$movimiento->id}/factura")
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename=factura-rosa.pdf');
    }

    public function test_validaciones(): void
    {
        $this->entrarComo('tesoreria');

        $this->post('/tesoreria/movimientos', $this->gasto(['importe' => '0', 'concepto' => '', 'tipo' => 'otro']))
            ->assertSessionHasErrors(['importe', 'concepto', 'tipo']);

        $this->post('/tesoreria/movimientos', $this->gasto(['con_iva' => '1', 'base_imponible' => '', 'iva_porcentaje' => '150']))
            ->assertSessionHasErrors(['base_imponible', 'iva_porcentaje']);

        $this->post('/tesoreria/movimientos', $this->gasto(['factura' => UploadedFile::fake()->create('script.php', 5, 'application/x-php')]))
            ->assertSessionHasErrors('factura');

        $this->from('/tesoreria/movimientos/nuevo')
            ->post('/tesoreria/movimientos', $this->gasto(['categoria_id' => $this->donativos->id]))
            ->assertSessionHas('error');

        $this->assertSame(0, Movimiento::query()->count());
    }

    public function test_editar_cambiar_y_quitar_factura(): void
    {
        $this->entrarComo('tesoreria');
        $this->post('/tesoreria/movimientos', $this->gasto(['factura' => UploadedFile::fake()->image('ticket.jpg')]));
        $movimiento = Movimiento::query()->sole();
        $primera = (string) $movimiento->factura_ruta;

        $this->put("/tesoreria/movimientos/{$movimiento->id}", $this->gasto(['concepto' => 'Cambiado', 'factura' => UploadedFile::fake()->image('nueva.png')]))
            ->assertSessionHasNoErrors();
        $movimiento->refresh();
        $this->assertSame('Cambiado', $movimiento->concepto);
        Storage::disk('local')->assertMissing($primera);
        Storage::disk('local')->assertExists((string) $movimiento->factura_ruta);

        $segunda = (string) $movimiento->factura_ruta;
        $this->put("/tesoreria/movimientos/{$movimiento->id}", $this->gasto(['quitar_factura' => '1']));
        $this->assertNull($movimiento->fresh()->factura_ruta);
        Storage::disk('local')->assertMissing($segunda);
    }

    public function test_eliminar_borra_la_factura(): void
    {
        $this->entrarComo('tesoreria');
        $this->post('/tesoreria/movimientos', $this->gasto(['factura' => UploadedFile::fake()->image('ticket.jpg')]));
        $movimiento = Movimiento::query()->sole();

        $this->delete("/tesoreria/movimientos/{$movimiento->id}")->assertRedirect(route('tesoreria.movimientos.index'));

        $this->assertSame(0, Movimiento::query()->count());
        Storage::disk('local')->assertMissing((string) $movimiento->factura_ruta);
    }

    public function test_listado_filtros_resumen_y_exportaciones(): void
    {
        $this->entrarComo('tesoreria');
        Movimiento::factory()->create(['concepto' => 'Cera de Semana Santa', 'categoria_id' => $this->flores->id, 'cuenta_id' => $this->banco->id, 'anio_cofrade_id' => $this->anio->id, 'importe' => 300]);
        Movimiento::factory()->ingreso()->create(['concepto' => 'Donativo anónimo', 'categoria_id' => $this->donativos->id, 'cuenta_id' => $this->banco->id, 'anio_cofrade_id' => $this->anio->id, 'importe' => 1000]);

        $this->get('/tesoreria/movimientos')->assertOk()->assertSee('Cera de Semana Santa')->assertSee('Donativo anónimo');
        $this->get('/tesoreria/movimientos?tipo=ingreso')->assertSee('Donativo anónimo')->assertDontSee('Cera de Semana Santa');
        $this->get('/tesoreria/movimientos?q=cera')->assertSee('Cera de Semana Santa')->assertDontSee('Donativo anónimo');

        $this->get('/tesoreria')->assertOk()->assertSee('1.000,00 €')->assertSee('300,00 €')->assertSee('700,00 €');
        $this->get('/tesoreria/informe')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/tesoreria/movimientos/exportar?formato=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/tesoreria/movimientos/exportar?formato=xlsx')->assertOk();
    }

    public function test_la_factura_no_es_accesible_sin_permiso(): void
    {
        $this->entrarComo('tesoreria');
        $this->post('/tesoreria/movimientos', $this->gasto(['factura' => UploadedFile::fake()->image('ticket.jpg')]));
        $movimiento = Movimiento::query()->sole();

        $this->entrarComo('consulta');
        $this->get("/tesoreria/movimientos/{$movimiento->id}/factura")->assertForbidden();

        auth()->logout();
        $this->get("/tesoreria/movimientos/{$movimiento->id}/factura")->assertRedirect(route('login'));
    }

    public function test_no_se_borra_una_categoria_con_movimientos(): void
    {
        $this->entrarComo('tesoreria');
        $this->post('/tesoreria/movimientos', $this->gasto());

        $this->delete("/catalogos/categorias-movimiento/{$this->flores->id}")->assertSessionHas('error');
        $this->assertNotNull($this->flores->fresh());
    }
}
