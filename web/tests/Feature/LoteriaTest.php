<?php

namespace Tests\Feature;

use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Hermano;
use App\Models\Movimiento;
use App\Models\SorteoLoteria;
use App\Models\Talonario;
use App\Services\LoteriaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoteriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_talonarios_entrega_liquidacion_e_ingreso(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['numero' => 7]);
        $cuenta = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 0]);
        CategoriaMovimiento::query()->create(['nombre' => 'Lotería', 'tipo' => 'ingreso']);
        $this->entrarComo('tesoreria');

        $this->get('/loteria/nuevo')->assertOk()->assertSee('Lotería de Navidad');
        $this->post('/loteria', ['nombre' => 'Navidad', 'precio' => 5, 'donativo' => 6])->assertSessionHasErrors('donativo');
        $this->post('/loteria', ['nombre' => 'Navidad', 'numeros' => '12345', 'fecha_sorteo' => now()->addDays(5)->toDateString(), 'precio' => 5, 'donativo' => 1])->assertRedirect();
        $sorteo = SorteoLoteria::query()->sole();

        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 2, 'participaciones' => 10])->assertSessionHas('ok', 'Creados 2 talonarios.');
        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 1, 'participaciones' => 20])->assertSessionHas('ok');
        [$t1, $t2, $t3] = Talonario::query()->orderBy('numero')->get()->all();
        $this->assertSame([1, 2, 3, 20], [$t1->numero, $t2->numero, $t3->numero, $t3->participaciones]);

        $this->post("/loteria/talonarios/{$t1->id}/liquidar", ['devueltas' => 0, 'liquidado' => 10, 'fecha_liquidacion' => now()->toDateString()])->assertSessionHas('error', 'El talonario no está entregado a nadie.');
        $this->post("/loteria/talonarios/{$t1->id}/entregar", [])->assertSessionHas('error', 'Indica el nº de hermano o el nombre de quien se lleva el talonario.');
        $this->post("/loteria/talonarios/{$t1->id}/entregar", ['numero_hermano' => 99])->assertSessionHas('error', 'No existe ningún hermano con el número 99.');
        $this->post("/loteria/talonarios/{$t1->id}/entregar", ['numero_hermano' => 7])->assertSessionHas('ok', 'Talonario 1 entregado.');
        $this->post("/loteria/talonarios/{$t2->id}/entregar", ['responsable' => 'Bar Paco'])->assertSessionHas('ok');
        $this->assertSame([$hermano->id, null, now()->toDateString()], [$t1->fresh()?->hermano_id, $t1->fresh()?->responsable, $t1->fresh()?->fecha_entrega?->toDateString()]);

        $this->get('/')->assertOk()->assertSee('2 talonarios de lotería sin liquidar');

        $this->post("/loteria/talonarios/{$t1->id}/liquidar", ['devueltas' => 11, 'liquidado' => 0, 'fecha_liquidacion' => now()->toDateString()])->assertSessionHas('error', 'No se pueden devolver más de 10 participaciones.');
        $this->post("/loteria/talonarios/{$t1->id}/liquidar", ['devueltas' => 2, 'liquidado' => 40, 'fecha_liquidacion' => now()->toDateString()])->assertSessionHas('ok');
        $this->post("/loteria/talonarios/{$t1->id}/anular")->assertSessionHas('error', 'El talonario ya tiene dinero liquidado.');
        $this->post("/loteria/talonarios/{$t2->id}/anular")->assertSessionHas('ok');
        $this->assertNull($t2->fresh()?->responsable);

        $resumen = app(LoteriaService::class)->resumen($sorteo->fresh() ?? $sorteo);
        $this->assertSame([3, 1, 8, 40.0, 40.0, 0.0, 8.0], [$resumen['talonarios'], $resumen['entregados'], $resumen['vendidas'], $resumen['a_liquidar'], $resumen['liquidado'], $resumen['pendiente'], $resumen['beneficio']]);

        $this->get("/loteria/{$sorteo->id}")->assertOk()->assertSee($hermano->nombre_completo)->assertSee('Liquidado');
        $this->get('/loteria')->assertOk()->assertSee('Navidad');
        $this->get("/loteria/{$sorteo->id}/exportar")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/loteria/{$sorteo->id}/exportar?formato=xlsx")->assertOk();

        $this->post("/loteria/{$sorteo->id}/ingreso", ['cuenta_id' => $cuenta->id])->assertSessionHas('ok');
        $this->assertSame(['40.00', 'Navidad'], [Movimiento::query()->sole()->importe, Movimiento::query()->sole()->concepto]);
        $this->post("/loteria/{$sorteo->id}/ingreso", ['cuenta_id' => $cuenta->id])->assertSessionHas('error', 'El dinero de este sorteo ya está registrado en tesorería.');

        $this->delete("/loteria/{$sorteo->id}")->assertSessionHas('error', 'No se puede eliminar un sorteo con talonarios ya liquidados.');
    }

    public function test_editar_eliminar_y_permisos(): void
    {
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Niño', 'precio' => 5, 'donativo' => 1]);
        $this->entrarComo('consulta');
        $this->get("/loteria/{$sorteo->id}")->assertOk()->assertDontSee('Añadir talonarios');
        $this->get('/loteria/nuevo')->assertForbidden();
        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 1, 'participaciones' => 1])->assertForbidden();

        $this->entrarComo('admin');
        $this->get("/loteria/{$sorteo->id}/editar")->assertOk();
        $this->put("/loteria/{$sorteo->id}", ['nombre' => 'El Niño', 'precio' => 4, 'donativo' => 0.5])->assertRedirect("/loteria/{$sorteo->id}");
        $this->assertSame(['El Niño', '4.00'], [$sorteo->fresh()?->nombre, $sorteo->fresh()?->precio]);
        $this->delete("/loteria/{$sorteo->id}")->assertRedirect('/loteria');
        $this->assertSame(0, SorteoLoteria::query()->count());
    }
}
