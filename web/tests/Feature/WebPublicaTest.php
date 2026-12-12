<?php

namespace Tests\Feature;

use App\Models\CuentaPortal;
use App\Models\Enser;
use App\Models\Evento;
use App\Models\Hermano;
use App\Models\Noticia;
use App\Models\NoticiaImagen;
use App\Models\SolicitudAlta;
use App\Models\Titular;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebPublicaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_muestra_noticias_actos_y_titulares_publicos(): void
    {
        $this->anioActualConImporte();
        Noticia::query()->create(['titulo' => 'Besamanos extraordinario', 'slug' => 'besamanos', 'cuerpo' => 'Texto', 'publicada' => true, 'publicada_en' => now()->subDay()]);
        Noticia::query()->create(['titulo' => 'Borrador secreto', 'slug' => 'borrador', 'cuerpo' => 'Texto', 'publicada' => false]);
        Noticia::query()->create(['titulo' => 'Noticia programada', 'slug' => 'programada', 'cuerpo' => 'Texto', 'publicada' => true, 'publicada_en' => now()->addWeek()]);
        Evento::query()->create(['titulo' => 'Solemne Triduo', 'tipo' => 'culto', 'inicio' => now()->addDays(3), 'publico' => true]);
        Evento::query()->create(['titulo' => 'Reunión interna de junta', 'tipo' => 'reunion', 'inicio' => now()->addDays(4), 'publico' => false]);
        Titular::query()->create(['nombre' => 'Cristo Salvador Resucitado', 'orden' => 1]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertSee('Besamanos extraordinario')
            ->assertDontSee('Borrador secreto')
            ->assertDontSee('Noticia programada')
            ->assertSee('Solemne Triduo')
            ->assertDontSee('Reunión interna de junta')
            ->assertSee('Cristo Salvador Resucitado');
    }

    public function test_paginas_publicas(): void
    {
        $this->anioActualConImporte();
        Noticia::query()->create(['titulo' => 'Cartel de Semana Santa', 'slug' => 'cartel', 'cuerpo' => 'Presentación del cartel', 'publicada' => true, 'publicada_en' => now()->subHour()]);
        Noticia::query()->create(['titulo' => 'Borrador', 'slug' => 'borrador', 'cuerpo' => 'Texto', 'publicada' => false]);
        Enser::query()->create(['codigo' => 'E-1', 'nombre' => 'Estandarte corporativo', 'categoria' => 'Bordados', 'visible_web' => true]);
        Enser::query()->create(['codigo' => 'E-2', 'nombre' => 'Escalera del almacén', 'visible_web' => false]);

        $this->get('/la-hermandad')->assertOk()->assertSee('Historia');
        $this->get('/titulares')->assertOk();
        $this->get('/actos')->assertOk();
        $this->get('/patrimonio')->assertOk()->assertSee('Estandarte corporativo')->assertSee('Bordados')->assertDontSee('Escalera del almacén');
        $this->get('/noticias')->assertOk()->assertSee('Cartel de Semana Santa')->assertDontSee('Borrador');
        $this->get('/noticias/cartel')->assertOk()->assertSee('Presentación del cartel');
        $this->get('/noticias/borrador')->assertNotFound();
        $this->get('/imagenes/patrimonio/'.Enser::query()->where('codigo', 'E-2')->value('id'))->assertNotFound();
    }

    public function test_gestion_de_noticias_y_textos_con_permisos(): void
    {
        $this->anioActualConImporte();
        $this->entrarComo('consulta');
        $this->get('/contenido/noticias')->assertForbidden();
        $this->put('/contenido', ['web_historia' => 'x'])->assertForbidden();

        $this->entrarComo('secretaria');
        $this->get('/contenido/noticias')->assertOk();
        $this->get('/contenido/noticias/nueva')->assertOk();

        $datos = ['titulo' => 'Función principal de instituto', 'cuerpo' => 'Celebraremos la función', 'publicada' => '1'];
        $this->post('/contenido/noticias', $datos)->assertRedirect(route('contenido.noticias.index'));
        $this->post('/contenido/noticias', $datos)->assertRedirect();
        $this->assertSame(['funcion-principal-de-instituto', 'funcion-principal-de-instituto-2'], Noticia::query()->orderBy('id')->pluck('slug')->all());

        $noticia = Noticia::query()->orderBy('id')->firstOrFail();
        $this->assertTrue($noticia->visible());
        $this->get("/contenido/noticias/{$noticia->id}/editar")->assertOk();
        $this->put("/contenido/noticias/{$noticia->id}", ['titulo' => 'Función principal', 'cuerpo' => 'Nuevo texto', 'publicada' => '0'])->assertRedirect();
        $noticia->refresh();
        $this->assertSame(['funcion-principal', false], [$noticia->slug, $noticia->publicada]);
        $this->get('/noticias/funcion-principal')->assertNotFound();

        $this->delete("/contenido/noticias/{$noticia->id}")->assertRedirect();
        $this->assertSame(1, Noticia::query()->count());

        $this->post('/contenido/titulares', ['nombre' => 'Ntra. Sra. del Alba y Rocío', 'orden' => 2])->assertRedirect(route('contenido.titulares.index'));
        $this->get('/titulares')->assertSee('Ntra. Sra. del Alba y Rocío');

        $this->put('/contenido', ['web_historia' => 'Fundada por un grupo de jóvenes', 'web_email' => 'secretaria@hermandad.es', 'web_instagram' => 'no-es-url'])->assertSessionHasErrors('web_instagram');
        $this->put('/contenido', ['web_historia' => 'Fundada por un grupo de jóvenes', 'web_email' => 'secretaria@hermandad.es'])->assertSessionHas('ok');
        $this->get('/la-hermandad')->assertSee('Fundada por un grupo de jóvenes')->assertSee('secretaria@hermandad.es');
    }

    public function test_los_actos_de_la_agenda_se_marcan_como_publicos(): void
    {
        $this->anioActualConImporte();
        $this->entrarComo('secretaria');

        $fecha = now()->addDays(5)->toDateString();
        $this->post('/agenda', ['titulo' => 'Vía crucis', 'tipo' => 'culto', 'fecha' => $fecha, 'hora_inicio' => '20:00', 'publico' => '1'])->assertRedirect();
        $this->post('/agenda', ['titulo' => 'Ensayo de costaleros', 'tipo' => 'ensayo', 'fecha' => $fecha, 'hora_inicio' => '22:00', 'publico' => '0'])->assertRedirect();

        $this->get('/actos')->assertOk()->assertSee('Vía crucis')->assertDontSee('Ensayo de costaleros');
    }

    public function test_paginas_legales_con_texto_modelo_o_propio(): void
    {
        $this->anioActualConImporte();
        $this->get('/privacidad')->assertOk()->assertSee('Responsable del tratamiento')->assertSee('Texto modelo');
        $this->get('/aviso-legal')->assertOk()->assertSee('Titular de la web');
        $this->get('/')->assertSee(route('web.privacidad'), false)->assertSee(route('web.aviso-legal'), false);

        $this->entrarComo('secretaria');
        $this->put('/contenido', ['web_privacidad' => "## Nuestros datos\nTratamos tus datos con **mucho cuidado**."])->assertSessionHas('ok');
        $this->get('/privacidad')->assertOk()->assertSee('<h2>Nuestros datos</h2>', false)->assertSee('<strong>mucho cuidado</strong>', false)->assertDontSee('Texto modelo');
    }

    public function test_mapa_web_y_robots_para_los_buscadores(): void
    {
        $this->anioActualConImporte();
        Noticia::query()->create(['titulo' => 'Publicada', 'slug' => 'publicada', 'cuerpo' => 'Texto', 'publicada' => true, 'publicada_en' => now()->subDay()]);
        Noticia::query()->create(['titulo' => 'Borrador', 'slug' => 'borrador', 'cuerpo' => 'Texto', 'publicada' => false]);

        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('web.noticia', 'publicada').'</loc>', false)
            ->assertSee('<loc>'.route('web.titulares').'</loc>', false)
            ->assertDontSee('borrador');

        $this->get('/robots.txt')->assertOk()
            ->assertSee('Disallow: /gestion')
            ->assertSee('Sitemap: '.route('web.sitemap'));
    }

    public function test_el_formato_de_las_noticias_es_seguro(): void
    {
        $this->anioActualConImporte();
        Noticia::query()->create([
            'titulo' => 'Con formato', 'slug' => 'con-formato', 'publicada' => true, 'publicada_en' => now()->subHour(),
            'cuerpo' => "Hola **mundo**\nsegunda línea\n\n<script>alert(1)</script>\n\n[malo](javascript:alert(1)) y [bueno](https://ejemplo.es)",
        ]);

        $this->get('/noticias/con-formato')->assertOk()
            ->assertSee('<strong>mundo</strong><br>', false)
            ->assertSee('href="https://ejemplo.es"', false)
            ->assertDontSee('<script>alert(1)', false)
            ->assertDontSee('javascript:', false);
        $this->assertSame('Hola mundo segunda línea malo y bueno', Noticia::query()->sole()->entradilla());
    }

    public function test_galeria_de_fotos_de_una_noticia(): void
    {
        Storage::fake('local');
        $this->anioActualConImporte();
        $this->entrarComo('secretaria');

        $this->post('/contenido/noticias', [
            'titulo' => 'Besamanos', 'cuerpo' => 'Fotos del besamanos', 'publicada' => '1',
            'galeria' => [UploadedFile::fake()->image('uno.jpg', 300, 200), UploadedFile::fake()->image('dos.jpg', 300, 200)],
        ])->assertRedirect();
        $noticia = Noticia::query()->sole();
        [$uno, $dos] = $noticia->imagenes->all();
        Storage::disk('local')->assertExists($uno->ruta);

        $this->get("/noticias/{$noticia->slug}")->assertOk()->assertSee(route('web.imagen.galeria', [$noticia->id, $uno->id]), false);
        $this->get(route('web.imagen.galeria', [$noticia->id, $dos->id]))->assertOk();
        $this->get("/contenido/noticias/{$noticia->id}/editar")->assertOk()->assertSee('quitar_galeria[]', false);

        $this->put("/contenido/noticias/{$noticia->id}", ['titulo' => 'Besamanos', 'cuerpo' => 'Fotos', 'publicada' => '0', 'quitar_galeria' => [$uno->id]])->assertRedirect();
        Storage::disk('local')->assertMissing($uno->ruta);
        $this->assertSame([$dos->id], NoticiaImagen::query()->pluck('id')->all());
        $this->get(route('web.imagen.galeria', [$noticia->id, $dos->id]))->assertNotFound();
        $this->get(route('contenido.noticias.galeria', [$noticia->id, $dos->id]))->assertOk();

        $this->delete("/contenido/noticias/{$noticia->id}")->assertRedirect();
        Storage::disk('local')->assertMissing($dos->ruta);
        $this->assertSame(0, NoticiaImagen::query()->count());
    }

    public function test_hazte_hermano_y_alta_desde_la_solicitud(): void
    {
        $anio = $this->anioActualConImporte();
        $datos = [
            'nombre' => 'Lucía', 'apellido1' => 'Moreno', 'apellido2' => 'Ruiz', 'sexo' => 'M', 'fecha_nacimiento' => now()->subYears(30)->toDateString(),
            'dni' => '12345678Z', 'email' => 'Lucia@Correo.es', 'telefono' => '600111222', 'domicilio' => 'C/ Llana 3', 'codigo_postal' => '23680',
            'localidad' => 'Alcalá la Real', 'provincia' => 'Jaén',
            'bautismo_parroquia' => 'Santo Domingo', 'bautismo_fecha' => now()->subYears(29)->toDateString(), 'bautismo_libro' => '12', 'bautismo_folio' => '34', 'bautismo_numero' => '56',
            'password' => 'Secreta12345', 'password_confirmation' => 'Secreta12345',
            'consentimiento_comunicaciones' => '1',
        ];

        $this->get('/hazte-hermano')->assertOk()->assertSee('política de privacidad')->assertSee('Repite la contraseña');
        $this->post('/hazte-hermano', $datos)->assertSessionHasErrors('acepto_privacidad');
        $this->post('/hazte-hermano', ['bautismo_libro' => '', 'password_confirmation' => 'otra', 'iban' => 'ES9121000418450200051332'] + $datos + ['acepto_privacidad' => '1'])
            ->assertSessionHasErrors(['bautismo_libro', 'password', 'titular_nombre']);
        $this->post('/hazte-hermano', ['fecha_nacimiento' => now()->subYears(8)->toDateString(), 'dni' => ''] + $datos + ['acepto_privacidad' => '1'])->assertSessionHasErrors('tutor')->assertSessionDoesntHaveErrors('dni');
        $this->post('/hazte-hermano', $datos + ['acepto_privacidad' => '1', 'web' => 'http://spam.example'])->assertRedirect(route('web.alta.enviada'));
        $this->assertSame(0, SolicitudAlta::query()->count());

        $this->post('/hazte-hermano', $datos + ['acepto_privacidad' => '1'])->assertRedirect(route('web.alta.enviada'));
        $this->post('/hazte-hermano', ['nombre' => 'Otro', 'apellido1' => 'Solicitante', 'acepto_privacidad' => '1'] + $datos)->assertRedirect();
        [$solicitud, $otra] = SolicitudAlta::query()->orderBy('id')->get()->all();
        $this->assertSame(['lucia@correo.es', 'pendiente', true], [$solicitud->email, $solicitud->estado, $solicitud->consentimiento_comunicaciones]);

        $this->entrarComo('consulta');
        $this->get('/hermanos/solicitudes-alta')->assertForbidden();

        $this->entrarComo('secretaria');
        $this->get('/gestion')->assertSee('2 solicitudes de alta recibidas por la web');
        $this->get('/hermanos/solicitudes-alta')->assertOk()->assertSee('Lucía Moreno');
        $this->get("/hermanos/nuevo?solicitud={$solicitud->id}")->assertOk()->assertSee('value="Lucía"', false)->assertSee('solicitud_alta_id', false)->assertSee('value="Santo Domingo"', false);
        $this->assertNull(CuentaPortal::query()->where('email', 'lucia@correo.es')->first());

        $this->post('/hermanos', [
            'nombre' => 'Lucía', 'apellido1' => 'Moreno', 'sexo' => 'M', 'fecha_nacimiento' => $solicitud->fecha_nacimiento->toDateString(),
            'email' => 'lucia@correo.es', 'domicilio' => 'C/ Llana 3', 'localidad' => 'Alcalá la Real', 'provincia' => 'Jaén',
            'bautismo_parroquia' => 'Santo Domingo', 'bautismo_libro' => '12',
            'anio_alta_id' => $anio->id, 'solicitud_alta_id' => $solicitud->id,
        ])->assertRedirect();
        $hermano = Hermano::query()->where('email', 'lucia@correo.es')->sole();
        $this->assertSame(['alta', $hermano->id, null], [$solicitud->fresh()?->estado, $solicitud->fresh()?->hermano_id, $solicitud->fresh()?->getAttributes()['password']]);
        $this->assertSame(['Santo Domingo', '12'], [$hermano->bautismo_parroquia, $hermano->bautismo_libro]);
        $cuenta = CuentaPortal::query()->where('email', 'lucia@correo.es')->sole();
        $this->assertTrue(Hash::check('Secreta12345', (string) $cuenta->password));
        $this->get("/hermanos/{$hermano->id}/solicitud")->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->post("/hermanos/solicitudes-alta/{$otra->id}/descartar")->assertSessionHas('ok');
        $this->post("/hermanos/solicitudes-alta/{$otra->id}/descartar")->assertSessionHas('error');
        $this->assertSame('descartada', $otra->fresh()?->estado);
        $this->get("/hermanos/nuevo?solicitud={$otra->id}")->assertRedirect();
    }
}
