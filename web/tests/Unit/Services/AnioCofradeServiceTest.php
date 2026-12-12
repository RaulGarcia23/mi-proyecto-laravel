<?php

namespace Tests\Unit\Services;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\Models\AnioCofrade;
use App\Services\AnioCofradeService;
use Illuminate\Support\Carbon;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnioCofradeServiceTest extends TestCase
{
    /** @return array<string, array{0: string, 1: int}> */
    public static function fechas(): array
    {
        return [
            'enero pertenece al año anterior' => ['2026-01-15', 2025],
            'agosto todavía es del año anterior' => ['2026-08-31', 2025],
            'septiembre inicia el año' => ['2026-09-01', 2026],
            'diciembre' => ['2026-12-11', 2026],
        ];
    }

    #[DataProvider('fechas')]
    public function test_calcula_el_anio_cofrade_de_una_fecha(string $fecha, int $esperado): void
    {
        $servicio = new AnioCofradeService(Mockery::mock(AnioCofradeDaoInterface::class));

        $this->assertSame($esperado, $servicio->anioInicioParaFecha(Carbon::parse($fecha)));
    }

    public function test_el_mes_de_inicio_es_configurable(): void
    {
        config(['resucitado.mes_inicio_anio_cofrade' => 6]);
        $servicio = new AnioCofradeService(Mockery::mock(AnioCofradeDaoInterface::class));

        $this->assertSame(2018, $servicio->anioInicioParaFecha(Carbon::parse('2018-06-08')));
    }

    public function test_actual_crea_el_anio_si_no_hay_ninguno(): void
    {
        Carbon::setTestNow('2026-12-11');
        $dao = Mockery::mock(AnioCofradeDaoInterface::class);
        $dao->shouldReceive('actual')->andReturnNull();
        $dao->shouldReceive('obtenerOCrearPorAnioInicio')->with(2026)->once()->andReturn(new AnioCofrade(['anio_inicio' => 2026]));

        $this->assertSame('2026/27', (new AnioCofradeService($dao))->actual()->nombre);
        Carbon::setTestNow();
    }
}
