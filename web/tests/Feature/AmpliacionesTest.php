<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Arqueo;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\CuentaPortal;
use App\Models\Estacion;
use App\Models\Hermano;
use App\Models\Movimiento;
use App\Models\Papeleta;
use App\Models\SitioCortejo;
use App\Models\SolicitudCertificado;
use App\Models\SorteoLoteria;
use App\Models\Talonario;
use App\Services\PresupuestoService;
use App\Support\Moneda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AmpliacionesTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
    }

    public function test_mi_loteria_en_el_portal(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 5, 'email' => 'eva@correo.es']);
        $otro = Hermano::factory()->create(['numero' => 6]);
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Navidad', 'precio' => 20, 'donativo' => 3]);
        Talonario::query()->create(['sorteo_loteria_id' => $sorteo->id, 'numero' => 14, 'participaciones' => 10, 'hermano_id' => $hermano->id, 'fecha_entrega' => now()->toDateString(), 'devueltas' => 0, 'liquidado' => 50]);
        Talonario::query()->create(['sorteo_loteria_id' => $sorteo->id, 'numero' => 15, 'participaciones' => 10, 'hermano_id' => $otro->id, 'fecha_entrega' => now()->toDateString(), 'devueltas' => 0, 'liquidado' => 0]);
        $this->actingAs(CuentaPortal::query()->create(['email' => 'eva@correo.es'])->refresh(), 'portal');

        $this->get('/portal/loteria')->assertOk()->assertSee('Navidad')->assertSee('Nº 14')->assertDontSee('Nº 15')->assertSee(Moneda::formatear(150));
    }

    public function test_historial_de_papeletas_y_carnet(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 8, 'email' => 'luis@correo.es', 'anio_alta_id' => $this->anio->id]);
        $cruz = SitioCortejo::query()->where('nombre', 'Cruz de guía')->sole();
        $estacion = Estacion::query()->create(['anio_cofrade_id' => $this->anio->id]);
        Papeleta::query()->create(['estacion_id' => $estacion->id, 'hermano_id' => $hermano->id, 'sitio_cortejo_id' => $cruz->id, 'numero' => 1, 'tramo' => 2]);

        $this->entrarComo('secretaria');
        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertSee('Papeletas de sitio')->assertSee($this->anio->nombre)->assertSee('Cruz de guía · tramo 2')
            ->assertSee(route('hermanos.carnet', $hermano->id));
        $this->get("/hermanos/{$hermano->id}/carnet")->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->entrarComo('consulta');
        $this->get("/hermanos/{$hermano->id}/carnet")->assertForbidden();

        $this->actingAs(CuentaPortal::query()->create(['email' => 'luis@correo.es'])->refresh(), 'portal');
        $this->get('/portal/documentos')->assertOk()->assertSee('Descargar mi carnet');
        $this->get('/portal/carnet')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_pedir_certificado_desde_el_portal(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 9, 'email' => 'ana@correo.es', 'anio_alta_id' => $this->anio->id]);
        $cuenta = CuentaPortal::query()->create(['email' => 'ana@correo.es'])->refresh();
        $this->actingAs($cuenta, 'portal');

        $this->post('/portal/certificado', ['motivo' => 'Padrino de bautismo'])->assertRedirect(route('portal.documentos'))->assertSessionHas('ok');
        $this->post('/portal/certificado', [])->assertSessionHas('error', 'Ya has pedido un certificado. Secretaría lo preparará en breve.');
        $solicitud = SolicitudCertificado::query()->sole();
        $this->assertSame([$hermano->id, 'Padrino de bautismo', 'pendiente'], [$solicitud->hermano_id, $solicitud->motivo, $solicitud->estado]);
        $this->get('/portal/documentos')->assertOk()->assertSee('Pendiente');

        $this->entrarComo('secretaria');
        $this->get('/gestion')->assertOk()->assertSee('1 certificado de hermano pedido');
        $this->get('/hermanos/solicitudes-alta')->assertOk()->assertSee('Padrino de bautismo')->assertSee(route('hermanos.certificado', $hermano->id));
        $this->post("/hermanos/solicitudes-certificado/{$solicitud->id}/preparado")->assertSessionHas('ok');
        $this->post("/hermanos/solicitudes-certificado/{$solicitud->id}/preparado")->assertSessionHas('error');
        $this->assertSame('preparado', $solicitud->fresh()?->estado);
        $this->assertNotNull($solicitud->fresh()?->atendida_en);

        $this->actingAs($cuenta, 'portal');
        $this->get('/portal/documentos')->assertOk()->assertSee('Listo para recoger');
    }

    public function test_registro_de_actividad(): void
    {
        $this->entrarComo('admin');
        Hermano::factory()->create(['numero' => 31, 'nombre' => 'Registrado']);
        $this->actingAs($this->usuarioConRol('admin'), 'web');

        $this->get('/actividad')->assertOk()->assertSee('Registro de actividad')->assertSee('Hermano #');
        $this->get('/actividad?modulo=hermanos')->assertOk()->assertSee('Alta');
        $this->get('/actividad?modulo=copias')->assertOk()->assertSee('No hay actividad con esos filtros');
        $this->get('/actividad?desde=no-es-fecha')->assertSessionHasErrors('desde');

        $this->entrarComo('secretaria');
        $this->get('/actividad')->assertForbidden();
    }

    public function test_arqueo_de_caja(): void
    {
        $caja = Cuenta::query()->create(['nombre' => 'Caja', 'tipo' => 'caja', 'saldo_inicial' => 100]);
        Movimiento::factory()->ingreso()->create(['cuenta_id' => $caja->id, 'importe' => 50, 'fecha' => now()->subDay()->toDateString(), 'anio_cofrade_id' => $this->anio->id]);
        Movimiento::factory()->create(['cuenta_id' => $caja->id, 'importe' => 20, 'estado' => 'pendiente', 'fecha' => now()->subDay()->toDateString(), 'anio_cofrade_id' => $this->anio->id]);
        Movimiento::factory()->create(['cuenta_id' => $caja->id, 'importe' => 30, 'fecha' => now()->addDay()->toDateString(), 'anio_cofrade_id' => $this->anio->id]);

        $this->entrarComo('secretaria');
        $this->get('/tesoreria/arqueo')->assertForbidden();

        $this->entrarComo('tesoreria');
        $this->get('/tesoreria/arqueo')->assertOk()->assertSee('Hacer un arqueo');
        $this->post('/tesoreria/arqueo', ['cuenta_id' => $caja->id, 'fecha' => now()->toDateString(), 'contado' => 145])
            ->assertSessionHas('ok', 'Arqueo guardado: faltan '.Moneda::formatear(5).'.');
        $arqueo = Arqueo::query()->sole();
        $this->assertSame(['145.00', '150.00', -5.0], [$arqueo->contado, $arqueo->saldo, $arqueo->diferencia()]);
        $this->post('/tesoreria/arqueo', ['cuenta_id' => $caja->id, 'fecha' => now()->toDateString(), 'contado' => 150])->assertSessionHas('ok', 'Arqueo guardado: la caja cuadra.');
        $this->get('/tesoreria/arqueo')->assertOk()->assertSee('Cuadra')->assertSee('Faltan');

        $this->delete("/tesoreria/arqueo/{$arqueo->id}")->assertSessionHas('ok');
        $this->assertSame(1, Arqueo::query()->count());
    }

    public function test_presupuesto_compara_con_el_anio_anterior(): void
    {
        $anterior = AnioCofrade::factory()->create(['anio_inicio' => $this->anio->anio_inicio - 1]);
        $flores = CategoriaMovimiento::query()->create(['nombre' => 'Flores', 'tipo' => 'gasto']);
        Movimiento::factory()->create(['categoria_id' => $flores->id, 'importe' => 300, 'anio_cofrade_id' => $anterior->id]);
        Movimiento::factory()->create(['categoria_id' => $flores->id, 'importe' => 120, 'anio_cofrade_id' => $this->anio->id]);

        $informe = app(PresupuestoService::class)->informe($this->anio);
        $fila = collect($informe['gastos'])->first(fn (array $f) => $f['categoria']->id === $flores->id);
        $this->assertSame([120.0, 300.0], [$fila['real'], $fila['anterior']]);

        $this->entrarComo('tesoreria');
        $this->get('/tesoreria/presupuesto')->assertOk()->assertSee('Real '.$anterior->nombre)->assertSee(Moneda::formatear(300));
        $this->get('/tesoreria/presupuesto/exportar')->assertOk();
        $this->get('/tesoreria/presupuesto/exportar?formato=xlsx')->assertOk();

        $sinAnterior = app(PresupuestoService::class)->informe($anterior);
        $this->assertNull($sinAnterior['anterior']);
    }
}
