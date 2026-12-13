<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Hermano;
use App\Models\Movimiento;
use App\Models\ReciboCuota;
use App\Models\Remesa;
use App\Services\AjusteService;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemesasSepaTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    private Cuenta $cuenta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte(20, 10);
        $this->cuenta = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'iban' => 'ES7921000813610123456789', 'saldo_inicial' => 0]);
        CategoriaMovimiento::query()->create(['nombre' => 'Cuotas de hermanos', 'tipo' => 'ingreso']);
        $this->entrarComo('tesoreria');
    }

    public function test_sin_cif_no_se_puede_crear_remesa(): void
    {
        $this->domiciliado(1);

        $this->get('/cuotas/remesas/nueva')->assertOk()->assertSee('hay que indicar el CIF');
        $this->post('/cuotas/remesas', $this->datos())->assertSessionHas('error');
        $this->assertSame(0, Remesa::query()->count());
    }

    public function test_flujo_completo_de_una_remesa(): void
    {
        $this->configurarCif();
        $uno = $this->domiciliado(1, ['titular_nombre' => 'María Peña', 'bic' => 'CAIXESBBXXX', 'fecha_mandato' => '2020-05-04']);
        $dos = $this->domiciliado(2);
        $sinIban = $this->domiciliado(3);
        $sinIban->forceFill(['iban' => 'ES0000000000000000000000'])->save();
        $efectivo = Hermano::factory()->create(['numero' => 4, 'anio_alta_id' => $this->anio->id]);
        $this->post('/cuotas/cobro/generar', ['anio_cofrade_id' => $this->anio->id]);
        ReciboCuota::query()->where('hermano_id', $sinIban->id)->update(['forma_pago' => 'domiciliacion']);

        $this->get('/cuotas/remesas/nueva')->assertOk()->assertSee('Hay 2 recibos')->assertSee('IBAN no es válido');
        $this->post('/cuotas/remesas', $this->datos(['fecha_cobro' => now()->toDateString()]))->assertSessionHasErrors('fecha_cobro');

        $this->post('/cuotas/remesas', $this->datos())->assertRedirect();
        $remesa = Remesa::query()->sole();
        $this->assertSame("REM-{$this->anio->anio_inicio}-001", $remesa->referencia);
        $this->assertSame(2, ReciboCuota::query()->where('remesa_id', $remesa->id)->count());
        $this->assertNull(ReciboCuota::query()->where('hermano_id', $efectivo->id)->value('remesa_id'));

        $respuesta = $this->get("/cuotas/remesas/{$remesa->id}/xml")->assertOk()->assertHeader('content-type', 'application/xml; charset=UTF-8');
        $xml = new DOMXPath($this->documento((string) $respuesta->getContent()));
        $xml->registerNamespace('s', 'urn:iso:std:iso:20022:tech:xsd:pain.008.001.02');
        $this->assertSame('2', $xml->evaluate('string(//s:GrpHdr/s:NbOfTxs)'));
        $this->assertSame('40.00', $xml->evaluate('string(//s:GrpHdr/s:CtrlSum)'));
        $this->assertSame(app(AjusteService::class)->idAcreedorSepa(), $xml->evaluate('string(//s:CdtrSchmeId/s:Id/s:PrvtId/s:Othr/s:Id)'));
        $this->assertSame('ES7921000813610123456789', $xml->evaluate('string(//s:CdtrAcct/s:Id/s:IBAN)'));
        $this->assertSame('RESU000001', $xml->evaluate('string(//s:DrctDbtTxInf[1]//s:MndtId)'));
        $this->assertSame('2020-05-04', $xml->evaluate('string(//s:DrctDbtTxInf[1]//s:DtOfSgntr)'));
        $this->assertSame('Maria Pena', $xml->evaluate('string(//s:DrctDbtTxInf[1]/s:Dbtr/s:Nm)'));
        $this->assertSame('CAIXESBBXXX', $xml->evaluate('string(//s:DrctDbtTxInf[1]/s:DbtrAgt//s:BIC)'));
        $this->assertSame('NOTPROVIDED', $xml->evaluate('string(//s:DrctDbtTxInf[2]/s:DbtrAgt//s:Id)'));
        $this->assertSame(now()->addWeekdays(5)->toDateString(), $xml->evaluate('string(//s:ReqdColltnDt)'));

        $this->get("/cuotas/remesas/{$remesa->id}")->assertOk()->assertSee($uno->nombre_listado)->assertSee('RESU000002');

        $reciboDos = ReciboCuota::query()->where('hermano_id', $dos->id)->sole();
        $this->post("/cuotas/cobro/{$reciboDos->id}/devolver", ['fecha' => now()->toDateString(), 'motivo' => 'AC04'])->assertSessionHas('ok');

        $this->post("/cuotas/remesas/{$remesa->id}/cobrada", ['registrar_ingreso' => '1'])->assertSessionHas('ok');
        $remesa->refresh();
        $this->assertTrue($remesa->cobrada());
        $this->assertSame('cobrado', ReciboCuota::query()->where('hermano_id', $uno->id)->value('estado'));
        $this->assertSame('devuelto', $reciboDos->fresh()?->estado);
        $movimiento = Movimiento::query()->sole();
        $this->assertSame(['ingreso', '20.00', $this->cuenta->id, $remesa->movimiento_id], [$movimiento->tipo, $movimiento->importe, $movimiento->cuenta_id, $movimiento->id]);
        $this->post("/cuotas/remesas/{$remesa->id}/cobrada")->assertSessionHas('error');
        $this->delete("/cuotas/remesas/{$remesa->id}")->assertSessionHas('error');

        $this->get('/cuotas/remesas/nueva?incluir_devueltos=1')->assertOk()->assertSee('Hay 1 recibo (', false);
        $this->post('/cuotas/remesas', $this->datos(['incluir_devueltos' => '1']))->assertRedirect();
        $segunda = Remesa::query()->latest('id')->firstOrFail();
        $this->assertSame("REM-{$this->anio->anio_inicio}-002", $segunda->referencia);
        $this->assertSame(['pendiente', $segunda->id, null], [$reciboDos->fresh()?->estado, $reciboDos->fresh()?->remesa_id, $reciboDos->fresh()?->motivo_devolucion]);

        $this->delete("/cuotas/remesas/{$segunda->id}")->assertRedirect(route('cuotas.remesas.index'));
        $this->assertNull($reciboDos->fresh()?->remesa_id);
        $this->get('/cuotas/remesas')->assertOk()->assertSee($remesa->referencia);
    }

    public function test_la_cuenta_necesita_iban(): void
    {
        $this->configurarCif();
        $this->domiciliado(1);
        $this->post('/cuotas/cobro/generar', ['anio_cofrade_id' => $this->anio->id]);
        $caja = Cuenta::query()->create(['nombre' => 'Caja', 'tipo' => 'caja', 'iban' => null, 'saldo_inicial' => 0]);

        $this->post('/cuotas/remesas', $this->datos(['cuenta_id' => $caja->id]))->assertSessionHas('error');
    }

    public function test_se_pueden_quitar_recibos_antes_de_crear_la_remesa(): void
    {
        $this->configurarCif();
        $uno = $this->domiciliado(1);
        $dos = $this->domiciliado(2);
        $this->post('/cuotas/cobro/generar', ['anio_cofrade_id' => $this->anio->id]);
        $reciboUno = ReciboCuota::query()->where('hermano_id', $uno->id)->sole();
        $reciboDos = ReciboCuota::query()->where('hermano_id', $dos->id)->sole();

        $this->get('/cuotas/remesas/nueva')->assertOk()->assertSee('name="recibos[]" value="'.$reciboUno->id.'"', false);
        $this->post('/cuotas/remesas', $this->datos(['seleccion' => 1]))->assertSessionHas('error', 'Marca al menos un recibo para incluirlo en la remesa.');
        $this->post('/cuotas/remesas', $this->datos(['seleccion' => 1, 'recibos' => [$reciboDos->id]]))->assertRedirect();

        $remesa = Remesa::query()->sole();
        $this->assertSame([null, $remesa->id], [$reciboUno->fresh()?->remesa_id, $reciboDos->fresh()?->remesa_id]);
    }

    public function test_consulta_no_descarga_el_fichero(): void
    {
        $this->configurarCif();
        $this->domiciliado(1);
        $this->post('/cuotas/cobro/generar', ['anio_cofrade_id' => $this->anio->id]);
        $this->post('/cuotas/remesas', $this->datos());
        $remesa = Remesa::query()->sole();
        $this->entrarComo('consulta');

        $this->get("/cuotas/remesas/{$remesa->id}")->assertForbidden();
        $this->get("/cuotas/remesas/{$remesa->id}/xml")->assertForbidden();
    }

    /** @param array<string, mixed> $extra */
    private function domiciliado(int $numero, array $extra = []): Hermano
    {
        return Hermano::factory()->edad(40)->create(['numero' => $numero, 'iban' => CobroCuotasTest::IBAN, 'anio_alta_id' => $this->anio->id] + $extra);
    }

    private function configurarCif(): void
    {
        app(AjusteService::class)->guardar(['nombre_oficial' => 'Hermandad de Prueba', 'localidad' => 'Alcalá la Real', 'cif' => 'G23123456']);
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'anio_cofrade_id' => $this->anio->id,
            'cuenta_id' => $this->cuenta->id,
            'fecha_cobro' => now()->addWeekdays(5)->toDateString(),
            'concepto' => 'Cuota hermandad',
        ];
    }

    private function documento(string $xml): DOMDocument
    {
        $documento = new DOMDocument;
        $documento->loadXML($xml);

        return $documento;
    }
}
