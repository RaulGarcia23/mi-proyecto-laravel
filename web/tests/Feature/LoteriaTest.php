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
        $this->post("/loteria/talonarios/{$t1->id}/entregar", [])->assertSessionHas('error', 'Elige un hermano de la lista o escribe el nombre de quien se lleva el talonario.');
        $this->post("/loteria/talonarios/{$t1->id}/entregar", ['numero_hermano' => 99])->assertSessionHas('error', 'No existe ningún hermano con el número 99.');
        $this->post("/loteria/talonarios/{$t1->id}/entregar", ['numero_hermano' => 7])->assertSessionHas('ok', 'Talonario 1 entregado.');
        $this->post("/loteria/talonarios/{$t2->id}/entregar", ['responsable' => 'Bar Paco'])->assertSessionHas('ok');
        $this->assertSame([$hermano->id, null, now()->toDateString()], [$t1->fresh()?->hermano_id, $t1->fresh()?->responsable, $t1->fresh()?->fecha_entrega?->toDateString()]);

        $this->get('/gestion')->assertOk()->assertSee('2 talonarios de lotería sin liquidar');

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

    public function test_series_que_no_empiezan_en_uno_y_entrega_desde_el_listado(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['numero' => 12, 'nombre' => 'Rosario', 'apellido1' => 'Ortega']);
        Hermano::factory()->deBaja()->create(['nombre' => 'Baldomero', 'apellido1' => 'Bajista']);
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Navidad', 'precio' => 5, 'donativo' => 1]);
        $this->entrarComo('tesoreria');

        $this->get("/loteria/{$sorteo->id}")->assertOk()->assertSee('Empieza en el nº')->assertSee('Ortega')->assertDontSee('Bajista');

        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 3, 'participaciones' => 10, 'desde' => 80])->assertSessionHas('ok', 'Creados 3 talonarios.');
        $this->assertSame([80, 81, 82], Talonario::query()->orderBy('numero')->pluck('numero')->all());
        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 2, 'participaciones' => 10, 'desde' => 82])->assertSessionHas('error', 'Ya existe el talonario nº 82 en este sorteo.');
        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 2, 'participaciones' => 10])->assertSessionHas('ok');
        $this->assertSame([80, 81, 82, 83, 84], Talonario::query()->orderBy('numero')->pluck('numero')->all());

        [$t80, $t81] = Talonario::query()->orderBy('numero')->get()->all();
        $this->post("/loteria/talonarios/{$t80->id}/entregar", ['hermano_id' => $hermano->id])->assertSessionHas('ok', 'Talonario 80 entregado.');
        $this->assertSame($hermano->id, $t80->fresh()?->hermano_id);
        $this->get("/loteria/{$sorteo->id}")->assertSee('ya tiene 1');

        $this->put("/loteria/talonarios/{$t81->id}", ['numero' => 80, 'participaciones' => 10])->assertSessionHas('error', 'Ya existe el talonario nº 80 en este sorteo.');
        $this->put("/loteria/talonarios/{$t81->id}", ['numero' => 181, 'participaciones' => 20])->assertSessionHas('ok', 'Talonario nº 181 guardado.');
        $this->assertSame([181, 20], [$t81->fresh()?->numero, $t81->fresh()?->participaciones]);

        $this->delete("/loteria/talonarios/{$t80->id}")->assertSessionHas('error', 'El talonario 80 está entregado; anula antes la entrega.');
        $this->delete("/loteria/talonarios/{$t81->id}")->assertSessionHas('ok', 'Talonario nº 181 eliminado.');

        $this->post("/loteria/{$sorteo->id}/renumerar", ['desde' => 1])->assertSessionHas('ok', 'Renumerados 4 talonarios empezando en el 1.');
        $this->assertSame([1, 2, 3, 4], Talonario::query()->orderBy('numero')->pluck('numero')->all());
        $this->assertSame(1, $t80->fresh()?->numero);
        $this->assertSame($hermano->id, $t80->fresh()?->hermano_id);

        $this->entrarComo('consulta');
        $this->put("/loteria/talonarios/{$t80->id}", ['numero' => 5, 'participaciones' => 10])->assertForbidden();
        $this->post("/loteria/{$sorteo->id}/renumerar", ['desde' => 5])->assertForbidden();
    }

    public function test_entregar_varios_talonarios_a_la_misma_persona(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['numero' => 12]);
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Navidad', 'precio' => 5, 'donativo' => 1]);
        $otro = SorteoLoteria::query()->create(['nombre' => 'El Niño', 'precio' => 5, 'donativo' => 1]);
        $this->entrarComo('tesoreria');

        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 4, 'participaciones' => 10, 'desde' => 80]);
        $this->post("/loteria/{$otro->id}/talonarios", ['cantidad' => 1, 'participaciones' => 10]);
        [$t80, $t81, $t82, $t83] = Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->orderBy('numero')->get()->all();
        $ajeno = Talonario::query()->where('sorteo_loteria_id', $otro->id)->sole();

        $this->get("/loteria/{$sorteo->id}")->assertOk()->assertSee('Entregar varios a una persona');
        $this->post("/loteria/{$sorteo->id}/entregar", ['hermano_id' => $hermano->id])->assertSessionHasErrors('ids');
        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$ajeno->id], 'hermano_id' => $hermano->id])->assertSessionHas('error', 'Marca al menos un talonario.');
        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t80->id, $t81->id, $t82->id]])->assertSessionHas('error', 'Elige un hermano de la lista o escribe el nombre de quien se lleva el talonario.');
        $this->assertSame(0, Talonario::query()->whereNotNull('fecha_entrega')->count());

        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t80->id, $t81->id, $t82->id, $ajeno->id], 'hermano_id' => $hermano->id])->assertSessionHas('ok', '3 talonarios entregados.');
        $this->assertSame([$hermano->id, $hermano->id, $hermano->id, null, null], [$t80->fresh()?->hermano_id, $t81->fresh()?->hermano_id, $t82->fresh()?->hermano_id, $t83->fresh()?->hermano_id, $ajeno->fresh()?->hermano_id]);
        $this->get("/loteria/{$sorteo->id}")->assertSee('ya tiene 3');

        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t82->id, $t83->id], 'responsable' => 'Bar Paco'])->assertSessionHas('error', 'El talonario nº 82 está entregado; anula antes la entrega.');
        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t83->id], 'responsable' => 'Bar Paco'])->assertSessionHas('ok', '1 talonario entregado.');

        $this->entrarComo('consulta');
        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t83->id], 'hermano_id' => $hermano->id])->assertForbidden();
    }

    public function test_borrar_varios_talonarios_y_cambiar_cuantos_hay(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create();
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Navidad', 'precio' => 5, 'donativo' => 1]);
        $this->entrarComo('tesoreria');

        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 10, 'participaciones' => 20, 'desde' => 80])->assertSessionHas('ok');
        $talonarios = Talonario::query()->orderBy('numero')->get();
        $this->post("/loteria/talonarios/{$talonarios[1]->id}/entregar", ['hermano_id' => $hermano->id])->assertSessionHas('ok');

        $this->get("/loteria/{$sorteo->id}")->assertOk()->assertSee('Eliminar marcados');
        $this->delete("/loteria/{$sorteo->id}/talonarios", [])->assertSessionHasErrors('ids');
        $this->delete("/loteria/{$sorteo->id}/talonarios", ['ids' => [$talonarios[0]->id, $talonarios[1]->id]])->assertSessionHas('error', 'El talonario nº 81 está entregado; anula antes la entrega.');
        $this->delete("/loteria/{$sorteo->id}/talonarios", ['ids' => [$talonarios[0]->id, $talonarios[2]->id]])->assertSessionHas('ok', '2 talonarios eliminados.');
        $this->assertSame([81, 83, 84, 85, 86, 87, 88, 89], Talonario::query()->orderBy('numero')->pluck('numero')->all());

        $otro = SorteoLoteria::query()->create(['nombre' => 'Niño', 'precio' => 5, 'donativo' => 1]);
        $this->delete("/loteria/{$otro->id}/talonarios", ['ids' => [$talonarios[3]->id]])->assertSessionHas('error', 'Marca al menos un talonario.');

        $datos = ['nombre' => 'Navidad', 'precio' => 5, 'donativo' => 1];
        $this->get("/loteria/{$sorteo->id}/editar")->assertOk()->assertSee('Número de talonarios');
        $this->put("/loteria/{$sorteo->id}", $datos + ['talonarios' => 5])->assertSessionHas('ok', 'Sorteo actualizado. Quitados 3 talonarios.');
        $this->assertSame([81, 83, 84, 85, 86], Talonario::query()->orderBy('numero')->pluck('numero')->all());

        $this->put("/loteria/{$sorteo->id}", $datos + ['talonarios' => 7])->assertSessionHas('ok', 'Sorteo actualizado. Añadidos 2 talonarios.');
        $this->assertSame([81, 83, 84, 85, 86, 87, 88], Talonario::query()->orderBy('numero')->pluck('numero')->all());
        $this->assertSame(20, Talonario::query()->where('numero', 88)->value('participaciones'));

        $this->put("/loteria/{$sorteo->id}", ['nombre' => 'Cambiado', 'precio' => 5, 'donativo' => 1, 'talonarios' => 0])
            ->assertSessionHas('error', 'Para dejar 0 hay que quitar los últimos, pero el talonario nº 81 está entregado; anula antes la entrega.');
        $this->assertSame(['Navidad', 7], [$sorteo->fresh()?->nombre, Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->count()]);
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
