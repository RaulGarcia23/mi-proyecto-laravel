<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Hermano;
use App\Models\Movimiento;
use App\Models\Papeleta;
use App\Models\Reunion;
use App\Models\SitioCortejo;
use App\Models\Trono;
use App\Services\CostaleroService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PapeletasYCostalerosTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    private Trono $palio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
        $this->palio = Trono::query()->create(['nombre' => 'Palio']);
        SitioCortejo::query()->where('nombre', 'Cirio')->update(['precio' => 3, 'plazas' => 1]);
        SitioCortejo::query()->where('nombre', 'Cruz de guía')->update(['precio' => 2]);
    }

    public function test_emitir_papeletas_con_sus_reglas(): void
    {
        $uno = Hermano::factory()->create(['numero' => 1]);
        $dos = Hermano::factory()->create(['numero' => 2]);
        Hermano::factory()->deBaja()->create(['numero' => 3]);
        $cirio = SitioCortejo::query()->where('nombre', 'Cirio')->sole();
        $cruz = SitioCortejo::query()->where('nombre', 'Cruz de guía')->sole();
        $this->entrarComo('secretaria');

        $this->get('/papeletas')->assertOk()->assertSee('Papeletas de sitio');
        $base = ['anio_cofrade_id' => $this->anio->id];

        $this->post('/papeletas', $base + ['numero' => 1, 'sitio_cortejo_id' => $cirio->id])->assertSessionHas('error', 'El sitio «Cirio» necesita indicar el paso.');
        $this->post('/papeletas', $base + ['numero' => 1, 'sitio_cortejo_id' => $cirio->id, 'trono_id' => $this->palio->id, 'tramo' => 2])->assertSessionHas('ok', "Papeleta nº 1: {$uno->nombre_completo} · Cirio.");
        $this->post('/papeletas', $base + ['numero' => 1, 'sitio_cortejo_id' => $cruz->id])->assertSessionHas('error', "{$uno->nombre_completo} ya tiene papeleta de sitio este año.");
        $this->post('/papeletas', $base + ['numero' => 2, 'sitio_cortejo_id' => $cirio->id, 'trono_id' => $this->palio->id])->assertSessionHas('error', 'No quedan plazas de «Cirio» (1 en total).');
        $this->post('/papeletas', $base + ['numero' => 3, 'sitio_cortejo_id' => $cruz->id])->assertSessionHas('error', 'El hermano nº 3 está de baja.');
        $this->post('/papeletas', $base + ['numero' => 99, 'sitio_cortejo_id' => $cruz->id])->assertSessionHas('error', 'No existe ningún hermano con el número 99.');
        $this->post('/papeletas', $base + ['numero' => 2, 'sitio_cortejo_id' => $cruz->id, 'trono_id' => $this->palio->id, 'pagada' => '1'])->assertSessionHas('ok');

        [$p1, $p2] = Papeleta::query()->orderBy('numero')->get()->all();
        $this->assertSame([1, '3.00', $this->palio->id, 2, false], [$p1->numero, $p1->importe, $p1->trono_id, $p1->tramo, $p1->pagada]);
        $this->assertSame([2, $dos->id, '2.00', null, true, now()->toDateString()], [$p2->numero, $p2->hermano_id, $p2->importe, $p2->trono_id, $p2->pagada, $p2->fecha_pago?->toDateString()]);

        $this->get('/papeletas?pagada=0')->assertOk()->assertSee($uno->nombre_listado)->assertDontSee($dos->nombre_listado);
        $this->get('/gestion')->assertOk()->assertSee('1 papeleta de sitio sin pagar');

        $this->post('/papeletas/pagar', $base + ['ids' => [$p1->id, $p2->id]])->assertSessionHas('ok', '1 papeleta marcada como pagada.');
        $this->assertTrue($p1->fresh()?->pagada);

        $this->get("/papeletas/{$p1->id}/editar")->assertOk();
        $this->put("/papeletas/{$p1->id}", ['sitio_cortejo_id' => $cirio->id, 'trono_id' => '', 'importe' => 5])->assertSessionHas('error', 'El sitio «Cirio» necesita indicar el paso.');
        $this->put("/papeletas/{$p1->id}", ['sitio_cortejo_id' => $cirio->id, 'trono_id' => $this->palio->id, 'importe' => 5, 'observaciones' => 'Promesa'])->assertRedirect();
        $p1->refresh();
        $this->assertSame(['5.00', false, null, 'Promesa'], [$p1->importe, $p1->pagada, $p1->fecha_pago, $p1->observaciones]);

        $this->delete("/papeletas/{$p2->id}")->assertSessionHas('ok', 'Papeleta nº 2 anulada.');
        $this->assertSame(1, Papeleta::query()->count());
    }

    public function test_costaleros_impresos_e_ingreso_en_tesoreria(): void
    {
        $costalero = Hermano::factory()->create(['numero' => 1, 'costalero' => true, 'trono_id' => $this->palio->id, 'altura_cm' => 178, 'trabajadera' => 2, 'puesto_costalero' => 'patero']);
        Hermano::factory()->create(['numero' => 2, 'costalero' => true, 'altura_cm' => 170]);
        $cuenta = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 0]);
        CategoriaMovimiento::query()->create(['nombre' => 'Papeletas de sitio', 'tipo' => 'ingreso']);
        $this->entrarComo('admin');
        $base = ['anio_cofrade_id' => $this->anio->id];

        $this->post('/papeletas/costaleros', $base)->assertSessionHas('ok', 'Creadas 2 papeletas de costalero.');
        $this->post('/papeletas/costaleros', $base)->assertSessionHas('ok', 'Todos los costaleros ya tenían papeleta.');
        $this->assertSame($this->palio->id, Papeleta::query()->where('hermano_id', $costalero->id)->value('trono_id'));

        $this->get('/papeletas/imprimir')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/papeletas/cortejo')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/papeletas/cortejo?formato=xlsx')->assertOk();
        $this->get('/papeletas/'.Papeleta::query()->value('id').'/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->post('/papeletas/ingreso', $base + ['cuenta_id' => $cuenta->id])->assertSessionHas('error', 'No hay papeletas cobradas.');
        $cruz = SitioCortejo::query()->where('nombre', 'Cruz de guía')->sole();
        Hermano::factory()->create(['numero' => 3]);
        $this->post('/papeletas', $base + ['numero' => 3, 'sitio_cortejo_id' => $cruz->id, 'pagada' => '1'])->assertSessionHas('ok');
        $this->post('/papeletas/ingreso', $base + ['cuenta_id' => $cuenta->id])->assertSessionHas('ok');
        $this->assertSame(['2.00', 'ingreso', 'Papeletas de sitio '.$this->anio->nombre], [Movimiento::query()->sole()->importe, Movimiento::query()->sole()->tipo, Movimiento::query()->sole()->concepto]);
        $this->post('/papeletas/ingreso', $base + ['cuenta_id' => $cuenta->id])->assertSessionHas('error', 'La recaudación de las papeletas ya está registrada en tesorería.');

        $ensayo = Reunion::query()->create(['anio_cofrade_id' => $this->anio->id, 'fecha' => now()->toDateString(), 'titulo' => 'Primer ensayo', 'tipo' => 'ensayo']);
        $ensayo->asistentes()->attach($costalero->id, ['edad' => 30, 'sorteo' => false]);

        $this->get('/costaleros')->assertOk()->assertSee('Palio')->assertSee('Sin paso asignado')->assertSee('Patero')->assertSee('178 cm');
        $this->get("/costaleros?trono_id={$this->palio->id}")->assertOk()->assertSee($costalero->nombre_listado)->assertDontSee('Sin paso asignado');
        $this->get('/costaleros/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame([$costalero->id => 1], app(CostaleroService::class)->asistencias($this->anio));
    }

    public function test_datos_de_la_estacion_y_permisos(): void
    {
        $this->entrarComo('secretaria');
        $this->put('/papeletas/estacion', ['anio_cofrade_id' => $this->anio->id, 'fecha' => now()->addDays(3)->toDateString(), 'hora_salida' => '19:30'])->assertSessionHas('ok');
        $this->get('/agenda?mes='.now()->addDays(3)->format('Y-m'))->assertOk()->assertSee('Estación de penitencia');

        $this->entrarComo('consulta');
        $this->get('/papeletas')->assertOk();
        $this->post('/papeletas', ['anio_cofrade_id' => $this->anio->id, 'numero' => 1, 'sitio_cortejo_id' => 1])->assertForbidden();
        $this->get('/costaleros')->assertOk();
    }
}
