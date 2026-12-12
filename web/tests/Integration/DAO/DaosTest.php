<?php

namespace Tests\Integration\DAO;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\CargoDaoInterface;
use App\DAO\Contracts\EntidadPagoDaoInterface;
use App\DAO\Contracts\ImporteCuotaDaoInterface;
use App\DAO\Contracts\MiembroJuntaDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\DAO\Contracts\TronoDaoInterface;
use App\Models\AnioCofrade;
use App\Models\Cargo;
use App\Models\EntidadPago;
use App\Models\Hermano;
use App\Models\MiembroJunta;
use App\Models\Reunion;
use App\Models\Trono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DaosTest extends TestCase
{
    use RefreshDatabase;

    public function test_anio_actual_y_marcar_como_actual_es_exclusivo(): void
    {
        $dao = app(AnioCofradeDaoInterface::class);
        $a = AnioCofrade::factory()->create(['anio_inicio' => 2024]);
        $b = AnioCofrade::factory()->create(['anio_inicio' => 2025]);

        $this->assertSame($b->id, $dao->actual()?->id);

        $dao->marcarComoActual($a);
        $this->assertSame($a->id, $dao->actual()?->id);

        $dao->marcarComoActual($b);
        $this->assertFalse($a->fresh()->actual);
        $this->assertSame(1, AnioCofrade::query()->where('actual', true)->count());
    }

    public function test_anio_por_nombre_y_obtener_o_crear(): void
    {
        $dao = app(AnioCofradeDaoInterface::class);
        $anio = AnioCofrade::factory()->create(['anio_inicio' => 2025]);

        $this->assertSame($anio->id, $dao->buscarPorNombre('2025/26')?->id);
        $this->assertNull($dao->buscarPorNombre('sin año'));
        $this->assertSame($anio->id, $dao->obtenerOCrearPorAnioInicio(2025)->id);
        $this->assertSame(2030, $dao->obtenerOCrearPorAnioInicio(2030)->anio_inicio);
        $this->assertSame([2030, 2025], $dao->todos()->pluck('anio_inicio')->all());
    }

    public function test_importe_vigente_usa_el_ultimo_anterior_o_igual(): void
    {
        $dao = app(ImporteCuotaDaoInterface::class);
        $a2023 = AnioCofrade::factory()->create(['anio_inicio' => 2023]);
        $a2024 = AnioCofrade::factory()->create(['anio_inicio' => 2024]);
        $a2025 = AnioCofrade::factory()->create(['anio_inicio' => 2025]);
        $a2022 = AnioCofrade::factory()->create(['anio_inicio' => 2022]);

        $dao->guardarPara($a2023, ['importe_mayor' => 10, 'importe_menor' => 5, 'edad_mayoria' => 18]);
        $dao->guardarPara($a2025, ['importe_mayor' => 15, 'importe_menor' => 7, 'edad_mayoria' => 18]);

        $this->assertSame('10.00', $dao->vigentePara($a2024)?->importe_mayor);
        $this->assertSame('15.00', $dao->vigentePara($a2025)?->importe_mayor);
        $this->assertNull($dao->vigentePara($a2022));

        $dao->guardarPara($a2025, ['importe_mayor' => 20, 'importe_menor' => 7, 'edad_mayoria' => 18]);
        $this->assertSame('20.00', $dao->vigentePara($a2025)?->importe_mayor);
    }

    public function test_catalogo_detecta_uso_y_busca_por_nombre(): void
    {
        $dao = app(TronoDaoInterface::class);
        $palio = Trono::query()->create(['nombre' => 'Palio']);
        $misterio = Trono::query()->create(['nombre' => 'Misterio']);
        Hermano::factory()->create(['costalero' => true, 'trono_id' => $palio->id]);

        $this->assertTrue($dao->estaEnUso($palio));
        $this->assertFalse($dao->estaEnUso($misterio));
        $this->assertSame($palio->id, $dao->buscarPorNombre(' Palio ')?->id);
        $this->assertSame(['Misterio', 'Palio'], $dao->todos()->pluck('nombre')->all());
    }

    public function test_entidad_pago_coincidente(): void
    {
        $dao = app(EntidadPagoDaoInterface::class);
        $general = EntidadPago::query()->create(['nombre' => 'Unicaja']);
        $sucursal = EntidadPago::query()->create(['nombre' => 'Unicaja', 'entidad' => '2103', 'sucursal' => '0001']);

        $this->assertSame($sucursal->id, $dao->buscarCoincidente('Unicaja', '2103', '0001')?->id);
        $this->assertSame($general->id, $dao->buscarCoincidente('Unicaja', '2103', '9999')?->id);
        $this->assertNull($dao->buscarCoincidente('BBVA', null, null));
    }

    public function test_cargos_ordenados_por_orden(): void
    {
        Cargo::query()->create(['nombre' => 'Secretaría', 'orden' => 3]);
        Cargo::query()->create(['nombre' => 'Presidente/a', 'orden' => 1]);
        Cargo::query()->create(['nombre' => 'Vicepresidente/a', 'orden' => 1.1]);

        $this->assertSame(['Presidente/a', 'Vicepresidente/a', 'Secretaría'], app(CargoDaoInterface::class)->todos()->pluck('nombre')->all());
    }

    public function test_junta_de_un_anio_ordenada_por_cargo(): void
    {
        $anio = AnioCofrade::factory()->create();
        $otro = AnioCofrade::factory()->create();
        $secretaria = Cargo::query()->create(['nombre' => 'Secretaría', 'orden' => 3]);
        $presidencia = Cargo::query()->create(['nombre' => 'Presidente/a', 'orden' => 1]);
        MiembroJunta::query()->create(['anio_cofrade_id' => $anio->id, 'cargo_id' => $secretaria->id, 'nombre' => 'B']);
        MiembroJunta::query()->create(['anio_cofrade_id' => $anio->id, 'cargo_id' => $presidencia->id, 'nombre' => 'A']);
        MiembroJunta::query()->create(['anio_cofrade_id' => $otro->id, 'cargo_id' => $presidencia->id, 'nombre' => 'C']);

        $this->assertSame(['A', 'B'], app(MiembroJuntaDaoInterface::class)->deAnio($anio)->pluck('nombre')->all());
    }

    public function test_asistentes_de_reunion(): void
    {
        $dao = app(ReunionDaoInterface::class);
        $reunion = Reunion::query()->create(['anio_cofrade_id' => AnioCofrade::factory()->create()->id, 'fecha' => '2026-03-01', 'titulo' => 'Cabildo']);
        $zeta = Hermano::factory()->create(['numero' => 1, 'apellido1' => 'Zeta']);
        $alfa = Hermano::factory()->create(['numero' => 2, 'apellido1' => 'Alfa']);

        $dao->registrarAsistente($reunion, $zeta, 40);
        $dao->registrarAsistente($reunion, $alfa, 20, true);
        $dao->registrarAsistente($reunion, $alfa, 21, true);

        $this->assertSame([2, 1], $dao->asistentes($reunion)->pluck('numero')->all());
        $this->assertSame([1, 2], $dao->asistentes($reunion, 'numerico')->pluck('numero')->all());
        $this->assertSame(21, (int) $dao->asistentes($reunion)->first()->pivot->edad);

        $dao->marcarSorteo($reunion, $zeta, true);
        $this->assertTrue((bool) $dao->asistentes($reunion, 'numerico')->first()->pivot->sorteo);

        $dao->quitarAsistente($reunion, $zeta);
        $this->assertSame([2], $dao->asistentes($reunion)->pluck('numero')->all());
        $this->assertSame(1, $dao->paginar(null, 10)->first()->asistentes_count);
    }
}
