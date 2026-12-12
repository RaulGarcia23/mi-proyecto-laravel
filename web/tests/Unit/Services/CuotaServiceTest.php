<?php

namespace Tests\Unit\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\ImporteCuotaDaoInterface;
use App\DTO\FiltroHermanos;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\EntidadPago;
use App\Models\Hermano;
use App\Models\ImporteCuota;
use App\Services\CuotaService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class CuotaServiceTest extends TestCase
{
    private HermanoDaoInterface&MockInterface $hermanos;

    private ImporteCuotaDaoInterface&MockInterface $importes;

    private CuotaService $servicio;

    private AnioCofrade $anio;

    private ImporteCuota $importe;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-11');
        $this->hermanos = Mockery::mock(HermanoDaoInterface::class);
        $this->importes = Mockery::mock(ImporteCuotaDaoInterface::class);
        $this->servicio = new CuotaService($this->hermanos, $this->importes);
        $this->anio = new AnioCofrade(['anio_inicio' => 2026]);
        $this->importe = new ImporteCuota(['importe_mayor' => 12, 'importe_menor' => 6, 'edad_mayoria' => 18]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function hermano(string $nacimiento, array $extra = []): Hermano
    {
        return new Hermano($extra + ['fecha_nacimiento' => $nacimiento, 'numero' => 1, 'nombre' => 'A', 'apellido1' => 'B']);
    }

    public function test_cumple_la_mayoria_de_edad_el_mismo_dia(): void
    {
        $recibo = $this->servicio->reciboPara($this->hermano('2008-12-11'), $this->anio, $this->importe);

        $this->assertTrue($recibo->mayorDeEdad);
        $this->assertSame(12.0, $recibo->importe);
    }

    public function test_un_dia_antes_es_menor(): void
    {
        $recibo = $this->servicio->reciboPara($this->hermano('2008-12-12'), $this->anio, $this->importe);

        $this->assertFalse($recibo->mayorDeEdad);
        $this->assertSame(6.0, $recibo->importe);
    }

    public function test_numero_de_recibo(): void
    {
        $recibo = $this->servicio->reciboPara($this->hermano('1980-01-01', ['numero' => 42]), $this->anio, $this->importe);

        $this->assertSame('2026-00042', $recibo->numero());
    }

    public function test_sin_importe_lanza_excepcion(): void
    {
        $this->importes->shouldReceive('vigentePara')->andReturnNull();

        $this->expectException(ReglaNegocioException::class);
        $this->servicio->recibos(new FiltroHermanos, $this->anio);
    }

    public function test_recibos_fuerza_solo_hermanos_activos(): void
    {
        $this->importes->shouldReceive('vigentePara')->andReturn($this->importe);
        $this->hermanos->shouldReceive('listar')
            ->once()
            ->withArgs(fn (FiltroHermanos $f) => $f->estado === 'activos')
            ->andReturn(new Collection([$this->hermano('1980-01-01')]));

        $recibos = $this->servicio->recibos(new FiltroHermanos(estado: 'todos'), $this->anio);

        $this->assertCount(1, $recibos);
    }

    public function test_resumen_por_entidad_suma_importes(): void
    {
        $banco = new EntidadPago(['nombre' => 'Banco', 'localidad' => 'Alcalá']);
        $mayor = $this->hermano('1980-01-01');
        $menor = $this->hermano('2015-01-01');
        $mayor->setRelation('entidadPago', $banco);
        $menor->setRelation('entidadPago', $banco);
        $sinEntidad = $this->hermano('1990-01-01');
        $sinEntidad->setRelation('entidadPago', null);

        $this->importes->shouldReceive('vigentePara')->andReturn($this->importe);
        $this->hermanos->shouldReceive('listar')->andReturn(new Collection([$mayor, $menor, $sinEntidad]));

        $resumen = $this->servicio->resumenPorEntidad($this->anio)->keyBy('entidad');

        $this->assertSame(2, $resumen['Banco (Alcalá)']['hermanos']);
        $this->assertSame(1, $resumen['Banco (Alcalá)']['menores']);
        $this->assertSame(18.0, $resumen['Banco (Alcalá)']['total']);
        $this->assertSame(12.0, $resumen['Sin domicilio de pago']['total']);
    }

    public function test_resumen_por_familia_agrupa_por_cabeza_de_familia(): void
    {
        $padre = $this->hermano('1970-01-01', ['cabeza_familia' => 'PEPE PÉREZ', 'domicilio' => 'C/ Real 1']);
        $hija = $this->hermano('2012-01-01', ['cabeza_familia' => 'PEPE PÉREZ', 'domicilio' => 'C/ Real 1']);
        $solo = $this->hermano('1985-01-01', ['nombre' => 'LUIS', 'apellido1' => 'GIL']);

        $this->importes->shouldReceive('vigentePara')->andReturn($this->importe);
        $this->hermanos->shouldReceive('listar')->andReturn(new Collection([$padre, $hija, $solo]));

        $familias = $this->servicio->resumenPorFamilia($this->anio)->keyBy('familia');

        $this->assertCount(2, $familias);
        $this->assertSame(18.0, $familias['PEPE PÉREZ']['total']);
        $this->assertSame('C/ Real 1', $familias['PEPE PÉREZ']['domicilio']);
        $this->assertCount(2, $familias['PEPE PÉREZ']['miembros']);
        $this->assertArrayHasKey('LUIS GIL', $familias->all());
    }
}
