<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/gestion')->assertRedirect(route('login'));
        $this->get('/hermanos')->assertRedirect(route('login'));
        $this->get('/')->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_muestra_el_formulario_de_acceso(): void
    {
        $this->get('/login')->assertOk()->assertSee('Correo electrónico');
    }

    public function test_accede_con_credenciales_correctas(): void
    {
        $usuario = User::factory()->create(['password' => 'Secreta12345']);
        $usuario->assignRole('consulta');

        $this->post('/login', ['email' => $usuario->email, 'password' => 'Secreta12345'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_rechaza_credenciales_incorrectas(): void
    {
        $usuario = User::factory()->create(['password' => 'Secreta12345']);

        $this->from('/login')->post('/login', ['email' => $usuario->email, 'password' => 'mal'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Las credenciales no son correctas.']);

        $this->assertGuest();
    }

    public function test_bloquea_tras_cinco_intentos_fallidos(): void
    {
        $usuario = User::factory()->create(['password' => 'Secreta12345']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $usuario->email, 'password' => 'mal']);
        }

        $this->post('/login', ['email' => $usuario->email, 'password' => 'Secreta12345'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_cerrar_sesion(): void
    {
        $this->entrarComo('consulta');

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_un_usuario_autenticado_no_ve_el_login(): void
    {
        $this->entrarComo('consulta');

        $this->get('/login')->assertRedirect(route('dashboard'));
    }

    public function test_cambiar_contrasena(): void
    {
        $usuario = User::factory()->create(['password' => 'Antigua12345']);
        $usuario->assignRole('consulta');

        $this->actingAs($usuario)->put('/perfil/password', [
            'password_actual' => 'Antigua12345',
            'password' => 'Nueva123456',
            'password_confirmation' => 'Nueva123456',
        ])->assertSessionHas('ok');

        $this->assertTrue(password_verify('Nueva123456', $usuario->fresh()->password));
    }

    public function test_cambiar_contrasena_exige_la_actual_y_una_segura(): void
    {
        $this->entrarComo('consulta');

        $this->put('/perfil/password', [
            'password_actual' => 'incorrecta',
            'password' => 'corta',
            'password_confirmation' => 'corta',
        ])->assertSessionHasErrors(['password_actual', 'password']);
    }

    public function test_cabeceras_de_seguridad(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
