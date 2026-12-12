<?php

namespace Tests\Unit\Services;

use App\DAO\Contracts\ActividadDaoInterface;
use App\DAO\Contracts\CausaBajaDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\CausaBaja;
use App\Models\Hermano;
use App\Services\HermanoService;
use Illuminate\Support\Carbon;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class HermanoServiceTest extends TestCase
{
    private HermanoDaoInterface&MockInterface $dao;

    private CausaBajaDaoInterface&MockInterface $causas;

    private HermanoService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dao = Mockery::mock(HermanoDaoInterface::class);
        $this->causas = Mockery::mock(CausaBajaDaoInterface::class);
        $this->servicio = new HermanoService($this->dao, $this->causas, Mockery::mock(ActividadDaoInterface::class));
    }

    public function test_crear_asigna_el_siguiente_numero_si_no_se_indica(): void
    {
        $this->dao->shouldReceive('siguienteNumero')->once()->andReturn(259);
        $this->dao->shouldReceive('existeNumero')->with(259)->andReturnFalse();
        $this->dao->shouldReceive('crear')->once()->withArgs(fn (array $d) => $d['numero'] === 259)->andReturn(new Hermano(['numero' => 259]));

        $hermano = $this->servicio->crear(['numero' => null, 'nombre' => 'Ana']);

        $this->assertSame(259, $hermano->numero);
    }

    public function test_crear_rechaza_un_numero_repetido(): void
    {
        $this->dao->shouldReceive('existeNumero')->with(10)->andReturnTrue();
        $this->dao->shouldNotReceive('crear');

        $this->expectException(ReglaNegocioException::class);
        $this->servicio->crear(['numero' => 10]);
    }

    public function test_normaliza_dni_iban_y_borra_trono_si_no_es_costalero(): void
    {
        $this->dao->shouldReceive('existeNumero')->andReturnFalse();
        $this->dao->shouldReceive('crear')->once()->withArgs(function (array $d) {
            return $d['dni'] === '12345678Z'
                && $d['iban'] === 'ES9121000418450200051332'
                && $d['bic'] === 'CAIXESBBXXX'
                && $d['costalero'] === false
                && $d['trono_id'] === null;
        })->andReturn(new Hermano);

        $this->servicio->crear([
            'numero' => 5,
            'dni' => '12345678-z',
            'iban' => 'es91 2100 0418 4502 0005 1332',
            'bic' => ' caixesbbxxx ',
            'costalero' => '0',
            'trono_id' => 3,
        ]);
    }

    public function test_actualizar_rechaza_numero_de_otro_hermano(): void
    {
        $hermano = new Hermano;
        $hermano->id = 1;
        $this->dao->shouldReceive('existeNumero')->with(7, 1)->andReturnTrue();

        $this->expectException(ReglaNegocioException::class);
        $this->servicio->actualizar($hermano, ['numero' => 7]);
    }

    public function test_dar_de_baja(): void
    {
        $hermano = new Hermano;
        $hermano->baja = false;
        $causa = new CausaBaja;
        $causa->id = 3;
        $fecha = Carbon::parse('2026-01-15');

        $this->causas->shouldReceive('obtenerPorId')->with(3)->andReturn($causa);
        $this->dao->shouldReceive('cambiarEstadoBaja')->once()->with($hermano, true, $fecha, 3)->andReturn($hermano);

        $this->servicio->darDeBaja($hermano, $fecha, 3);
    }

    public function test_no_se_puede_dar_de_baja_dos_veces(): void
    {
        $hermano = new Hermano;
        $hermano->baja = true;

        $this->expectException(ReglaNegocioException::class);
        $this->servicio->darDeBaja($hermano, Carbon::today(), 1);
    }

    public function test_reactivar_solo_si_esta_de_baja(): void
    {
        $hermano = new Hermano;
        $hermano->baja = false;

        $this->expectException(ReglaNegocioException::class);
        $this->servicio->reactivar($hermano);
    }

    public function test_reactivar_limpia_los_datos_de_baja(): void
    {
        $hermano = new Hermano;
        $hermano->baja = true;
        $this->dao->shouldReceive('cambiarEstadoBaja')->once()->with($hermano, false, null, null)->andReturn($hermano);

        $this->servicio->reactivar($hermano);
    }
}
