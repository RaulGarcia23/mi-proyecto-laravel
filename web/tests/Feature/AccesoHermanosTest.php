<?php

namespace Tests\Feature;

use App\Models\CuentaPortal;
use App\Models\Hermano;
use App\Models\User;
use App\Notifications\ConfirmarRegistroHermano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccesoHermanosTest extends TestCase
{
    use RefreshDatabase;

    public function test_dar_rol_de_gestion_a_un_hermano_y_entrar_desde_la_zona_de_hermanos(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['numero' => 10, 'email' => 'tesorero@correo.es']);
        $admin = $this->entrarComo('admin');

        $this->get('/usuarios')->assertOk()->assertSee('Dar acceso a la gestión a un hermano');
        $this->post('/usuarios/hermano', ['hermano_id' => $hermano->id, 'rol' => 'tesoreria'])->assertSessionHas('error', "Indica una contraseña para crear el usuario de {$hermano->nombre_completo}.");
        $this->post('/usuarios/hermano', ['hermano_id' => $hermano->id, 'rol' => 'tesoreria', 'password' => 'Secreta12345', 'password_confirmation' => 'Secreta12345'])->assertSessionHas('ok', "{$hermano->nombre_completo} tiene ahora el rol «Tesorería».");
        $usuario = User::query()->where('hermano_id', $hermano->id)->sole();
        $this->assertSame([$hermano->nombre_completo, 'tesorero@correo.es', ['tesoreria']], [$usuario->name, $usuario->email, $usuario->getRoleNames()->all()]);

        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertSee('Acceso a la gestión');
        $this->post('/usuarios/hermano', ['hermano_id' => $hermano->id, 'rol' => 'secretaria'])->assertSessionHas('ok');
        $this->assertSame(['secretaria'], $usuario->fresh()?->getRoleNames()->all());
        $this->assertSame(1, User::query()->where('hermano_id', $hermano->id)->count());
        $this->assertTrue(Hash::check('Secreta12345', (string) $usuario->fresh()?->getAuthPassword()));

        $this->put("/usuarios/{$usuario->id}", ['name' => $hermano->nombre_completo, 'email' => 'tesorero@correo.es', 'rol' => 'secretaria', 'password' => 'Nueva123456', 'password_confirmation' => 'Nueva123456'])->assertSessionHas('ok');
        $this->assertTrue(Hash::check('Nueva123456', (string) $usuario->fresh()?->getAuthPassword()));

        $otro = Hermano::factory()->create(['email' => 'tesorero@correo.es']);
        $this->post('/usuarios/hermano', ['hermano_id' => $otro->id, 'rol' => 'consulta', 'password' => 'Secreta12345', 'password_confirmation' => 'Secreta12345'])
            ->assertSessionHas('error', "El correo tesorero@correo.es ya lo usa el usuario «{$hermano->nombre_completo}». Indica otro correo.");

        $this->post('/logout');
        $this->actingAs(CuentaPortal::query()->create(['email' => 'tesorero@correo.es']), 'portal');
        $this->get('/portal')->assertOk()->assertSee('Ir a la gestión');
        $this->post('/portal/gestion')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($usuario->fresh() ?? $usuario, 'web');
        $this->get('/hermanos/nuevo')->assertOk();
        $this->get('/usuarios')->assertForbidden();

        $this->actingAs($admin, 'web');
        $this->post('/usuarios/hermano', ['hermano_id' => $hermano->id, 'rol' => ''])->assertSessionHas('ok', "{$hermano->nombre_completo} ya no tiene acceso a la gestión.");
        $this->assertSame(0, User::query()->where('hermano_id', $hermano->id)->count());
        $this->get('/portal')->assertDontSee('Ir a la gestión');
        $this->post('/portal/gestion')->assertForbidden();
    }

    public function test_un_hermano_de_la_junta_entra_por_el_login_unico_en_la_gestion_y_en_su_zona(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['email' => 'secretario@correo.es']);
        CuentaPortal::query()->create(['email' => 'secretario@correo.es', 'password' => 'Secreta12345']);
        $usuario = User::query()->create(['name' => $hermano->nombre_completo, 'hermano_id' => $hermano->id]);
        $usuario->assignRole('secretaria');

        $this->post('/login', ['email' => 'Secretario@correo.es', 'password' => 'Secreta12345'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($usuario, 'web');
        $this->assertAuthenticated('portal');
        $this->get('/gestion')->assertOk()->assertSee('Mi zona de hermano');
        $this->get('/portal')->assertOk()->assertSee('Ir a la gestión');
        $this->get('/usuarios')->assertForbidden();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest('web');
        $this->assertGuest('portal');
    }

    public function test_un_hermano_sin_rol_entra_solo_en_su_zona_y_respeta_la_pagina_pedida(): void
    {
        $this->anioActualConImporte();
        Hermano::factory()->create(['email' => 'pepe@correo.es']);
        CuentaPortal::query()->create(['email' => 'pepe@correo.es', 'password' => 'Secreta12345']);

        $this->get('/portal/cuotas')->assertRedirect(route('login'));
        $this->post('/login', ['email' => 'pepe@correo.es', 'password' => 'Secreta12345'])->assertRedirect(route('portal.cuotas'));
        $this->assertAuthenticated('portal');
        $this->assertGuest('web');
    }

    public function test_un_usuario_de_gestion_vinculado_a_un_hermano_tambien_entra_en_su_zona(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['email' => 'admin.hermano@correo.es']);
        $usuario = User::factory()->create(['email' => 'admin@resucitado.local', 'password' => 'Secreta12345', 'hermano_id' => $hermano->id]);
        $usuario->assignRole('admin');

        $this->post('/login', ['email' => 'admin@resucitado.local', 'password' => 'Secreta12345'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($usuario, 'web');
        $this->assertAuthenticated('portal');
        $this->get('/portal')->assertOk()->assertSee($hermano->nombre_completo);
    }

    public function test_no_se_puede_quitar_el_ultimo_administrador_ni_dar_acceso_a_un_hermano_de_baja(): void
    {
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create();
        $baja = Hermano::factory()->deBaja()->create();
        $yo = $this->entrarComo('admin');
        $yo->delete();

        $otro = $this->entrarComo('admin');
        $this->post('/usuarios/hermano', ['hermano_id' => $baja->id, 'rol' => 'consulta'])->assertSessionHas('error', 'No se puede dar acceso a la gestión a un hermano de baja.');
        $this->post('/usuarios/hermano', ['hermano_id' => $hermano->id, 'rol' => 'admin', 'password' => 'Secreta12345', 'password_confirmation' => 'Secreta12345'])->assertSessionHas('ok');
        $otro->delete();

        $this->actingAs(User::query()->where('hermano_id', $hermano->id)->sole(), 'web');
        $this->post('/usuarios/hermano', ['hermano_id' => $hermano->id, 'rol' => 'consulta'])->assertSessionHas('error');
        $this->assertTrue(User::query()->where('hermano_id', $hermano->id)->sole()->hasRole('admin'));
    }

    public function test_un_hermano_sin_correo_se_registra_con_su_nombre(): void
    {
        Notification::fake();
        $this->anioActualConImporte();
        $hermano = Hermano::factory()->create(['nombre' => 'José María', 'apellido1' => 'Pérez', 'apellido2' => 'Ruiz', 'fecha_nacimiento' => '1980-05-10', 'email' => null, 'dni' => null]);
        $conDni = Hermano::factory()->create(['nombre' => 'Ana', 'apellido1' => 'López', 'apellido2' => null, 'fecha_nacimiento' => '1990-01-02', 'email' => null, 'dni' => '12345678Z']);
        Hermano::factory()->create(['nombre' => 'Luis', 'apellido1' => 'Gil', 'fecha_nacimiento' => '1975-03-03', 'email' => 'luis@correo.es']);

        $this->get('/portal/registro')->assertOk();
        $base = ['email' => 'Jose@Correo.es'];

        $this->post('/portal/registro', $base + ['nombre' => 'Jose Maria', 'apellido1' => 'Perez', 'fecha_nacimiento' => '1980-05-11'])
            ->assertSessionHas('error', 'No encontramos ningún hermano con esos datos. Revisa que el nombre, los apellidos y la fecha de nacimiento sean los mismos que diste al inscribirte o ponte en contacto con secretaría.');
        $this->post('/portal/registro', $base + ['nombre' => 'Jose Maria', 'apellido1' => 'Perez', 'apellido2' => 'Gómez', 'fecha_nacimiento' => '1980-05-10'])->assertSessionHas('error');
        $this->post('/portal/registro', $base + ['nombre' => ' jose  maría ', 'apellido1' => 'PEREZ', 'fecha_nacimiento' => '1980-05-10'])->assertSessionHas('ok');
        $this->assertNull($hermano->fresh()?->email);

        $url = null;
        Notification::assertSentOnDemand(ConfirmarRegistroHermano::class, function (ConfirmarRegistroHermano $aviso, array $canales, AnonymousNotifiable $destino) use (&$url) {
            $url = $aviso->toMail($destino)->actionUrl;

            return ($destino->routes['mail'] ?? null) === 'jose@correo.es';
        });

        $this->get((string) $url.'x')->assertForbidden();
        $this->get((string) $url)->assertRedirect(route('portal.contrasena'));
        $this->assertSame('jose@correo.es', $hermano->fresh()?->email);
        $this->assertAuthenticated('portal');
        $this->assertSame('jose@correo.es', CuentaPortal::query()->sole()->email);

        $this->post('/portal/salir');
        $this->post('/portal/registro', ['email' => 'ana@correo.es', 'nombre' => 'Ana', 'apellido1' => 'López', 'fecha_nacimiento' => '1990-01-02'])->assertSessionHas('error', 'Para confirmar que eres tú, indica también tu DNI.');
        $this->post('/portal/registro', ['email' => 'ana@correo.es', 'nombre' => 'Ana', 'apellido1' => 'López', 'fecha_nacimiento' => '1990-01-02', 'dni' => '87654321X'])->assertSessionHas('error');
        $this->post('/portal/registro', ['email' => 'ana@correo.es', 'nombre' => 'Ana', 'apellido1' => 'López', 'fecha_nacimiento' => '1990-01-02', 'dni' => '12345678-z'])->assertSessionHas('ok');
        $this->assertNull($conDni->fresh()?->email);

        $this->post('/portal/registro', ['email' => 'otro@correo.es', 'nombre' => 'Luis', 'apellido1' => 'Gil', 'fecha_nacimiento' => '1975-03-03'])
            ->assertSessionHas('error', 'Tu ficha ya tiene otro correo registrado (l•••@correo.es). Entra con ese correo o pide a secretaría que lo cambie.');
    }
}
