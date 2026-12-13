<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Comunicado;
use App\Models\CuentaPortal;
use App\Models\Estacion;
use App\Models\Evento;
use App\Models\Hermano;
use App\Models\Noticia;
use App\Models\SolicitudTunica;
use App\Models\Tunica;
use App\Services\AjusteService;
use App\Services\CambioAnioService;
use App\Support\Iban;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebYPortalNovedadesTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
    }

    public function test_cuenta_atras_y_semana_santa(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-cuenta-atras', false);
        $this->get('/semana-santa')->assertOk()->assertSee('Muy pronto publicaremos');

        $estacion = Estacion::query()->create(['anio_cofrade_id' => $this->anio->id, 'fecha' => now()->addDays(10)->toDateString(), 'hora_salida' => '18:30']);
        $this->entrarComo('secretaria');
        $this->put('/papeletas/estacion', [
            'anio_cofrade_id' => $this->anio->id,
            'fecha' => now()->addDays(10)->toDateString(),
            'hora_salida' => '18:30',
            'itinerario' => "18:30 Salida de la parroquia\n19.15 - Plaza Mayor\nCarrera oficial",
        ])->assertSessionHas('ok');

        $this->assertSame([
            ['hora' => '18:30', 'lugar' => 'Salida de la parroquia'],
            ['hora' => '19:15', 'lugar' => 'Plaza Mayor'],
            ['hora' => null, 'lugar' => 'Carrera oficial'],
        ], $estacion->fresh()?->puntosItinerario());

        $this->get('/')->assertOk()->assertSee('data-cuenta-atras', false)->assertSee('salida a las 18:30');
        $this->get('/semana-santa')->assertOk()->assertSee('Plaza Mayor')->assertSee('19:15')->assertSee('Carrera oficial');

        $estacion->update(['fecha' => now()->subDays(2)->toDateString()]);
        $this->get('/')->assertOk()->assertDontSee('data-cuenta-atras', false);
    }

    public function test_galeria_y_calendario_publico(): void
    {
        $base = ['cuerpo' => 'Texto', 'publicada' => true, 'publicada_en' => now()->subDay()];
        Noticia::query()->create($base + ['titulo' => 'Besamanos con fotos', 'slug' => 'besamanos', 'imagen' => 'web/noticias/a.jpg']);
        Noticia::query()->create($base + ['titulo' => 'Aviso sin fotos', 'slug' => 'aviso']);
        Noticia::query()->create(['titulo' => 'Borrador con foto', 'slug' => 'borrador', 'cuerpo' => 'x', 'publicada' => false, 'imagen' => 'web/noticias/b.jpg']);

        $this->get('/galeria')->assertOk()->assertSee('Besamanos con fotos')->assertDontSee('Aviso sin fotos')->assertDontSee('Borrador con foto');

        $tipo = array_key_first(Evento::TIPOS);
        Evento::query()->create(['titulo' => 'Triduo público', 'tipo' => $tipo, 'inicio' => now()->addDays(3), 'todo_el_dia' => false, 'publico' => true]);
        Evento::query()->create(['titulo' => 'Reunión interna', 'tipo' => $tipo, 'inicio' => now()->addDays(4), 'todo_el_dia' => false, 'publico' => false]);

        $ics = $this->get('/actos.ics')->assertOk()->assertHeader('content-type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringContainsString('SUMMARY:Triduo público', (string) $ics);
        $this->assertStringNotContainsString('Reunión interna', (string) $ics);
        $this->get('/actos')->assertOk()->assertSee('webcal://', false);
    }

    public function test_pagina_colabora(): void
    {
        $this->get('/colabora')->assertOk()->assertSee('Hazte hermano')->assertDontSee('Transferencia');

        $this->entrarComo('secretaria');
        $this->put('/contenido', ['web_iban_donativos' => 'ES00 1234'])->assertSessionHasErrors('web_iban_donativos');
        $this->put('/contenido', ['web_colaborar' => 'Ayúdanos con **la cera**', 'web_bizum' => '01234', 'web_iban_donativos' => 'es79 2100 0813 6101 2345 6789'])->assertSessionHas('ok');
        $this->assertSame('01234', app(AjusteService::class)->textosWeb()['web_bizum']);

        $this->get('/colabora')->assertOk()->assertSee('<strong>la cera</strong>', false)->assertSee('01234')->assertSee(Iban::formatear('ES7921000813610123456789'));
    }

    public function test_avisos_a_hermanos(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 3, 'email' => 'eva@correo.es', 'anio_alta_id' => $this->anio->id, 'fecha_alta' => now()->subYears(12)->toDateString()]);

        $this->entrarComo('consulta');
        $this->get('/contenido/avisos')->assertForbidden();

        $this->entrarComo('secretaria');
        $this->get('/contenido/avisos/nuevo')->assertOk();
        $this->post('/contenido/avisos', ['titulo' => 'Cambio de hora del triduo', 'texto' => 'Será a las **20:00**.', 'visible_desde' => now()->toDateString(), 'importante' => '1'])->assertRedirect('/contenido/avisos');
        $this->post('/contenido/avisos', ['titulo' => 'Aviso caducado', 'texto' => 'Ya pasó', 'visible_desde' => now()->subMonth()->toDateString(), 'visible_hasta' => now()->subDay()->toDateString()])->assertRedirect();
        $this->post('/contenido/avisos', ['titulo' => 'Mal', 'texto' => 'x', 'visible_desde' => now()->toDateString(), 'visible_hasta' => now()->subDay()->toDateString()])->assertSessionHasErrors('visible_hasta');
        $this->get('/contenido/avisos')->assertOk()->assertSee('Visible')->assertSee('Caducado');
        $comunicado = Comunicado::query()->where('titulo', 'Cambio de hora del triduo')->sole();
        $this->put("/contenido/avisos/{$comunicado->id}", ['titulo' => 'Cambio de hora del triduo', 'texto' => 'Será a las **20:30**.', 'visible_desde' => now()->toDateString()])->assertRedirect();

        $this->actingAs(CuentaPortal::query()->create(['email' => 'eva@correo.es'])->refresh(), 'portal');
        $this->get('/portal')->assertOk()->assertSee('Cambio de hora del triduo')->assertDontSee('Aviso caducado')->assertSee('12 años');
        $this->get('/portal/avisos')->assertOk()->assertSee('<strong>20:30</strong>', false)->assertDontSee('Aviso caducado');
        $this->assertSame($hermano->id, Hermano::query()->where('email', 'eva@correo.es')->value('id'));
    }

    public function test_pedir_tunica_desde_el_portal(): void
    {
        Tunica::query()->create(['codigo' => 'T-0001', 'talla' => 'M', 'estado' => 'buena']);
        $hermano = Hermano::factory()->create(['numero' => 4, 'email' => 'luis@correo.es', 'anio_alta_id' => $this->anio->id]);
        $cuenta = CuentaPortal::query()->create(['email' => 'luis@correo.es'])->refresh();
        $this->actingAs($cuenta, 'portal');

        $this->get('/portal/papeleta')->assertOk()->assertSee('Pedir túnica');
        $this->post('/portal/tunica', ['talla' => 'M', 'altura_cm' => 300])->assertSessionHasErrors('altura_cm');
        $this->post('/portal/tunica', ['talla' => 'M', 'altura_cm' => 172, 'observaciones' => 'Me vale la del año pasado'])->assertRedirect(route('portal.papeleta'));
        $this->post('/portal/tunica', ['talla' => 'L'])->assertSessionHas('error', 'Ya has pedido la túnica este año. Te la prepararán en breve.');
        $solicitud = SolicitudTunica::query()->sole();
        $this->assertSame([$hermano->id, 'M', 172, 'pendiente'], [$solicitud->hermano_id, $solicitud->talla, $solicitud->altura_cm, $solicitud->estado]);
        $this->get('/portal/papeleta')->assertOk()->assertSee('Pendiente');

        $this->entrarComo('secretaria');
        $this->get('/gestion')->assertOk()->assertSee('1 petición de túnica');
        $this->get('/tunicas')->assertOk()->assertSee('Me vale la del año pasado')->assertSee('Ver libres de su talla');
        $this->post("/tunicas/solicitudes/{$solicitud->id}/atendida")->assertSessionHas('ok');
        $this->post("/tunicas/solicitudes/{$solicitud->id}/atendida")->assertSessionHas('error');

        $this->entrarComo('consulta');
        $this->post("/tunicas/solicitudes/{$solicitud->id}/descartada")->assertForbidden();

        $this->actingAs($cuenta, 'portal');
        $this->get('/portal/papeleta')->assertOk()->assertSee('Tu túnica está preparada');
    }

    public function test_fichas_incompletas(): void
    {
        Hermano::factory()->create(['numero' => 1, 'nombre' => 'Completo', 'dni' => '12345678Z', 'telefono' => '600000000', 'email' => 'a@a.es', 'domicilio' => 'C/ Real 1', 'codigo_postal' => '23680'])->forceFill(['fecha_nacimiento' => '1980-01-01'])->save();
        Hermano::factory()->create(['numero' => 2, 'nombre' => 'Sintelefono', 'dni' => '87654321X', 'telefono' => null, 'telefono_fijo' => null, 'email' => 'b@b.es', 'domicilio' => 'C/ Real 2', 'codigo_postal' => '23680'])->forceFill(['fecha_nacimiento' => '1980-01-01'])->save();

        $this->entrarComo('tesoreria');
        $this->get('/hermanos/incompletas')->assertForbidden();

        $this->entrarComo('secretaria');
        $this->get('/hermanos/incompletas')->assertOk()->assertSee('Sintelefono')->assertDontSee('Completo');
        $this->get('/hermanos/incompletas?falta=telefono')->assertOk()->assertSee('Sintelefono');
        $this->get('/hermanos/incompletas?falta=dni')->assertOk()->assertDontSee('Sintelefono');
        $this->get('/hermanos')->assertOk()->assertSee(route('hermanos.incompletas'));
    }

    public function test_asistente_de_cambio_de_anio(): void
    {
        $this->entrarComo('secretaria');
        $this->get('/cambio-de-anio')->assertForbidden();

        $this->entrarComo('admin');
        $this->get('/cambio-de-anio')->assertOk()->assertSee('Importe de la cuota')->assertSee('Recibos generados')->assertSee('Hecho');

        $siguiente = AnioCofrade::factory()->create(['anio_inicio' => $this->anio->anio_inicio + 1]);
        $this->get("/cambio-de-anio?anio_cofrade_id={$siguiente->id}")->assertOk()->assertSee($siguiente->nombre)->assertSee('de 8 hechas');
        $hechas = array_column(array_filter(app(CambioAnioService::class)->tareas($siguiente), fn (array $t) => $t['hecho']), 'titulo');
        $this->assertSame([], array_values(array_diff($hechas, ['Copia de seguridad reciente'])));
    }
}
