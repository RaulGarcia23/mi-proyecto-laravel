<?php

namespace Tests\Integration\DAO;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DTO\FiltroHermanos;
use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Models\Trono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HermanoDaoTest extends TestCase
{
    use RefreshDatabase;

    private HermanoDaoInterface $dao;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-11');
        $this->dao = app(HermanoDaoInterface::class);
        $this->anio = AnioCofrade::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function hermano(array $datos = []): Hermano
    {
        return Hermano::factory()->create($datos + ['anio_alta_id' => $this->anio->id]);
    }

    /** @return list<int> */
    private function numeros(FiltroHermanos $filtro): array
    {
        return $this->dao->listar($filtro)->pluck('numero')->all();
    }

    public function test_por_defecto_lista_solo_activos_en_orden_alfabetico(): void
    {
        $this->hermano(['numero' => 1, 'apellido1' => 'Zamora']);
        $this->hermano(['numero' => 2, 'apellido1' => 'Alvarez']);
        $this->hermano(['numero' => 3, 'apellido1' => 'Bueno'])->forceFill(['baja' => true])->save();

        $this->assertSame([2, 1], $this->numeros(new FiltroHermanos));
        $this->assertSame([3], $this->numeros(new FiltroHermanos(estado: 'bajas')));
        $this->assertCount(3, $this->numeros(new FiltroHermanos(estado: 'todos')));
    }

    public function test_busca_por_numero_exacto_o_por_palabras(): void
    {
        $this->hermano(['numero' => 12, 'nombre' => 'María', 'apellido1' => 'López', 'apellido2' => 'Ruiz']);
        $this->hermano(['numero' => 120, 'nombre' => 'Mario', 'apellido1' => 'Ruiz', 'apellido2' => 'Gil']);

        $this->assertSame([12], $this->numeros(new FiltroHermanos(texto: '12')));
        $this->assertSame([12], $this->numeros(new FiltroHermanos(texto: 'maría ruiz')));
        $this->assertCount(2, $this->numeros(new FiltroHermanos(texto: 'ruiz')));
    }

    public function test_los_comodines_like_se_escapan(): void
    {
        $this->hermano(['numero' => 1, 'nombre' => 'Ana']);

        $this->assertSame([], $this->numeros(new FiltroHermanos(texto: '%')));
        $this->assertSame([], $this->numeros(new FiltroHermanos(texto: '_na')));
    }

    public function test_filtra_por_rango_de_edad_incluyendo_los_extremos(): void
    {
        $this->hermano(['numero' => 17, 'fecha_nacimiento' => '2009-12-12']);
        $this->hermano(['numero' => 18, 'fecha_nacimiento' => '2008-12-11']);
        $this->hermano(['numero' => 30, 'fecha_nacimiento' => '1995-12-12']);
        $this->hermano(['numero' => 31, 'fecha_nacimiento' => '1995-12-11']);

        $this->assertSame([18, 30], $this->numeros(new FiltroHermanos(edadMinima: 18, edadMaxima: 30, orden: 'numerico')));
    }

    public function test_filtra_costaleros_por_trono_y_sexo(): void
    {
        $palio = Trono::query()->create(['nombre' => 'Palio']);
        $this->hermano(['numero' => 1, 'costalero' => true, 'trono_id' => $palio->id, 'sexo' => 'M']);
        $this->hermano(['numero' => 2, 'costalero' => true, 'sexo' => 'H']);
        $this->hermano(['numero' => 3, 'costalero' => false, 'sexo' => 'M']);

        $this->assertSame([1, 2], $this->numeros(new FiltroHermanos(costalero: true, orden: 'numerico')));
        $this->assertSame([1], $this->numeros(new FiltroHermanos(tronoId: $palio->id)));
        $this->assertSame([1, 3], $this->numeros(new FiltroHermanos(sexo: 'M', orden: 'numerico')));
    }

    public function test_orden_por_edad_familia_y_domicilio(): void
    {
        $this->hermano(['numero' => 1, 'fecha_nacimiento' => '1950-01-01', 'cabeza_familia' => 'B', 'domicilio' => 'C/ Z']);
        $this->hermano(['numero' => 2, 'fecha_nacimiento' => '2000-01-01', 'cabeza_familia' => 'A', 'domicilio' => 'C/ A']);

        $this->assertSame([2, 1], $this->numeros(new FiltroHermanos(orden: 'edad')));
        $this->assertSame([2, 1], $this->numeros(new FiltroHermanos(orden: 'familia')));
        $this->assertSame([2, 1], $this->numeros(new FiltroHermanos(orden: 'domicilio')));
    }

    public function test_paginar(): void
    {
        Hermano::factory()->count(5)->create(['anio_alta_id' => $this->anio->id]);

        $pagina = $this->dao->paginar(new FiltroHermanos, 2);

        $this->assertSame(5, $pagina->total());
        $this->assertCount(2, $pagina->items());
    }

    public function test_numeracion(): void
    {
        $this->assertSame(1, $this->dao->siguienteNumero());
        $hermano = $this->hermano(['numero' => 41]);

        $this->assertSame(42, $this->dao->siguienteNumero());
        $this->assertTrue($this->dao->existeNumero(41));
        $this->assertFalse($this->dao->existeNumero(41, $hermano->id));
        $this->assertSame($hermano->id, $this->dao->buscarPorNumero(41)?->id);
    }

    public function test_cambiar_estado_de_baja(): void
    {
        $hermano = $this->hermano();

        $this->dao->cambiarEstadoBaja($hermano, true, Carbon::parse('2026-05-01'), null);
        $this->assertTrue($hermano->fresh()->baja);
        $this->assertSame('2026-05-01', $hermano->fresh()->fecha_baja->toDateString());

        $this->dao->cambiarEstadoBaja($hermano, false, Carbon::parse('2026-05-01'), null);
        $this->assertFalse($hermano->fresh()->baja);
        $this->assertNull($hermano->fresh()->fecha_baja);
    }

    public function test_contadores_y_estadisticas(): void
    {
        $this->hermano(['sexo' => 'H', 'costalero' => true]);
        $this->hermano(['sexo' => 'M', 'cabeza_familia' => 'PEPE']);
        $this->hermano(['sexo' => 'M', 'cabeza_familia' => 'PEPE'])->forceFill(['baja' => true])->save();

        $this->assertSame(['activos' => 2, 'bajas' => 1, 'costaleros' => 1, 'hombres' => 1, 'mujeres' => 1], $this->dao->contadores());
        $this->assertSame([$this->anio->id => 3], $this->dao->altasPorAnio());
        $this->assertCount(2, $this->dao->fechasNacimientoActivos());
        $this->assertSame(['PEPE'], $this->dao->cabezasDeFamilia());
    }
}
