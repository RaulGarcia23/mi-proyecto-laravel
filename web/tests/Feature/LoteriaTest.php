<?php

namespace Tests\Feature;

use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Hermano;
use App\Models\Movimiento;
use App\Models\SorteoLoteria;
use App\Models\Talonario;
use App\Models\User;
use App\Services\LoteriaService;
use App\Support\Moneda;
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

        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 2, 'participaciones' => 10])->assertSessionHas('ok', 'Creadas 2 series.');
        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 1, 'participaciones' => 11])->assertSessionHasErrors('participaciones');
        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 1, 'participaciones' => 8])->assertSessionHas('ok');
        [$t1, $t2, $t3] = Talonario::query()->orderBy('numero')->get()->all();
        $this->assertSame([1, 2, 3, 8], [$t1->numero, $t2->numero, $t3->numero, $t3->participaciones]);

        $this->post("/loteria/talonarios/{$t1->id}/liquidar", ['devueltas' => 0, 'liquidado' => 10, 'fecha_liquidacion' => now()->toDateString()])->assertSessionHas('error', 'La serie nº 1 no está entregada a nadie.');
        $this->post("/loteria/talonarios/{$t1->id}/entregar", [])->assertSessionHas('error', 'Elige un hermano de la lista o escribe el nombre de quien se lleva la serie.');
        $this->post("/loteria/talonarios/{$t1->id}/entregar", ['numero_hermano' => 99])->assertSessionHas('error', 'No existe ningún hermano con el número 99.');
        $this->post("/loteria/talonarios/{$t1->id}/entregar", ['numero_hermano' => 7])->assertSessionHas('ok', 'Serie 1 entregada.');
        $this->post("/loteria/talonarios/{$t2->id}/entregar", ['responsable' => 'Bar Paco'])->assertSessionHas('ok');
        $this->assertSame([$hermano->id, null, now()->toDateString()], [$t1->fresh()?->hermano_id, $t1->fresh()?->responsable, $t1->fresh()?->fecha_entrega?->toDateString()]);

        $this->get('/gestion')->assertOk()->assertSee('2 series de lotería sin liquidar');

        $this->post("/loteria/talonarios/{$t1->id}/liquidar", ['devueltas' => 11, 'liquidado' => 0, 'fecha_liquidacion' => now()->toDateString()])->assertSessionHas('error', 'No se pueden devolver más de 10 décimos de la serie nº 1.');
        $this->post("/loteria/talonarios/{$t1->id}/liquidar", ['devueltas' => 2, 'liquidado' => 40, 'fecha_liquidacion' => now()->toDateString()])->assertSessionHas('ok');
        $this->post("/loteria/talonarios/{$t1->id}/anular")->assertSessionHas('error', 'La serie ya tiene dinero liquidado.');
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

        $this->delete("/loteria/{$sorteo->id}")->assertSessionHas('error', 'No se puede eliminar un sorteo con series ya liquidadas.');
    }

    public function test_series_que_no_empiezan_en_uno_y_entrega_desde_el_listado(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['numero' => 12, 'nombre' => 'Rosario', 'apellido1' => 'Ortega']);
        Hermano::factory()->deBaja()->create(['nombre' => 'Baldomero', 'apellido1' => 'Bajista']);
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Navidad', 'precio' => 5, 'donativo' => 1]);
        $this->entrarComo('tesoreria');

        $this->get("/loteria/{$sorteo->id}")->assertOk()->assertSee('Empieza en el nº')->assertSee('Ortega')->assertDontSee('Bajista');

        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 3, 'participaciones' => 10, 'desde' => 80])->assertSessionHas('ok', 'Creadas 3 series.');
        $this->assertSame([80, 81, 82], Talonario::query()->orderBy('numero')->pluck('numero')->all());
        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 2, 'participaciones' => 10, 'desde' => 82])->assertSessionHas('error', 'Ya existe la serie nº 82 en este sorteo.');
        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 2, 'participaciones' => 10])->assertSessionHas('ok');
        $this->assertSame([80, 81, 82, 83, 84], Talonario::query()->orderBy('numero')->pluck('numero')->all());

        [$t80, $t81] = Talonario::query()->orderBy('numero')->get()->all();
        $this->post("/loteria/talonarios/{$t80->id}/entregar", ['hermano_id' => $hermano->id])->assertSessionHas('ok', 'Serie 80 entregada.');
        $this->assertSame($hermano->id, $t80->fresh()?->hermano_id);
        $this->get("/loteria/{$sorteo->id}")->assertSee('ya tiene 1');

        $this->put("/loteria/talonarios/{$t81->id}", ['numero' => 80, 'participaciones' => 10])->assertSessionHas('error', 'Ya existe la serie nº 80 en este sorteo.');
        $this->put("/loteria/talonarios/{$t81->id}", ['numero' => 181, 'participaciones' => 11])->assertSessionHasErrors('participaciones');
        $this->put("/loteria/talonarios/{$t81->id}", ['numero' => 181, 'participaciones' => 8])->assertSessionHas('ok', 'Serie nº 181 guardada.');
        $this->assertSame([181, 8], [$t81->fresh()?->numero, $t81->fresh()?->participaciones]);

        $this->delete("/loteria/talonarios/{$t80->id}")->assertSessionHas('error', 'La serie 80 está entregada; anula antes la entrega.');
        $this->delete("/loteria/talonarios/{$t81->id}")->assertSessionHas('ok', 'Serie nº 181 eliminada.');

        $this->post("/loteria/{$sorteo->id}/renumerar", ['desde' => 1])->assertSessionHas('ok', 'Renumeradas 4 series empezando en el 1.');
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

        $this->get("/loteria/{$sorteo->id}")->assertOk()->assertSee('Entregar varias');
        $this->post("/loteria/{$sorteo->id}/entregar", ['hermano_id' => $hermano->id])->assertSessionHasErrors('ids');
        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$ajeno->id], 'hermano_id' => $hermano->id])->assertSessionHas('error', 'Marca al menos una serie.');
        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t80->id, $t81->id, $t82->id]])->assertSessionHas('error', 'Elige un hermano de la lista o escribe el nombre de quien se lleva la serie.');
        $this->assertSame(0, Talonario::query()->whereNotNull('fecha_entrega')->count());

        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t80->id, $t81->id, $t82->id, $ajeno->id], 'hermano_id' => $hermano->id])->assertSessionHas('ok', '3 series entregadas.');
        $this->assertSame([$hermano->id, $hermano->id, $hermano->id, null, null], [$t80->fresh()?->hermano_id, $t81->fresh()?->hermano_id, $t82->fresh()?->hermano_id, $t83->fresh()?->hermano_id, $ajeno->fresh()?->hermano_id]);
        $this->get("/loteria/{$sorteo->id}")->assertSee('ya tiene 3');

        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t82->id, $t83->id], 'responsable' => 'Bar Paco'])->assertSessionHas('error', 'La serie nº 82 está entregada; anula antes la entrega.');
        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t83->id], 'responsable' => 'Bar Paco'])->assertSessionHas('ok', '1 serie entregada.');

        $this->entrarComo('consulta');
        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$t83->id], 'hermano_id' => $hermano->id])->assertForbidden();
    }

    public function test_borrar_varios_talonarios_y_cambiar_cuantos_hay(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create();
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Navidad', 'precio' => 5, 'donativo' => 1]);
        $this->entrarComo('tesoreria');

        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 10, 'participaciones' => 10, 'desde' => 80])->assertSessionHas('ok');
        $talonarios = Talonario::query()->orderBy('numero')->get();
        $this->post("/loteria/talonarios/{$talonarios[1]->id}/entregar", ['hermano_id' => $hermano->id])->assertSessionHas('ok');

        $this->get("/loteria/{$sorteo->id}")->assertOk()->assertSee('Eliminar marcadas');
        $this->delete("/loteria/{$sorteo->id}/talonarios", [])->assertSessionHasErrors('ids');
        $this->delete("/loteria/{$sorteo->id}/talonarios", ['ids' => [$talonarios[0]->id, $talonarios[1]->id]])->assertSessionHas('error', 'La serie nº 81 está entregada; anula antes la entrega.');
        $this->delete("/loteria/{$sorteo->id}/talonarios", ['ids' => [$talonarios[0]->id, $talonarios[2]->id]])->assertSessionHas('ok', '2 series eliminadas.');
        $this->assertSame([81, 83, 84, 85, 86, 87, 88, 89], Talonario::query()->orderBy('numero')->pluck('numero')->all());

        $otro = SorteoLoteria::query()->create(['nombre' => 'Niño', 'precio' => 5, 'donativo' => 1]);
        $this->delete("/loteria/{$otro->id}/talonarios", ['ids' => [$talonarios[3]->id]])->assertSessionHas('error', 'Marca al menos una serie.');

        $datos = ['nombre' => 'Navidad', 'precio' => 5, 'donativo' => 1];
        $this->get("/loteria/{$sorteo->id}/editar")->assertOk()->assertSee('Número de series');
        $this->put("/loteria/{$sorteo->id}", $datos + ['talonarios' => 5])->assertSessionHas('ok', 'Sorteo actualizado. Quitadas 3 series.');
        $this->assertSame([81, 83, 84, 85, 86], Talonario::query()->orderBy('numero')->pluck('numero')->all());

        $this->put("/loteria/{$sorteo->id}", $datos + ['talonarios' => 7])->assertSessionHas('ok', 'Sorteo actualizado. Añadidas 2 series.');
        $this->assertSame([81, 83, 84, 85, 86, 87, 88], Talonario::query()->orderBy('numero')->pluck('numero')->all());
        $this->assertSame(10, Talonario::query()->where('numero', 88)->value('participaciones'));

        $this->put("/loteria/{$sorteo->id}", ['nombre' => 'Cambiado', 'precio' => 5, 'donativo' => 1, 'talonarios' => 0])
            ->assertSessionHas('error', 'Para dejar 0 hay que quitar las últimas, pero la serie nº 81 está entregada; anula antes la entrega.');
        $this->assertSame(['Navidad', 7], [$sorteo->fresh()?->nombre, Talonario::query()->where('sorteo_loteria_id', $sorteo->id)->count()]);
    }

    public function test_repartir_una_serie_resumen_por_persona_y_liquidar_varias(): void
    {
        $this->anioActualConImporte();
        $rosario = Hermano::factory()->create(['numero' => 12, 'nombre' => 'Rosario', 'apellido1' => 'Ortega', 'apellido2' => null]);
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Navidad', 'precio' => 20, 'donativo' => 3]);
        $this->entrarComo('tesoreria');

        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 3, 'participaciones' => 10, 'desde' => 1])->assertSessionHas('ok');
        [$s1, $s2, $s3] = Talonario::query()->orderBy('numero')->get()->all();

        $this->post("/loteria/talonarios/{$s1->id}/repartir", ['decimos' => 10])->assertSessionHas('error', 'Para repartir la serie nº 1 aparta entre 1 y 9 décimos.');
        $this->post("/loteria/talonarios/{$s1->id}/repartir", ['decimos' => 5])->assertSessionHas('ok');
        $parte = Talonario::query()->where('numero', 1)->whereKeyNot($s1->id)->sole();
        $this->assertSame([5, 5], [$s1->fresh()?->participaciones, $parte->participaciones]);

        $this->put("/loteria/talonarios/{$s1->id}", ['numero' => 1, 'participaciones' => 6])->assertSessionHas('error', 'Una serie no puede pasar de 10 décimos (las otras partes de la serie ya tienen 5).');
        $this->post("/loteria/{$sorteo->id}/entregar", ['ids' => [$s1->id, $s2->id], 'hermano_id' => $rosario->id])->assertSessionHas('ok', '2 series entregadas.');
        $this->post("/loteria/talonarios/{$parte->id}/entregar", ['responsable' => 'Bar Paco'])->assertSessionHas('ok');

        $resumen = app(LoteriaService::class)->resumen($sorteo->fresh() ?? $sorteo);
        $this->assertSame([3, 2], [$resumen['talonarios'], $resumen['entregados']]);
        $this->get('/loteria')->assertOk()->assertSee('<span class="badge text-bg-primary">3</span>', false);

        $porPersona = app(LoteriaService::class)->porPersona($sorteo->fresh() ?? $sorteo);
        $this->assertSame([2, 15], [$porPersona['h'.$rosario->id]['series'], $porPersona['h'.$rosario->id]['decimos']]);
        $this->assertSame([1, 5, 100.0], [$porPersona['rbar paco']['series'], $porPersona['rbar paco']['decimos'], $porPersona['rbar paco']['pendiente']]);

        $this->get("/loteria/{$sorteo->id}?persona=h{$rosario->id}")->assertOk()->assertSee('se ha llevado 2 series')->assertSee('repartida');
        $this->get("/loteria/{$sorteo->id}?persona=sin-entregar")->assertOk()->assertSee('1 serie');

        $this->post("/loteria/{$sorteo->id}/liquidar", ['fecha_liquidacion' => now()->toDateString()])->assertSessionHasErrors('ids');
        $this->post("/loteria/{$sorteo->id}/liquidar", ['ids' => [$s1->id, $s2->id], 'devueltas' => [$s2->id => 2], 'fecha_liquidacion' => now()->toDateString()])
            ->assertSessionHas('ok', '2 series liquidadas ('.Moneda::formatear(260).').');
        $this->assertSame(['100.00', 0, '160.00', 2], [$s1->fresh()?->liquidado, $s1->fresh()?->devueltas, $s2->fresh()?->liquidado, $s2->fresh()?->devueltas]);
        $this->post("/loteria/{$sorteo->id}/liquidar", ['ids' => [$s3->id], 'fecha_liquidacion' => now()->toDateString()])->assertSessionHas('error', 'La serie nº 3 no está entregada a nadie.');

        $this->post("/loteria/talonarios/{$s1->id}/repartir", ['decimos' => 2])->assertSessionHas('error', 'La serie nº 1 ya está liquidada; deshaz antes la liquidación.');
        $this->post("/loteria/talonarios/{$parte->id}/juntar")->assertSessionHas('error', 'Esta parte de la serie nº 1 está entregada; anula antes la entrega.');
        $this->post("/loteria/talonarios/{$parte->id}/anular")->assertSessionHas('ok');
        $this->post("/loteria/talonarios/{$parte->id}/juntar")->assertSessionHas('error', 'La serie nº 1 no tiene otra parte sin liquidar con la que juntarla.');

        $this->post("/loteria/talonarios/{$s3->id}/repartir", ['decimos' => 4])->assertSessionHas('ok');
        $otraParte = Talonario::query()->where('numero', 3)->whereKeyNot($s3->id)->sole();
        $this->post("/loteria/talonarios/{$otraParte->id}/juntar")->assertSessionHas('ok', 'Décimos devueltos a la serie nº 3.');
        $this->assertSame([10, 0], [$s3->fresh()?->participaciones, Talonario::query()->whereKey($otraParte->id)->count()]);

        $this->post("/loteria/{$sorteo->id}/renumerar", ['desde' => 50])->assertSessionHas('ok', 'Renumeradas 3 series empezando en el 50.');
        $this->assertSame([50, 50, 51, 52], Talonario::query()->orderBy('numero')->pluck('numero')->all());
    }

    public function test_editar_eliminar_y_permisos(): void
    {
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Niño', 'precio' => 5, 'donativo' => 1]);
        $this->entrarComo('consulta');
        $this->get("/loteria/{$sorteo->id}")->assertForbidden();
        $this->get("/loteria/{$sorteo->id}/exportar")->assertForbidden();
        $this->get('/loteria')->assertOk()->assertSee('Mi lotería')->assertDontSee('Niño');
        $this->get('/loteria/nuevo')->assertForbidden();
        $this->post("/loteria/{$sorteo->id}/talonarios", ['cantidad' => 1, 'participaciones' => 1])->assertForbidden();

        $this->entrarComo('admin');
        $this->get("/loteria/{$sorteo->id}/editar")->assertOk();
        $this->put("/loteria/{$sorteo->id}", ['nombre' => 'El Niño', 'precio' => 4, 'donativo' => 0.5])->assertRedirect("/loteria/{$sorteo->id}");
        $this->assertSame(['El Niño', '4.00'], [$sorteo->fresh()?->nombre, $sorteo->fresh()?->precio]);
        $this->delete("/loteria/{$sorteo->id}")->assertRedirect('/loteria');
        $this->assertSame(0, SorteoLoteria::query()->count());
    }

    public function test_secretaria_y_directiva_solo_ven_su_loteria(): void
    {
        $this->anioActualConImporte();
        $yo = Hermano::factory()->create(['numero' => 5, 'nombre' => 'Tomás', 'apellido1' => 'Propio']);
        $otro = Hermano::factory()->create(['numero' => 6, 'nombre' => 'Ajeno', 'apellido1' => 'Vecino']);
        $navidad = SorteoLoteria::query()->create(['nombre' => 'Navidad', 'precio' => 20, 'donativo' => 3, 'fecha_sorteo' => now()->addDays(9)->toDateString()]);
        SorteoLoteria::query()->create(['nombre' => 'El Niño', 'precio' => 20, 'donativo' => 3]);
        Talonario::query()->create(['sorteo_loteria_id' => $navidad->id, 'numero' => 14, 'participaciones' => 10, 'hermano_id' => $yo->id, 'fecha_entrega' => now()->toDateString(), 'devueltas' => 2, 'liquidado' => 100, 'fecha_liquidacion' => now()->toDateString()]);
        Talonario::query()->create(['sorteo_loteria_id' => $navidad->id, 'numero' => 15, 'participaciones' => 5, 'hermano_id' => $yo->id, 'fecha_entrega' => now()->toDateString(), 'devueltas' => 0, 'liquidado' => 0]);
        Talonario::query()->create(['sorteo_loteria_id' => $navidad->id, 'numero' => 16, 'participaciones' => 10, 'hermano_id' => $otro->id, 'fecha_entrega' => now()->toDateString(), 'devueltas' => 0, 'liquidado' => 0]);

        $resumen = app(LoteriaService::class)->deHermano($yo->id)->sole();
        $this->assertSame([15, 260.0, 100.0, 160.0], [$resumen['decimos'], $resumen['a_pagar'], $resumen['pagado'], $resumen['debe']]);
        $this->assertSame([14, 15], $resumen['series']->pluck('numero')->all());

        foreach (['consulta', 'secretaria'] as $rol) {
            User::query()->where('hermano_id', $yo->id)->update(['hermano_id' => null]);
            $usuario = $this->usuarioConRol($rol);
            $usuario->forceFill(['hermano_id' => $yo->id])->save();
            $this->actingAs($usuario->refresh(), 'web');

            $this->get('/loteria')->assertOk()->assertSee('Mi lotería')->assertSee('Navidad')->assertSee('Nº 14')->assertSee('Nº 15')
                ->assertDontSee('Nº 16')->assertDontSee('El Niño')->assertSee(Moneda::formatear(160));
            $this->get("/loteria/{$navidad->id}")->assertForbidden();
            $this->get('/gestion')->assertOk()->assertSee('Mi lotería')->assertDontSee('Resumen económico');
        }

        $this->entrarComo('tesoreria');
        $this->get('/loteria')->assertOk()->assertSee('El Niño')->assertDontSee('Mi lotería');
        $this->get("/loteria/{$navidad->id}")->assertOk()->assertSee('Vecino');
    }
}
