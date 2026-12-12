<?php

namespace Tests\Feature;

use App\Http\Middleware\AccesoLocalAutomatico;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesoLocalAutomaticoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anioActualConImporte();
        $this->usuarioConRol('consulta');
    }

    public function test_entra_como_administrador_desde_este_ordenador(): void
    {
        $admin = $this->usuarioConRol('admin');
        $this->activar();

        $respuesta = $this->get('http://127.0.0.1/');
        $this->assertSame(200, $respuesta->status(), (string) $respuesta->headers->get('Location'));
        $respuesta->assertSee('Inicio');
        $this->assertAuthenticatedAs($admin);

        $this->app['env'] = 'testing';
        $this->post('http://127.0.0.1/logout')->assertRedirect()->assertCookie(AccesoLocalAutomatico::COOKIE_PAUSA);
        $this->assertGuest();
        $this->app['env'] = 'local';
        $this->withCookie(AccesoLocalAutomatico::COOKIE_PAUSA, '1')->get('http://127.0.0.1/login')->assertOk();
        $this->assertGuest();
    }

    public function test_no_entra_si_no_se_cumplen_todas_las_condiciones(): void
    {
        $this->usuarioConRol('admin');

        $this->get('http://localhost/gestion')->assertRedirect('/login');
        $this->assertGuest();

        $this->activar();
        $this->get('http://192.168.1.20/gestion')->assertRedirect();
        $this->assertGuest();
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.20'])->get('http://localhost/gestion')->assertRedirect();
        $this->assertGuest();
        $this->withHeader('X-Forwarded-For', '8.8.8.8')->get('http://localhost/gestion')->assertRedirect();
        $this->assertGuest();
        $this->get('http://web-de-otro.example/gestion')->assertRedirect();
        $this->assertGuest();

        $this->app['env'] = 'production';
        $this->get('http://localhost/gestion')->assertRedirect();
        $this->assertGuest();
    }

    public function test_vale_con_el_nombre_propio_configurado(): void
    {
        $admin = $this->usuarioConRol('admin');
        $this->activar();

        config(['resucitado.acceso_local.hosts' => 'hermandad.casa, resucitado.local']);
        $this->get('http://hermandad.casa/')->assertOk();
        $this->assertAuthenticatedAs($admin);

        $this->app['auth']->forgetGuards();
        $this->get('http://resucitado.localhost/')->assertOk();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_usa_el_email_configurado(): void
    {
        $this->usuarioConRol('admin');
        $elegido = $this->usuarioConRol('admin');
        $this->activar();
        config(['resucitado.acceso_local.email' => $elegido->email]);

        $this->get('http://localhost/')->assertOk();
        $this->assertAuthenticatedAs($elegido);
    }

    private function activar(): void
    {
        $this->app['env'] = 'local';
        config(['resucitado.acceso_local.automatico' => true]);
    }
}
