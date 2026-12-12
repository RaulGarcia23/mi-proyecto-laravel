<?php

namespace Tests\Unit\Services;

use App\DAO\Contracts\UsuarioDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\User;
use App\Services\UsuarioService;
use Mockery;
use Tests\TestCase;

class UsuarioServiceTest extends TestCase
{
    private function usuario(int $id, bool $admin = false): User
    {
        $usuario = Mockery::mock(User::class)->makePartial();
        $usuario->id = $id;
        $usuario->shouldReceive('hasRole')->with('admin')->andReturn($admin);

        return $usuario;
    }

    public function test_no_puedes_eliminarte_a_ti_mismo(): void
    {
        $yo = $this->usuario(1, true);
        $dao = Mockery::mock(UsuarioDaoInterface::class);
        $dao->shouldNotReceive('eliminar');

        $this->expectException(ReglaNegocioException::class);
        (new UsuarioService($dao))->eliminar($yo, $yo);
    }

    public function test_no_se_puede_eliminar_el_ultimo_administrador(): void
    {
        $dao = Mockery::mock(UsuarioDaoInterface::class);
        $dao->shouldReceive('contarConRol')->with('admin')->andReturn(1);
        $dao->shouldNotReceive('eliminar');

        $this->expectException(ReglaNegocioException::class);
        (new UsuarioService($dao))->eliminar($this->usuario(2, true), $this->usuario(1, true));
    }

    public function test_elimina_un_usuario_normal(): void
    {
        $otro = $this->usuario(2);
        $dao = Mockery::mock(UsuarioDaoInterface::class);
        $dao->shouldReceive('eliminar')->once()->with($otro);

        (new UsuarioService($dao))->eliminar($otro, $this->usuario(1, true));
    }

    public function test_un_admin_no_puede_quitarse_su_propio_rol(): void
    {
        $yo = $this->usuario(1, true);

        $this->expectException(ReglaNegocioException::class);
        (new UsuarioService(Mockery::mock(UsuarioDaoInterface::class)))->actualizar($yo, ['name' => 'x', 'email' => 'x@x.es', 'rol' => 'consulta'], $yo);
    }
}
