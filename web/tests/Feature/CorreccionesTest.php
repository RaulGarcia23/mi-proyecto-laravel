<?php

namespace Tests\Feature;

use App\Models\CausaBaja;
use App\Models\CuentaPortal;
use App\Models\Cuenta;
use App\Models\DuplicadoDescartado;
use App\Models\Enser;
use App\Models\Estacion;
use App\Models\Hermano;
use App\Models\Papeleta;
use App\Models\PrestamoEnser;
use App\Models\PrestamoTunica;
use App\Models\ReciboCuota;
use App\Models\Remesa;
use App\Models\SitioCortejo;
use App\Models\SolicitudAlta;
use App\Models\SolicitudBaja;
use App\Models\SolicitudPapeleta;
use App\Models\SorteoLoteria;
use App\Models\Talonario;
use App\Models\Tunica;
use App\Models\Trono;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorreccionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_corregir_y_borrar_prestamos_de_enseres(): void
    {
        $this->anioActualConImporte();
        $enser = Enser::query()->create(['codigo' => 'E-1', 'nombre' => 'Estandarte']);
        $this->entrarComo('secretaria');

        $this->post("/enseres/{$enser->id}/prestar", ['prestado_a' => 'Herrmandad de la Soledá', 'fecha_salida' => now()->subDays(5)->toDateString()])->assertSessionHas('ok');
        $prestamo = PrestamoEnser::query()->sole();
        $this->get("/enseres/{$enser->id}")->assertOk()->assertSee('modal-prestamo-enser', false);

        $datos = ['prestado_a' => 'Hermandad de la Soledad', 'fecha_salida' => now()->subDays(5)->toDateString()];
        $this->put("/enseres/prestamos/{$prestamo->id}", $datos + ['fecha_devolucion' => now()->subDays(6)->toDateString()])->assertSessionHas('error', 'La fecha de devolución no puede ser anterior a la de salida.');
        $this->put("/enseres/prestamos/{$prestamo->id}", $datos + ['fecha_devolucion' => now()->toDateString()])->assertSessionHas('ok', 'Préstamo corregido.');
        $this->assertSame(['Hermandad de la Soledad', now()->toDateString()], [$prestamo->fresh()?->prestado_a, $prestamo->fresh()?->fecha_devolucion?->toDateString()]);

        $this->post("/enseres/{$enser->id}/prestar", ['prestado_a' => 'Parroquia', 'fecha_salida' => now()->toDateString()])->assertSessionHas('ok');
        $this->put("/enseres/prestamos/{$prestamo->id}", $datos)->assertSessionHas('error');

        $this->delete("/enseres/prestamos/{$prestamo->id}")->assertSessionHas('ok', 'Préstamo eliminado.');
        $this->assertSame(['Parroquia'], PrestamoEnser::query()->pluck('prestado_a')->all());
    }

    public function test_corregir_y_borrar_prestamos_de_tunicas(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['numero' => 4]);
        $tunica = Tunica::query()->create(['codigo' => 'T-0001', 'talla' => 'M', 'estado' => 'buena']);
        $this->entrarComo('secretaria');

        $this->post("/tunicas/{$tunica->id}/prestar", ['numero' => 4, 'fianza' => 10])->assertSessionHas('ok');
        $prestamo = PrestamoTunica::query()->sole();

        $this->put("/tunicas/prestamos/{$prestamo->id}", ['fecha_entrega' => now()->subDays(3)->toDateString(), 'fecha_devolucion' => now()->toDateString(), 'fianza' => 15, 'fianza_devuelta' => '1', 'observaciones' => 'Manchada'])->assertSessionHas('ok');
        $prestamo->refresh();
        $this->assertSame([now()->subDays(3)->toDateString(), '15.00', true, 'Manchada'], [$prestamo->fecha_entrega->toDateString(), $prestamo->fianza, $prestamo->fianza_devuelta, $prestamo->observaciones]);

        $this->delete("/tunicas/prestamos/{$prestamo->id}")->assertSessionHas('ok');
        $this->assertSame(0, PrestamoTunica::query()->count());
        $this->delete("/tunicas/{$tunica->id}")->assertRedirect(route('tunicas.index'));
        $this->assertNotSame(0, $hermano->id);
    }

    public function test_deshacer_cobro_de_remesa_y_cambiar_importe_de_recibo(): void
    {
        $anio = $this->anioActualConImporte();
        $hermano = Hermano::factory()->create();
        $otro = Hermano::factory()->create();
        $cuenta = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 0]);
        $remesa = Remesa::query()->create(['anio_cofrade_id' => $anio->id, 'cuenta_id' => $cuenta->id, 'referencia' => 'R-1', 'concepto' => 'Cuotas', 'fecha_cobro' => now()->toDateString(), 'estado' => 'cobrada']);
        $base = ['anio_cofrade_id' => $anio->id, 'importe' => 12, 'mayor_de_edad' => true, 'forma_pago' => 'domiciliacion'];
        $cobrado = ReciboCuota::query()->create($base + ['hermano_id' => $hermano->id, 'numero' => 'A-1', 'estado' => 'cobrado', 'fecha_cobro' => now()->toDateString(), 'remesa_id' => $remesa->id]);
        $suelto = ReciboCuota::query()->create($base + ['hermano_id' => $otro->id, 'numero' => 'A-2', 'estado' => 'pendiente', 'forma_pago' => 'efectivo']);
        $this->entrarComo('tesoreria');

        $this->get("/cuotas/remesas/{$remesa->id}")->assertOk()->assertSee('Deshacer cobro');
        $this->post("/cuotas/remesas/{$remesa->id}/deshacer")->assertSessionHas('ok', 'Cobro deshecho: 1 recibos vuelven a estar pendientes.');
        $this->assertSame(['generada', 'pendiente', null], [$remesa->fresh()?->estado, $cobrado->fresh()?->estado, $cobrado->fresh()?->fecha_cobro]);
        $this->post("/cuotas/remesas/{$remesa->id}/deshacer")->assertSessionHas('error', 'La remesa no está marcada como cobrada.');

        $this->post("/cuotas/cobro/{$cobrado->id}/importe", ['importe' => 6])->assertSessionHas('error');
        $this->post("/cuotas/cobro/{$suelto->id}/importe", ['importe' => 6, 'observaciones' => 'Descuento familiar'])->assertSessionHas('ok');
        $this->assertSame(['6.00', 'Descuento familiar'], [$suelto->fresh()?->importe, $suelto->fresh()?->observaciones]);
        $this->post('/cuotas/cobro/cobrar', ['ids' => [$suelto->id], 'fecha' => now()->toDateString()]);
        $this->post("/cuotas/cobro/{$suelto->id}/importe", ['importe' => 12])->assertSessionHas('error', 'Solo se puede cambiar el importe de un recibo pendiente o devuelto.');
    }

    public function test_eliminar_una_ficha_creada_por_error(): void
    {
        $anio = $this->anioActualConImporte();
        $error = Hermano::factory()->create(['numero' => 50]);
        $conRecibo = Hermano::factory()->create(['numero' => 51]);
        ReciboCuota::query()->create(['anio_cofrade_id' => $anio->id, 'hermano_id' => $conRecibo->id, 'numero' => 'A-1', 'importe' => 12, 'mayor_de_edad' => true, 'forma_pago' => 'efectivo', 'estado' => 'pendiente']);

        $this->entrarComo('consulta');
        $this->delete("/hermanos/{$error->id}")->assertForbidden();

        $this->entrarComo('secretaria');
        $this->delete("/hermanos/{$conRecibo->id}")->assertSessionHas('error');
        $this->assertNotNull($conRecibo->fresh());
        $this->delete("/hermanos/{$error->id}")->assertRedirect(route('hermanos.index'))->assertSessionHas('ok', 'Ficha nº 50 eliminada.');
        $this->assertNull($error->fresh());
    }

    public function test_numero_de_papeleta_y_renumerar(): void
    {
        $anio = $this->anioActualConImporte();
        $estacion = Estacion::query()->create(['anio_cofrade_id' => $anio->id]);
        $cruz = SitioCortejo::query()->where('nombre', 'Cruz de guía')->sole();
        $papeletas = collect([1, 2, 3])->map(fn (int $n) => Papeleta::query()->create(['estacion_id' => $estacion->id, 'hermano_id' => Hermano::factory()->create()->id, 'sitio_cortejo_id' => $cruz->id, 'numero' => $n]));
        $this->entrarComo('secretaria');

        $datos = ['sitio_cortejo_id' => $cruz->id, 'importe' => 0];
        $this->put("/papeletas/{$papeletas[0]->id}", $datos + ['numero' => 2])->assertSessionHas('error', 'Ya hay otra papeleta con el nº 2 este año.');
        $this->put("/papeletas/{$papeletas[0]->id}", $datos + ['numero' => 10])->assertRedirect();
        $this->assertSame([2, 3, 10], Papeleta::query()->orderBy('numero')->pluck('numero')->all());

        $this->post('/papeletas/renumerar', ['anio_cofrade_id' => $anio->id, 'desde' => 100])->assertSessionHas('ok', 'Renumeradas 3 papeletas empezando en el 100.');
        $this->assertSame([100, 101, 102], Papeleta::query()->orderBy('numero')->pluck('numero')->all());
        $this->assertSame(102, $papeletas[0]->fresh()?->numero);
    }

    public function test_deshacer_liquidacion_de_un_talonario(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create();
        $sorteo = SorteoLoteria::query()->create(['nombre' => 'Navidad', 'precio' => 5, 'donativo' => 1]);
        $talonario = Talonario::query()->create(['sorteo_loteria_id' => $sorteo->id, 'numero' => 1, 'participaciones' => 10, 'hermano_id' => $hermano->id, 'fecha_entrega' => now()->toDateString(), 'devueltas' => 2, 'liquidado' => 40, 'fecha_liquidacion' => now()->toDateString()]);
        $this->entrarComo('tesoreria');

        $this->get("/loteria/{$sorteo->id}")->assertSee('Deshacer liquidación');
        $this->post("/loteria/talonarios/{$talonario->id}/deshacer-liquidacion")->assertSessionHas('ok');
        $talonario->refresh();
        $this->assertSame([0, '0.00', null, $hermano->id], [$talonario->devueltas, $talonario->liquidado, $talonario->fecha_liquidacion, $talonario->hermano_id]);
        $this->post("/loteria/talonarios/{$talonario->id}/deshacer-liquidacion")->assertSessionHas('error', 'Este talonario no está liquidado.');
    }

    public function test_recuperar_lo_descartado(): void
    {
        $anio = $this->anioActualConImporte();
        $a = Hermano::factory()->create(['nombre' => 'Pedro', 'apellido1' => 'Gil', 'apellido2' => 'Sanz']);
        $b = Hermano::factory()->create(['nombre' => 'Pedro', 'apellido1' => 'Gil', 'apellido2' => 'Sanz']);
        $alta = SolicitudAlta::query()->create(['nombre' => 'Eva', 'apellido1' => 'Ruiz', 'sexo' => 'M', 'fecha_nacimiento' => '2000-01-01', 'domicilio' => 'C/ A', 'localidad' => 'X', 'provincia' => 'Y', 'estado' => 'descartada']);
        $estacion = Estacion::query()->create(['anio_cofrade_id' => $anio->id]);
        $rechazada = SolicitudPapeleta::query()->create(['estacion_id' => $estacion->id, 'hermano_id' => $a->id, 'sitio_cortejo_id' => SitioCortejo::query()->value('id'), 'estado' => 'rechazada', 'motivo' => 'Completo']);
        $this->entrarComo('secretaria');

        $this->get('/hermanos/solicitudes-alta')->assertSee('Recuperar');
        $this->post("/hermanos/solicitudes-alta/{$alta->id}/recuperar")->assertSessionHas('ok');
        $this->assertSame('pendiente', $alta->fresh()?->estado);

        $this->get('/papeletas')->assertSee('1 solicitud rechazada');
        $this->post("/papeletas/solicitudes/{$rechazada->id}/recuperar")->assertSessionHas('ok');
        $this->assertSame(['pendiente', null], [$rechazada->fresh()?->estado, $rechazada->fresh()?->motivo]);

        $this->post('/hermanos/duplicados/descartar', ['a' => $a->id, 'b' => $b->id])->assertRedirect();
        $descarte = DuplicadoDescartado::query()->sole();
        $this->get('/hermanos/duplicados')->assertSee('Volver a revisar')->assertDontSee('Comparar y unir');
        $this->post("/hermanos/duplicados/descartes/{$descarte->id}/recuperar")->assertRedirect(route('hermanos.duplicados'));
        $this->get('/hermanos/duplicados')->assertSee('Comparar y unir');
    }

    public function test_dar_de_baja_quita_el_acceso_a_la_gestion(): void
    {
        $this->anioActualConImporte();
        $causa = CausaBaja::query()->create(['nombre' => 'Voluntaria']);
        $tesorero = Hermano::factory()->create();
        $this->entrarComo('admin');
        $this->post('/usuarios/hermano', ['hermano_id' => $tesorero->id, 'rol' => 'tesoreria', 'password' => 'Secreta12345', 'password_confirmation' => 'Secreta12345'])->assertSessionHas('ok');

        $this->post("/hermanos/{$tesorero->id}/baja", ['fecha_baja' => now()->toDateString(), 'causa_baja_id' => $causa->id])
            ->assertSessionHas('ok', 'Hermano dado de baja. También se le ha quitado el acceso a la gestión.');
        $this->assertSame(0, User::query()->where('hermano_id', $tesorero->id)->count());

        $presidente = Hermano::factory()->create();
        $this->post('/usuarios/hermano', ['hermano_id' => $presidente->id, 'rol' => 'admin', 'password' => 'Secreta12345', 'password_confirmation' => 'Secreta12345'])->assertSessionHas('ok');
        User::query()->whereNull('hermano_id')->delete();
        $this->actingAs(User::query()->where('hermano_id', $presidente->id)->sole(), 'web');
        $this->post("/hermanos/{$presidente->id}/baja", ['fecha_baja' => now()->toDateString(), 'causa_baja_id' => $causa->id])->assertSessionHas('error');
        $this->assertFalse((bool) $presidente->fresh()?->baja);
    }

    public function test_organizar_el_cortejo_por_tramos(): void
    {
        $anio = $this->anioActualConImporte();
        $estacion = Estacion::query()->create(['anio_cofrade_id' => $anio->id]);
        $palio = Trono::query()->create(['nombre' => 'Palio']);
        $cirio = SitioCortejo::query()->where('nombre', 'Cirio')->sole();
        $vara = SitioCortejo::query()->where('nombre', 'Vara')->sole();
        foreach ([1, 2, 3, 4, 5, 6] as $numero) {
            Papeleta::query()->create(['estacion_id' => $estacion->id, 'hermano_id' => Hermano::factory()->create(['numero' => $numero, 'altura_cm' => 200 - $numero * 10])->id, 'sitio_cortejo_id' => $cirio->id, 'trono_id' => $palio->id, 'numero' => $numero]);
        }
        $suelta = Papeleta::query()->create(['estacion_id' => $estacion->id, 'hermano_id' => Hermano::factory()->create(['numero' => 7])->id, 'sitio_cortejo_id' => $vara->id, 'trono_id' => $palio->id, 'numero' => 7, 'tramo' => 9]);
        $this->entrarComo('secretaria');

        $base = ['anio_cofrade_id' => $anio->id, 'trono_id' => $palio->id, 'sitios' => [$cirio->id], 'tramos' => 3, 'primer_tramo' => 1];
        $this->get('/papeletas')->assertOk()->assertSee('Organizar el cortejo');
        $this->post('/papeletas/organizar', $base + ['criterio' => 'antiguedad', 'antiguos_cerca' => '1'])->assertSessionHas('ok', 'Cortejo organizado: 6 papeletas repartidas en 3 tramos.');

        $tramos = fn () => Papeleta::query()->join('hermanos', 'hermanos.id', '=', 'papeletas.hermano_id')->where('papeletas.sitio_cortejo_id', $cirio->id)
            ->orderBy('papeletas.tramo')->orderBy('papeletas.orden')->get(['hermanos.numero', 'papeletas.tramo', 'papeletas.orden'])
            ->map(fn ($p) => [(int) $p->numero, (int) $p->tramo, (int) $p->orden])->all();
        $this->assertSame([[6, 1, 1], [5, 1, 2], [4, 2, 1], [3, 2, 2], [2, 3, 1], [1, 3, 2]], $tramos());
        $this->assertSame([9, null], [$suelta->fresh()?->tramo, $suelta->fresh()?->orden]);

        $this->post('/papeletas/organizar', ['criterio' => 'altura', 'tramos' => 2, 'primer_tramo' => 2] + $base)->assertSessionHas('ok');
        $this->assertSame([[6, 2, 1], [5, 2, 2], [4, 2, 3], [3, 3, 1], [2, 3, 2], [1, 3, 3]], $tramos());

        $this->post('/papeletas/organizar', $base + ['criterio' => 'antiguedad', 'solo_sin_tramo' => '1'])->assertSessionHas('error', 'No hay papeletas de esos sitios en ese paso sin tramo asignado.');
        $this->get('/papeletas/cortejo?anio_cofrade_id='.$anio->id)->assertOk();
    }

    public function test_el_hermano_descarga_sus_datos_y_pide_la_baja(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['email' => 'luz@correo.es']);
        $causa = CausaBaja::query()->create(['nombre' => 'Voluntaria']);
        $cuenta = CuentaPortal::query()->create(['email' => 'luz@correo.es']);
        $this->actingAs($cuenta, 'portal');

        $this->get('/portal/datos/descargar')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/portal/datos')->assertSee('Quiero solicitar la baja');
        $this->post('/portal/baja', ['motivo' => 'Me mudo'])->assertSessionHasErrors('confirmar');
        $this->post('/portal/baja', ['motivo' => 'Me mudo', 'confirmar' => '1'])->assertSessionHas('ok');
        $this->post('/portal/baja', ['confirmar' => '1'])->assertSessionHas('error', 'Ya has solicitado la baja. Secretaría la tramitará en breve.');
        $this->get('/portal/datos')->assertSee('Anular la solicitud');

        $this->entrarComo('secretaria');
        $this->get('/gestion')->assertSee('1 hermano ha pedido la baja desde la zona de hermanos');
        $this->get('/hermanos/solicitudes-alta')->assertSee('Me mudo');
        $this->get("/hermanos/{$hermano->id}")->assertSee('Ha solicitado la baja desde la zona de hermanos');
        $this->post("/hermanos/{$hermano->id}/baja", ['fecha_baja' => now()->toDateString(), 'causa_baja_id' => $causa->id])->assertRedirect();
        $this->assertSame('tramitada', SolicitudBaja::query()->sole()->estado);
    }
}
