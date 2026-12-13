<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Models\ReciboCuota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CobroCuotasTest extends TestCase
{
    use RefreshDatabase;

    public const IBAN = 'ES9121000418450200051332';

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte(20, 10);
        $this->entrarComo('tesoreria');
    }

    public function test_generar_recibos_una_sola_vez_por_hermano(): void
    {
        $domiciliado = Hermano::factory()->edad(40)->create(['numero' => 1, 'iban' => self::IBAN, 'anio_alta_id' => $this->anio->id]);
        $menor = Hermano::factory()->edad(10)->create(['numero' => 2, 'anio_alta_id' => $this->anio->id]);
        Hermano::factory()->deBaja()->create(['numero' => 3, 'anio_alta_id' => $this->anio->id]);

        $this->get('/cuotas/cobro')->assertOk()->assertSee('Generar recibos');
        $this->post('/cuotas/cobro/generar', ['anio_cofrade_id' => $this->anio->id])->assertSessionHas('ok', "Generados 2 recibos de {$this->anio->nombre}.");

        $recibos = ReciboCuota::query()->orderBy('numero')->get();
        $this->assertCount(2, $recibos);
        $this->assertSame([$domiciliado->id, 'domiciliacion', '20.00', true], [$recibos[0]->hermano_id, $recibos[0]->forma_pago, $recibos[0]->importe, $recibos[0]->mayor_de_edad]);
        $this->assertSame([$menor->id, 'efectivo', '10.00', false], [$recibos[1]->hermano_id, $recibos[1]->forma_pago, $recibos[1]->importe, $recibos[1]->mayor_de_edad]);
        $this->assertSame("{$this->anio->anio_inicio}-00001", $recibos[0]->numero);

        Hermano::factory()->edad(40)->create(['numero' => 4, 'anio_alta_id' => $this->anio->id]);
        $this->post('/cuotas/cobro/generar', ['anio_cofrade_id' => $this->anio->id])->assertSessionHas('ok', "Generados 1 recibos de {$this->anio->nombre}.");
        $this->post('/cuotas/cobro/generar', ['anio_cofrade_id' => $this->anio->id])->assertSessionHas('ok', 'Todos los hermanos activos ya tenían su recibo.');
        $this->assertSame(3, ReciboCuota::query()->count());

        $this->get('/cuotas/cobro')->assertOk()->assertSee($domiciliado->nombre_listado);
        $this->get('/cuotas/cobro?estado=pendiente&forma_pago=efectivo&q=2')->assertOk()->assertSee($menor->nombre_listado)->assertDontSee($domiciliado->nombre_listado);
        $this->get('/cuotas/cobro/exportar')->assertOk();
        $this->get('/cuotas')->assertOk()->assertSee('Cobro de '.$this->anio->nombre);
    }

    public function test_cobrar_devolver_anular_y_volver_a_pendiente(): void
    {
        [$a, $b, $c] = $this->recibos(3);

        $this->post('/cuotas/cobro/cobrar', ['ids' => [$a->id, $b->id], 'fecha' => now()->toDateString(), 'forma_pago' => 'bizum'])->assertSessionHas('ok', '2 recibos marcados como cobrados.');
        $this->assertSame(['cobrado', 'bizum'], [$a->fresh()?->estado, $a->fresh()?->forma_pago]);
        $this->post('/cuotas/cobro/cobrar', ['ids' => [$a->id], 'fecha' => now()->toDateString()])->assertSessionHas('ok', '0 recibos marcados como cobrados.');
        $this->post('/cuotas/cobro/cobrar', ['ids' => [], 'fecha' => now()->toDateString()])->assertSessionHasErrors('ids');
        $this->post('/cuotas/cobro/cobrar', ['ids' => [$c->id], 'fecha' => now()->addDay()->toDateString()])->assertSessionHasErrors('fecha');

        $this->post("/cuotas/cobro/{$c->id}/devolver", ['fecha' => now()->toDateString(), 'motivo' => 'AM04'])->assertSessionHas('error');
        $this->post("/cuotas/cobro/{$a->id}/devolver", ['fecha' => now()->toDateString(), 'motivo' => 'AM04'])->assertSessionHas('ok');
        $a->refresh();
        $this->assertSame(['devuelto', 'AM04', null], [$a->estado, $a->motivo_devolucion, $a->fecha_cobro]);
        $this->assertSame('Fondos insuficientes', $a->motivoDevolucionNombre());

        $this->post("/cuotas/cobro/{$b->id}/anular")->assertSessionHas('error');
        $this->post("/cuotas/cobro/{$c->id}/anular", ['observaciones' => 'Exento'])->assertSessionHas('ok');
        $this->assertSame(['anulado', 'Exento'], [$c->fresh()?->estado, $c->fresh()?->observaciones]);

        $this->post("/cuotas/cobro/{$b->id}/pendiente")->assertSessionHas('ok');
        $this->assertSame(['pendiente', null], [$b->fresh()?->estado, $b->fresh()?->fecha_cobro]);
    }

    public function test_cambiar_forma_de_pago(): void
    {
        [$recibo] = $this->recibos(1);

        $this->post("/cuotas/cobro/{$recibo->id}/forma-pago", ['forma_pago' => 'domiciliacion'])->assertSessionHas('error');
        $this->post("/cuotas/cobro/{$recibo->id}/forma-pago", ['forma_pago' => 'transferencia'])->assertSessionHas('ok');
        $this->assertSame('transferencia', $recibo->fresh()?->forma_pago);
    }

    public function test_morosos_de_anios_anteriores_y_devueltos(): void
    {
        $anterior = AnioCofrade::factory()->create(['anio_inicio' => $this->anio->anio_inicio - 1]);
        $hermano = Hermano::factory()->create(['numero' => 50, 'anio_alta_id' => $anterior->id]);
        $alDia = Hermano::factory()->create(['numero' => 51, 'anio_alta_id' => $anterior->id]);
        $this->recibo($hermano, $anterior, 'pendiente');
        $this->recibo($hermano, $this->anio, 'pendiente');
        $this->recibo($alDia, $this->anio, 'pendiente');
        $this->recibo($alDia, $anterior, 'cobrado');

        $this->get('/cuotas/morosos')->assertOk()->assertSee($hermano->nombre_listado)->assertDontSee($alDia->nombre_listado);
        $this->get('/cuotas/morosos?incluir_actual=1')->assertOk()->assertSee($alDia->nombre_listado);
        $this->get('/cuotas/morosos?formato=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/cuotas/morosos?formato=xlsx')->assertOk();
    }

    public function test_ni_secretaria_ni_la_directiva_ven_los_cobros(): void
    {
        [$recibo] = $this->recibos(1);

        foreach (['consulta', 'secretaria'] as $rol) {
            $this->entrarComo($rol);
            $this->get('/cuotas/cobro')->assertForbidden();
            $this->post('/cuotas/cobro/cobrar', ['ids' => [$recibo->id], 'fecha' => now()->toDateString()])->assertForbidden();
            $this->post('/cuotas/cobro/generar', ['anio_cofrade_id' => $this->anio->id])->assertForbidden();
        }
    }

    /** @return list<ReciboCuota> */
    private function recibos(int $cuantos): array
    {
        $recibos = [];
        for ($i = 1; $i <= $cuantos; $i++) {
            $recibos[] = $this->recibo(Hermano::factory()->create(['numero' => $i, 'anio_alta_id' => $this->anio->id]), $this->anio, 'pendiente');
        }

        return $recibos;
    }

    private function recibo(Hermano $hermano, AnioCofrade $anio, string $estado): ReciboCuota
    {
        return ReciboCuota::query()->create([
            'anio_cofrade_id' => $anio->id,
            'hermano_id' => $hermano->id,
            'numero' => $anio->anio_inicio.'-'.str_pad((string) $hermano->numero, 5, '0', STR_PAD_LEFT),
            'importe' => 20,
            'mayor_de_edad' => true,
            'forma_pago' => 'efectivo',
            'estado' => $estado,
        ]);
    }
}
