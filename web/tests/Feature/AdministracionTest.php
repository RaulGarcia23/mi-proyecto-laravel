<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Models\Trono;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministracionTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_de_un_catalogo(): void
    {
        $this->entrarComo('secretaria');

        $this->post('/catalogos/tronos', ['nombre' => 'Misterio'])->assertRedirect(route('catalogos.listar', 'tronos'));
        $trono = Trono::query()->sole();

        $this->get('/catalogos/tronos')->assertOk()->assertSee('Misterio');
        $this->post('/catalogos/tronos', ['nombre' => 'Misterio'])->assertSessionHasErrors('nombre');

        $this->put("/catalogos/tronos/{$trono->id}", ['nombre' => 'Cristo'])->assertSessionHas('ok');
        $this->assertSame('Cristo', $trono->fresh()->nombre);

        $this->delete("/catalogos/tronos/{$trono->id}")->assertSessionHas('ok');
        $this->assertSame(0, Trono::query()->count());
    }

    public function test_no_se_borra_un_registro_en_uso(): void
    {
        $this->entrarComo('secretaria');
        $trono = Trono::query()->create(['nombre' => 'Palio']);
        Hermano::factory()->create(['costalero' => true, 'trono_id' => $trono->id]);

        $this->delete("/catalogos/tronos/{$trono->id}")->assertSessionHas('error', 'No se puede eliminar: el trono está en uso.');
        $this->assertSame(1, Trono::query()->count());
    }

    public function test_catalogo_desconocido(): void
    {
        $this->entrarComo('admin');

        $this->get('/catalogos/no-existe')->assertNotFound();
    }

    public function test_anio_actual_es_unico(): void
    {
        $this->entrarComo('admin');
        $antiguo = AnioCofrade::factory()->actual()->create(['anio_inicio' => 2024]);

        $this->post('/catalogos/anios', ['anio_inicio' => 2025, 'actual' => '1'])->assertSessionHasNoErrors();

        $this->assertFalse($antiguo->fresh()->actual);
        $this->assertTrue(AnioCofrade::query()->where('anio_inicio', 2025)->sole()->actual);
        $this->post('/catalogos/anios', ['anio_inicio' => 2025])->assertSessionHasErrors('anio_inicio');
    }

    public function test_gestion_de_usuarios(): void
    {
        $admin = $this->entrarComo('admin');

        $this->post('/usuarios', [
            'name' => 'Tesorera',
            'email' => 'tesoreria@example.com',
            'password' => 'Segura12345',
            'password_confirmation' => 'Segura12345',
            'rol' => 'tesoreria',
        ])->assertRedirect(route('usuarios.index'));

        $usuario = User::query()->where('email', 'tesoreria@example.com')->sole();
        $this->assertTrue($usuario->hasRole('tesoreria'));

        $this->put("/usuarios/{$usuario->id}", ['name' => 'Tesorera 2', 'email' => 'tesoreria@example.com', 'rol' => 'consulta'])->assertSessionHas('ok');
        $this->assertTrue($usuario->fresh()->hasRole('consulta'));
        $this->assertFalse($usuario->fresh()->hasRole('tesoreria'));

        $this->delete("/usuarios/{$admin->id}")->assertSessionHas('error', 'No puedes eliminar tu propio usuario.');
        $this->delete("/usuarios/{$usuario->id}")->assertSessionHas('ok');
        $this->assertNull(User::query()->find($usuario->id));
    }

    public function test_validacion_de_usuarios(): void
    {
        $this->entrarComo('admin');

        $this->post('/usuarios', [
            'name' => '',
            'email' => 'no-email',
            'password' => 'corta',
            'password_confirmation' => 'otra',
            'rol' => 'superusuario',
        ])->assertSessionHasErrors(['name', 'email', 'password', 'rol']);
    }
}
