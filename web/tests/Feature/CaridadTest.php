<?php

namespace Tests\Feature;

use App\Models\Ayuda;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Services\CaridadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaridadTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrar_ayudas_resumen_y_memoria(): void
    {
        $anio = $this->anioActualConImporte();
        $cuenta = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 0]);
        CategoriaMovimiento::query()->create(['nombre' => 'Flores', 'tipo' => 'gasto']);
        $caridad = CategoriaMovimiento::query()->create(['nombre' => 'Caridad', 'tipo' => 'gasto']);
        $this->entrarComo('tesoreria');

        $this->get('/caridad/nueva')->assertOk()->assertSee('Cáritas parroquial');
        $this->post('/caridad', ['fecha' => now()->toDateString(), 'tipo' => 'economica', 'destinatario' => 'Familia 3', 'registrar_gasto' => '1', 'cuenta_id' => $cuenta->id])
            ->assertSessionHas('error', 'Para apuntarla como gasto en tesorería indica el importe.');
        $this->post('/caridad', ['fecha' => now()->toDateString(), 'tipo' => 'economica', 'destinatario' => 'Familia 3', 'entidad' => 'Cáritas parroquial', 'importe' => 150, 'registrar_gasto' => '1', 'cuenta_id' => $cuenta->id])
            ->assertSessionHas('ok', 'Ayuda registrada y apuntada como gasto en tesorería.');
        $this->post('/caridad', ['fecha' => now()->toDateString(), 'tipo' => 'alimentos', 'destinatario' => 'Familia 3', 'importe' => 40.5, 'descripcion' => 'Lote de Navidad'])->assertSessionHas('ok', 'Ayuda registrada.');
        $this->post('/caridad', ['fecha' => now()->toDateString(), 'tipo' => 'donativo', 'destinatario' => 'Banco de Alimentos', 'entidad' => 'Banco de Alimentos'])->assertSessionHas('ok');
        $this->post('/caridad', ['fecha' => now()->addDay()->toDateString(), 'tipo' => 'otra', 'destinatario' => 'X'])->assertSessionHasErrors('fecha');

        $movimiento = Movimiento::query()->sole();
        $this->assertSame(['gasto', '150.00', $caridad->id, 'Caridad: Ayuda económica · Cáritas parroquial'], [$movimiento->tipo, $movimiento->importe, $movimiento->categoria_id, $movimiento->concepto]);
        $this->assertSame($movimiento->id, Ayuda::query()->where('tipo', 'economica')->value('movimiento_id'));

        $this->get('/caridad')->assertOk()->assertSee('190,50')->assertSee('Lote de Navidad');
        $resumen = app(CaridadService::class)->resumen(Ayuda::query()->get());
        $this->assertSame([190.5, 3, 2], [$resumen['total'], $resumen['numero'], $resumen['destinatarios']]);
        $this->get('/caridad?tipo=alimentos')->assertOk()->assertSee('Lote de Navidad')->assertDontSee('Cáritas parroquial ·');
        $this->get('/caridad?q=banco')->assertOk()->assertDontSee('Lote de Navidad');

        $memoria = $this->get('/caridad/memoria')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringNotContainsString('Familia 3', (string) $memoria->getContent());
        $this->get('/caridad/memoria?detalle=1')->assertOk();
        $this->get('/caridad/memoria?formato=xlsx')->assertOk();

        $ayuda = Ayuda::query()->where('tipo', 'alimentos')->sole();
        $this->get("/caridad/{$ayuda->id}/editar")->assertOk();
        $this->put("/caridad/{$ayuda->id}", ['fecha' => now()->toDateString(), 'tipo' => 'ropa', 'destinatario' => 'Familia 4'])->assertRedirect('/caridad?anio_cofrade_id='.$anio->id);
        $this->assertSame(['ropa', 'Familia 4', null], [$ayuda->fresh()?->tipo, $ayuda->fresh()?->destinatario, $ayuda->fresh()?->importe]);

        $economica = Ayuda::query()->where('tipo', 'economica')->sole();
        $this->delete("/caridad/{$economica->id}")->assertSessionHas('ok', 'Ayuda eliminada. El gasto de tesorería se mantiene; bórralo allí si hace falta.');
        $this->assertSame(1, Movimiento::query()->count());
    }

    public function test_permisos(): void
    {
        $anio = $this->anioActualConImporte();
        $ayuda = Ayuda::query()->create(['fecha' => now()->toDateString(), 'anio_cofrade_id' => $anio->id, 'tipo' => 'ropa', 'destinatario' => 'Familia 1']);

        $this->entrarComo('consulta');
        $this->get('/caridad')->assertForbidden();
        $this->get('/caridad/memoria')->assertForbidden();

        $this->entrarComo('secretaria');
        $this->get('/caridad')->assertOk()->assertSee('Familia 1');
        $this->get('/caridad/nueva')->assertOk()->assertDontSee('Apuntarla también como gasto');
        $this->delete("/caridad/{$ayuda->id}")->assertRedirect();
    }
}
