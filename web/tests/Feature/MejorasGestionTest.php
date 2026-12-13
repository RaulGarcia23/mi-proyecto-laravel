<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Ayuda;
use App\Models\CausaBaja;
use App\Models\CuentaPortal;
use App\Models\Donativo;
use App\Models\Estacion;
use App\Models\Hermano;
use App\Models\Movimiento;
use App\Models\Papeleta;
use App\Models\ReciboCuota;
use App\Models\SitioCortejo;
use App\Models\SolicitudBaja;
use App\Models\SolicitudPapeleta;
use App\Models\Trono;
use App\Services\HermanoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class MejorasGestionTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
    }

    public function test_las_descargas_de_morosos_conservan_los_anios_sin_pagar(): void
    {
        $this->entrarComo('tesoreria');

        $this->get('/cuotas/morosos?anios=2')->assertOk()
            ->assertSee(route('cuotas.morosos', ['anios' => 2, 'formato' => 'pdf']))
            ->assertSee(route('cuotas.morosos', ['anios' => 2, 'formato' => 'xlsx']));
    }

    public function test_el_excel_de_bienhechores_y_caridad_respeta_los_filtros(): void
    {
        $base = ['fecha' => now()->toDateString(), 'anio_cofrade_id' => $this->anio->id];
        Donativo::query()->create($base + ['donante' => 'Familia Pérez', 'tipo' => 'dinero', 'concepto' => 'Flores', 'importe' => 50]);
        Donativo::query()->create($base + ['donante' => 'Camarera', 'tipo' => 'especie', 'concepto' => 'Saya', 'importe' => 600]);
        Ayuda::query()->create($base + ['tipo' => 'alimentos', 'destinatario' => 'Cáritas', 'importe' => 100]);
        Ayuda::query()->create($base + ['tipo' => 'economica', 'destinatario' => 'Familia necesitada', 'importe' => 200]);
        $this->entrarComo('tesoreria');

        $this->get("/donativos?anio_cofrade_id={$this->anio->id}&tipo=especie")->assertSee(route('donativos.exportar', ['anio_cofrade_id' => $this->anio->id, 'tipo' => 'especie']));
        $this->assertSame([['Camarera']], $this->columna($this->get("/donativos/exportar?anio_cofrade_id={$this->anio->id}&tipo=especie"), 1));
        $this->assertSame([['Familia Pérez']], $this->columna($this->get("/donativos/exportar?anio_cofrade_id={$this->anio->id}&q=flores"), 1));
        $this->assertCount(2, $this->columna($this->get("/donativos/exportar?anio_cofrade_id={$this->anio->id}"), 1));

        $this->get("/caridad?anio_cofrade_id={$this->anio->id}&q=caritas")->assertSee(route('caridad.memoria', ['anio_cofrade_id' => $this->anio->id, 'q' => 'caritas', 'formato' => 'xlsx']));
        $this->assertSame([['Cáritas']], $this->columna($this->get("/caridad/memoria?anio_cofrade_id={$this->anio->id}&tipo=alimentos&formato=xlsx"), 2));
        $this->assertCount(2, $this->columna($this->get("/caridad/memoria?anio_cofrade_id={$this->anio->id}&formato=xlsx"), 2));
    }

    public function test_papeletas_excel_con_filtros_y_aceptar_varias_solicitudes(): void
    {
        $palio = Trono::query()->create(['nombre' => 'Palio']);
        $cirio = SitioCortejo::query()->where('nombre', 'Cirio')->sole();
        $cirio->update(['plazas' => 1]);
        $cruz = SitioCortejo::query()->where('nombre', 'Cruz de guía')->sole();
        $estacion = Estacion::query()->create(['anio_cofrade_id' => $this->anio->id]);
        $ana = Hermano::factory()->create(['numero' => 1, 'nombre' => 'Ana']);
        $luis = Hermano::factory()->create(['numero' => 2, 'nombre' => 'Luis']);
        $eva = Hermano::factory()->create(['numero' => 3, 'nombre' => 'Eva']);
        $pide = fn (Hermano $h, SitioCortejo $s) => SolicitudPapeleta::query()->create(['estacion_id' => $estacion->id, 'hermano_id' => $h->id, 'sitio_cortejo_id' => $s->id, 'trono_id' => $s->requiere_paso ? $palio->id : null, 'estado' => 'pendiente']);
        $s1 = $pide($ana, $cirio);
        $s2 = $pide($luis, $cirio);
        $s3 = $pide($eva, $cruz);

        $this->entrarComo('consulta');
        $this->post('/papeletas/solicitudes/aceptar', ['anio_cofrade_id' => $this->anio->id, 'solicitudes' => [$s1->id]])->assertForbidden();

        $this->entrarComo('secretaria');
        $this->get('/papeletas')->assertOk()->assertSee('Aceptar marcadas');
        $this->post('/papeletas/solicitudes/aceptar', ['anio_cofrade_id' => $this->anio->id])->assertSessionHasErrors('solicitudes');
        $this->post('/papeletas/solicitudes/aceptar', ['anio_cofrade_id' => $this->anio->id, 'solicitudes' => [$s1->id, $s2->id, $s3->id]])
            ->assertSessionHas('ok', '2 solicitudes aceptadas.')
            ->assertSessionHas('error', fn (string $error) => str_contains($error, $luis->nombre_completo) && str_contains($error, 'No quedan plazas'));
        $this->assertSame(['aceptada', 'pendiente', 'aceptada'], [$s1->fresh()?->estado, $s2->fresh()?->estado, $s3->fresh()?->estado]);
        $this->assertSame(2, Papeleta::query()->count());
        $this->post('/papeletas/solicitudes/aceptar', ['anio_cofrade_id' => $this->anio->id, 'solicitudes' => [$s1->id]])->assertSessionHas('error', 'Marca al menos una solicitud pendiente.');

        $this->get("/papeletas?anio_cofrade_id={$this->anio->id}&sitio={$cruz->id}")->assertSee(route('papeletas.cortejo', ['anio_cofrade_id' => $this->anio->id, 'sitio' => $cruz->id, 'formato' => 'xlsx']));
        $filas = $this->leer($this->get("/papeletas/cortejo?anio_cofrade_id={$this->anio->id}&sitio={$cruz->id}&formato=xlsx"));
        $this->assertSame([3], array_map(fn (array $f) => (int) $f[1], array_slice($filas, 1)));
    }

    public function test_dar_de_baja_desde_la_solicitud(): void
    {
        $causa = CausaBaja::query()->create(['nombre' => 'Voluntaria']);
        $hermano = Hermano::factory()->create(['numero' => 9]);
        $solicitud = SolicitudBaja::query()->create(['hermano_id' => $hermano->id, 'motivo' => 'Me mudo', 'estado' => 'pendiente']);
        $this->entrarComo('secretaria');

        $this->get('/hermanos/solicitudes-alta')->assertOk()->assertSee('Dar de baja')->assertSee(route('hermanos.baja', $hermano->id));
        $this->post("/hermanos/{$hermano->id}/baja", ['fecha_baja' => now()->toDateString(), 'causa_baja_id' => $causa->id, 'volver_solicitudes' => 1])
            ->assertRedirect(route('hermanos.solicitudes-alta'))
            ->assertSessionHas('ok');

        $this->assertSame([true, $causa->id, 'tramitada'], [$hermano->fresh()?->baja, $hermano->fresh()?->causa_baja_id, $solicitud->fresh()?->estado]);
    }

    public function test_etiquetas_de_una_sola_persona(): void
    {
        Hermano::factory()->create(['numero' => 4, 'nombre' => 'Eustaquio']);
        Hermano::factory()->create(['numero' => 5, 'nombre' => 'Otro']);
        $this->entrarComo('secretaria');

        $this->get('/etiquetas')->assertOk()->assertSee('name="q"', false)->assertSee('name="estado"', false);
        $this->get('/etiquetas/pdf?modo=hermano&q=eustaquio&estado=todos')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_marcar_varios_movimientos_como_pagados(): void
    {
        $pendientes = Movimiento::factory()->count(2)->create(['estado' => 'pendiente', 'anio_cofrade_id' => $this->anio->id]);
        $otro = Movimiento::factory()->create(['estado' => 'pendiente', 'anio_cofrade_id' => $this->anio->id]);

        $this->entrarComo('secretaria');
        $this->post('/tesoreria/movimientos/pagados', ['ids' => $pendientes->modelKeys()])->assertForbidden();

        $this->entrarComo('tesoreria');
        $this->get('/tesoreria/movimientos')->assertOk()->assertSee('Marcar seleccionados como pagados');
        $this->post('/tesoreria/movimientos/pagados', [])->assertSessionHasErrors('ids');
        $this->post('/tesoreria/movimientos/pagados', ['ids' => $pendientes->modelKeys()])->assertSessionHas('ok', '2 movimientos marcados como pagados / cobrados.');
        $this->assertSame(['pagado', 'pagado', 'pendiente'], [$pendientes[0]->fresh()?->estado, $pendientes[1]->fresh()?->estado, $otro->fresh()?->estado]);
        $this->post('/tesoreria/movimientos/pagados', ['ids' => $pendientes->modelKeys()])->assertSessionHas('error', 'Marca al menos un movimiento pendiente.');
    }

    public function test_certificado_de_hermano(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 12, 'anio_alta_id' => $this->anio->id, 'fecha_alta' => now()->subYears(7)->toDateString()]);

        $this->entrarComo('tesoreria');
        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertDontSee(route('hermanos.certificado', $hermano->id));
        $this->get("/hermanos/{$hermano->id}/certificado")->assertForbidden();

        $this->entrarComo('secretaria');
        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertSee(route('hermanos.certificado', $hermano->id));
        $this->get("/hermanos/{$hermano->id}/certificado")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame(7, app(HermanoService::class)->antiguedad($hermano));
    }

    public function test_justificante_de_cuota_en_la_gestion_y_en_el_portal(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 3, 'email' => 'eva@correo.es', 'anio_alta_id' => $this->anio->id]);
        $otro = Hermano::factory()->create(['numero' => 4, 'anio_alta_id' => $this->anio->id]);
        $cobrado = $this->recibo($hermano, 'A1', 'cobrado');
        $pendiente = $this->recibo($hermano, 'A2', 'pendiente', AnioCofrade::factory()->create(['anio_inicio' => $this->anio->anio_inicio - 1]));
        $ajeno = $this->recibo($otro, 'A3', 'cobrado');

        $this->entrarComo('secretaria');
        $this->get("/cuotas/cobro/{$cobrado->id}/justificante")->assertForbidden();
        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertDontSee(route('cuotas.cobro.justificante', $cobrado->id));

        $this->entrarComo('tesoreria');
        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertSee(route('cuotas.cobro.justificante', $cobrado->id))->assertDontSee(route('cuotas.cobro.justificante', $pendiente->id));
        $this->get('/cuotas/cobro')->assertOk()->assertSee(route('cuotas.cobro.justificante', $cobrado->id));
        $this->get("/cuotas/cobro/{$cobrado->id}/justificante")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->from('/cuotas/cobro')->get("/cuotas/cobro/{$pendiente->id}/justificante")->assertRedirect('/cuotas/cobro')->assertSessionHas('error');

        $this->actingAs(CuentaPortal::query()->create(['email' => 'eva@correo.es'])->refresh(), 'portal');
        $this->get('/portal/cuotas')->assertOk()->assertSee(route('portal.cuotas.justificante', $cobrado->id));
        $this->get("/portal/cuotas/{$cobrado->id}/justificante")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/portal/cuotas/{$ajeno->id}/justificante")->assertNotFound();
    }

    private function recibo(Hermano $hermano, string $numero, string $estado, ?AnioCofrade $anio = null): ReciboCuota
    {
        return ReciboCuota::query()->create([
            'anio_cofrade_id' => ($anio ?? $this->anio)->id,
            'hermano_id' => $hermano->id,
            'numero' => $numero,
            'importe' => 20,
            'mayor_de_edad' => true,
            'forma_pago' => 'efectivo',
            'estado' => $estado,
            'fecha_cobro' => $estado === 'cobrado' ? now()->toDateString() : null,
        ]);
    }

    /** @return list<list<mixed>> */
    private function columna(TestResponse $respuesta, int $indice): array
    {
        return array_map(fn (array $fila) => [$fila[$indice]], array_slice($this->leer($respuesta), 1));
    }

    /** @return list<array<int, mixed>> */
    private function leer(TestResponse $respuesta): array
    {
        $respuesta->assertOk();
        $reader = new Reader;
        $reader->open($respuesta->baseResponse->getFile()->getPathname());
        $filas = [];
        foreach ($reader->getSheetIterator() as $hoja) {
            foreach ($hoja->getRowIterator() as $row) {
                $filas[] = $row->toArray();
            }
            break;
        }
        $reader->close();

        return $filas;
    }
}
