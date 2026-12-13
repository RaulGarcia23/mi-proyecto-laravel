<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\CausaBaja;
use App\Models\Cuenta;
use App\Models\Donativo;
use App\Models\Hermano;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\ReciboCuota;
use App\Models\Venta;
use App\Services\DonativoService;
use App\Services\MemoriaAnualService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibroImpagosDonativosVentasTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
    }

    public function test_libro_registro_de_hermanos(): void
    {
        Hermano::factory()->create(['numero' => 1, 'anio_alta_id' => $this->anio->id]);
        Hermano::factory()->deBaja()->create(['numero' => 2, 'anio_alta_id' => $this->anio->id]);
        $this->entrarComo('tesoreria');

        $this->get('/hermanos')->assertOk()->assertSee('Libro registro de hermanos');
        $this->get('/hermanos/libro-registro')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_propuesta_de_bajas_por_impago(): void
    {
        $anterior = AnioCofrade::factory()->create(['anio_inicio' => $this->anio->anio_inicio - 1]);
        $otro = AnioCofrade::factory()->create(['anio_inicio' => $this->anio->anio_inicio - 2]);
        $impago = CausaBaja::query()->create(['nombre' => 'Impago de cuotas']);
        $moroso = Hermano::factory()->create(['numero' => 1]);
        $reciente = Hermano::factory()->create(['numero' => 2]);
        $this->recibo($moroso, $otro, 'pendiente', 'A');
        $this->recibo($moroso, $anterior, 'devuelto', 'B');
        $this->recibo($moroso, $this->anio, 'pendiente', 'C');
        $this->recibo($reciente, $anterior, 'pendiente', 'D');
        $this->entrarComo('admin');

        $this->get('/cuotas/morosos')->assertOk()->assertSee($moroso->nombre_listado)->assertSee($reciente->nombre_listado)->assertSee('Dar de baja a los marcados');
        $this->get('/cuotas/morosos?anios=2')->assertOk()->assertSee($moroso->nombre_listado)->assertDontSee($reciente->nombre_listado)
            ->assertSee('<option value="'.$impago->id.'" selected', false);

        $this->post('/cuotas/morosos/cartas', [])->assertSessionHasErrors('ids');
        $this->post('/cuotas/morosos/cartas', ['ids' => [$moroso->id, $reciente->id]])->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->post('/cuotas/morosos/baja', ['ids' => [$moroso->id], 'fecha_baja' => now()->toDateString(), 'causa_baja_id' => $impago->id, 'anular_recibos' => '1'])
            ->assertSessionHas('ok', '1 hermano dado de baja.');
        $moroso->refresh();
        $this->assertSame([true, $impago->id], [$moroso->baja, $moroso->causa_baja_id]);
        $this->assertSame(3, ReciboCuota::query()->where('hermano_id', $moroso->id)->where('estado', 'anulado')->count());
        $this->assertSame('pendiente', ReciboCuota::query()->where('hermano_id', $reciente->id)->value('estado'));

        $this->entrarComo('tesoreria');
        $this->get('/cuotas/morosos')->assertOk()->assertDontSee('Dar de baja a los marcados');
        $this->post('/cuotas/morosos/baja', ['ids' => [$reciente->id]])->assertForbidden();

        $this->entrarComo('secretaria');
        $this->get('/cuotas/morosos')->assertForbidden();
    }

    public function test_bienhechores(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 7]);
        $cuenta = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 0]);
        $categoria = CategoriaMovimiento::query()->create(['nombre' => 'Donativos', 'tipo' => 'ingreso']);
        $this->entrarComo('tesoreria');

        $this->post('/donativos', ['fecha' => now()->toDateString(), 'tipo' => 'dinero', 'concepto' => 'Donativo'])->assertSessionHas('error', 'Indica el nº de hermano o el nombre de quien hace el donativo.');
        $this->post('/donativos', ['fecha' => now()->toDateString(), 'tipo' => 'dinero', 'concepto' => 'Donativo', 'donante' => 'Familia Pérez'])->assertSessionHas('error', 'Indica el importe del donativo en dinero.');
        $this->post('/donativos', ['fecha' => now()->toDateString(), 'tipo' => 'dinero', 'concepto' => 'Donativo para flores', 'numero_hermano' => 7, 'importe' => 100, 'registrar_ingreso' => '1', 'cuenta_id' => $cuenta->id])
            ->assertSessionHas('ok', 'Donativo registrado y apuntado como ingreso en tesorería.');
        $this->post('/donativos', ['fecha' => now()->toDateString(), 'tipo' => 'especie', 'concepto' => 'Saya bordada', 'donante' => 'Camarera', 'importe' => 600, 'anonimo' => '1'])->assertSessionHas('ok');

        $movimiento = Movimiento::query()->sole();
        $this->assertSame([$categoria->id, '100.00', 'Donativo: Donativo para flores'], [$movimiento->categoria_id, $movimiento->importe, $movimiento->concepto]);
        $this->assertSame($hermano->id, Donativo::query()->where('tipo', 'dinero')->value('hermano_id'));

        $this->get('/donativos')->assertOk()->assertSee('Saya bordada')->assertSee('Anónimo')->assertSee('600,00');
        $resumen = app(DonativoService::class)->resumen(Donativo::query()->with('hermano')->get());
        $this->assertSame([100.0, 600.0, 2, 2], [$resumen['dinero'], $resumen['especie'], $resumen['donantes'], $resumen['sin_agradecer'] + 1]);

        $donativo = Donativo::query()->where('tipo', 'dinero')->sole();
        $this->get("/donativos/{$donativo->id}/agradecimiento")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertNotNull($donativo->fresh()?->agradecido_en);
        $this->get('/donativos/exportar')->assertOk();
        $this->get("/hermanos/{$hermano->id}/datos-personales")->assertForbidden();

        $this->put("/donativos/{$donativo->id}", ['fecha' => now()->toDateString(), 'tipo' => 'dinero', 'concepto' => 'Flores', 'numero_hermano' => 7, 'importe' => 120])->assertRedirect();
        $this->assertSame('120.00', $donativo->fresh()?->importe);
        $this->delete("/donativos/{$donativo->id}")->assertSessionHas('ok');
        $this->assertSame(1, Movimiento::query()->count());

        $this->entrarComo('consulta');
        $this->get('/donativos')->assertForbidden();
    }

    public function test_ventas_de_recuerdos(): void
    {
        $cuenta = Cuenta::query()->create(['nombre' => 'Caja', 'tipo' => 'caja', 'saldo_inicial' => 0]);
        CategoriaMovimiento::query()->create(['nombre' => 'Ventas', 'tipo' => 'ingreso']);
        $this->entrarComo('tesoreria');

        $this->get('/ventas')->assertOk()->assertSee('Primero añade los productos');
        $this->post('/ventas/productos', ['nombre' => 'Medalla', 'precio' => 12, 'stock' => 10, 'activo' => '1'])->assertRedirect('/ventas');
        $this->post('/ventas/productos', ['nombre' => 'Medalla', 'precio' => 5, 'activo' => '1'])->assertSessionHas('error', 'Ya existe el producto «Medalla».');
        $producto = Producto::query()->sole();

        $this->post('/ventas', ['producto_id' => $producto->id, 'cantidad' => 11])->assertSessionHas('error', 'Solo quedan 10 unidades de «Medalla».');
        $this->post('/ventas', ['producto_id' => $producto->id, 'cantidad' => 3, 'comprador' => 'Hermano 7'])->assertSessionHas('ok', 'Vendidas 3 × «Medalla».');
        $this->post('/ventas', ['producto_id' => $producto->id, 'cantidad' => 1, 'precio' => 10])->assertSessionHas('ok');
        $this->assertSame(6, $producto->fresh()?->stock);
        $this->assertSame(['36.00', '10.00'], Venta::query()->orderBy('id')->pluck('importe')->all());

        $this->post("/ventas/productos/{$producto->id}/stock", ['cantidad' => 20])->assertSessionHas('ok', 'Stock de «Medalla»: 26 unidades.');
        $this->post("/ventas/productos/{$producto->id}/stock", ['cantidad' => -100])->assertSessionHas('error');

        $segunda = Venta::query()->orderByDesc('id')->first();
        $this->delete("/ventas/{$segunda?->id}")->assertSessionHas('ok');
        $this->assertSame(27, $producto->fresh()?->stock);

        $this->get('/ventas')->assertOk()->assertSee('36,00');
        $this->post('/ventas/liquidar', ['anio_cofrade_id' => $this->anio->id, 'cuenta_id' => $cuenta->id])->assertSessionHas('ok', 'Pasados 36,00 € a tesorería.');
        $this->assertSame('36.00', Movimiento::query()->sole()->importe);
        $this->post('/ventas/liquidar', ['anio_cofrade_id' => $this->anio->id, 'cuenta_id' => $cuenta->id])->assertSessionHas('error', 'No hay ventas pendientes de pasar a tesorería.');
        $venta = Venta::query()->sole();
        $this->delete("/ventas/{$venta->id}")->assertSessionHas('error', 'Esta venta ya está pasada a tesorería y no se puede anular.');

        $this->put("/ventas/productos/{$producto->id}", ['nombre' => 'Medalla de hermano', 'precio' => 15])->assertRedirect('/ventas');
        $this->assertSame([false, 27], [$producto->fresh()?->activo, $producto->fresh()?->stock]);
        $this->post('/ventas', ['producto_id' => $producto->id, 'cantidad' => 1])->assertSessionHas('error', '«Medalla de hermano» no está a la venta.');
        $this->get('/ventas/exportar')->assertOk();

        $this->entrarComo('secretaria');
        $this->post('/ventas/liquidar', ['anio_cofrade_id' => $this->anio->id, 'cuenta_id' => $cuenta->id])->assertForbidden();
    }

    public function test_memoria_anual(): void
    {
        Hermano::factory()->create(['numero' => 1, 'anio_alta_id' => $this->anio->id]);
        Donativo::query()->create(['fecha' => now()->toDateString(), 'anio_cofrade_id' => $this->anio->id, 'donante' => 'Secreto', 'tipo' => 'especie', 'concepto' => 'Manto', 'anonimo' => true]);
        $this->entrarComo('admin');

        $this->get('/memoria')->assertOk()->assertSee('Bienhechores')->assertSee('Cuentas');
        $this->post('/memoria', ['anio_cofrade_id' => $this->anio->id, 'secciones' => []])->assertSessionHasErrors('secciones');
        $this->post('/memoria', ['anio_cofrade_id' => $this->anio->id, 'secciones' => array_keys(MemoriaAnualService::SECCIONES), 'presentacion' => 'Querido hermano'])
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $datos = app(MemoriaAnualService::class)->datos($this->anio, ['censo', 'bienhechores']);
        $this->assertSame(1, $datos['censo']['altas']);
        $this->assertSame([['nombre' => 'Anónimo', 'concepto' => 'Manto', 'destino' => null]], $datos['bienhechores']);

        $this->entrarComo('secretaria');
        $this->get('/memoria')->assertOk()->assertDontSee('value="cuentas"', false);
        $this->post('/memoria', ['anio_cofrade_id' => $this->anio->id, 'secciones' => ['cuentas']])->assertSessionHasErrors('secciones.0');

        $this->entrarComo('consulta');
        $this->get('/memoria')->assertForbidden();
    }

    private function recibo(Hermano $hermano, AnioCofrade $anio, string $estado, string $numero): ReciboCuota
    {
        return ReciboCuota::query()->create([
            'anio_cofrade_id' => $anio->id,
            'hermano_id' => $hermano->id,
            'numero' => $numero,
            'importe' => 20,
            'mayor_de_edad' => true,
            'forma_pago' => 'efectivo',
            'estado' => $estado,
        ]);
    }
}
