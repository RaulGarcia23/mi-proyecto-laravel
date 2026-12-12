<?php

namespace Tests\Feature;

use App\DAO\Contracts\PresupuestoDaoInterface;
use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\PartidaPresupuesto;
use App\Models\User;
use App\Services\PresupuestoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresupuestoTest extends TestCase
{
    use RefreshDatabase;

    public function test_previsto_frente_a_real_y_copia_al_anio_siguiente(): void
    {
        $anio = $this->anioActualConImporte();
        $cuenta = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 0]);
        $cuotas = CategoriaMovimiento::query()->create(['nombre' => 'Cuotas', 'tipo' => 'ingreso']);
        $flores = CategoriaMovimiento::query()->create(['nombre' => 'Flores', 'tipo' => 'gasto']);
        $cera = CategoriaMovimiento::query()->create(['nombre' => 'Cera', 'tipo' => 'gasto']);
        $mov = fn (CategoriaMovimiento $c, float $importe, string $estado = 'pagado') => Movimiento::factory()->create([
            'tipo' => $c->tipo, 'categoria_id' => $c->id, 'importe' => $importe, 'estado' => $estado, 'cuenta_id' => $cuenta->id, 'anio_cofrade_id' => $anio->id, 'fecha' => now()->toDateString(),
        ]);
        $mov($flores, 150);
        $mov($cera, 20);
        $mov($cera, 500, 'pendiente');
        $mov($cuotas, 800);
        $this->entrarComo('tesoreria');

        $this->get('/tesoreria/presupuesto')->assertOk()->assertSee('Todavía no hay presupuesto')->assertSee('Hacer el presupuesto');
        $this->get('/tesoreria/presupuesto?editar=1')->assertOk()->assertSee('name="importes['.$flores->id.']"', false);
        $this->put('/tesoreria/presupuesto', ['anio_cofrade_id' => $anio->id, 'importes' => [$cuotas->id => '1000', $flores->id => '100', $cera->id => '50', 9999 => '5']])
            ->assertRedirect('/tesoreria/presupuesto?anio_cofrade_id='.$anio->id);
        $this->assertSame(3, PartidaPresupuesto::query()->count());

        $informe = app(PresupuestoService::class)->informe($anio);
        $this->assertSame([1000.0, 800.0, 150.0, 170.0, 850.0, 630.0, 1], [
            $informe['totales']['ingresos_previstos'], $informe['totales']['ingresos_reales'], $informe['totales']['gastos_previstos'],
            $informe['totales']['gastos_reales'], $informe['totales']['resultado_previsto'], $informe['totales']['resultado_real'], $informe['superadas'],
        ]);
        $fila = collect($informe['gastos'])->firstWhere('categoria.id', $flores->id);
        $this->assertSame([100.0, 150.0, 50.0, 150.0], [$fila['previsto'], $fila['real'], $fila['desviacion'], $fila['porcentaje']]);

        $this->get('/tesoreria/presupuesto')->assertOk()->assertSee('150 %');
        $this->get('/gestion')->assertOk()->assertSee('1 partida de gasto supera lo previsto');
        $this->get('/tesoreria/presupuesto/exportar')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/tesoreria/presupuesto/exportar?formato=xlsx')->assertOk();

        $this->post('/tesoreria/presupuesto/copiar', ['anio_cofrade_id' => $anio->id, 'origen' => 'presupuesto'])->assertSessionHas('error', 'No existe el año cofrade anterior.');

        $siguiente = AnioCofrade::factory()->create(['anio_inicio' => $anio->anio_inicio + 1]);
        $this->post('/tesoreria/presupuesto/copiar', ['anio_cofrade_id' => $siguiente->id, 'origen' => 'presupuesto'])->assertSessionHas('ok', 'Copiadas 3 partidas. Revisa los importes y guarda.');
        $this->post('/tesoreria/presupuesto/copiar', ['anio_cofrade_id' => $siguiente->id, 'origen' => 'real'])->assertSessionHas('ok');
        $this->assertSame([$cuotas->id => 800.0, $flores->id => 150.0, $cera->id => 20.0], app(PresupuestoDaoInterface::class)->deAnio($siguiente->id));

        $this->put('/tesoreria/presupuesto', ['anio_cofrade_id' => $siguiente->id, 'importes' => [$cera->id => '0']])->assertRedirect();
        $this->assertSame(2, PartidaPresupuesto::query()->where('anio_cofrade_id', $siguiente->id)->count());
    }

    public function test_permisos(): void
    {
        $this->anioActualConImporte();

        $this->entrarComo('secretaria');
        $this->get('/tesoreria/presupuesto')->assertForbidden();

        $usuario = User::factory()->create();
        $usuario->givePermissionTo('tesoreria.ver');
        $this->actingAs($usuario);
        $this->get('/tesoreria/presupuesto')->assertOk()->assertDontSee('Hacer el presupuesto');
        $this->put('/tesoreria/presupuesto', ['anio_cofrade_id' => 1])->assertForbidden();
    }
}
