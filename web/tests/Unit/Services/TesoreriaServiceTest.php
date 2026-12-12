<?php

namespace Tests\Unit\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\MovimientoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Movimiento;
use App\Services\AlmacenamientoService;
use App\Services\AnioCofradeService;
use App\Services\TesoreriaService;
use App\Support\Moneda;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TesoreriaServiceTest extends TestCase
{
    /** @return array<string, array{0: array<string, mixed>, 1: array<string, mixed>}> */
    public static function importes(): array
    {
        return [
            'sin IVA usa el importe' => [
                ['con_iva' => false, 'importe' => '45.5', 'base_imponible' => 100],
                ['con_iva' => false, 'base_imponible' => null, 'iva_porcentaje' => null, 'iva_importe' => null, 'importe' => 45.5],
            ],
            'IVA general' => [
                ['con_iva' => true, 'base_imponible' => '100', 'iva_porcentaje' => '21'],
                ['con_iva' => true, 'base_imponible' => 100.0, 'iva_porcentaje' => 21.0, 'iva_importe' => 21.0, 'importe' => 121.0],
            ],
            'IVA reducido con redondeo' => [
                ['con_iva' => true, 'base_imponible' => '33.33', 'iva_porcentaje' => '10'],
                ['con_iva' => true, 'base_imponible' => 33.33, 'iva_porcentaje' => 10.0, 'iva_importe' => 3.33, 'importe' => 36.66],
            ],
            'exento' => [
                ['con_iva' => true, 'base_imponible' => '50', 'iva_porcentaje' => '0'],
                ['con_iva' => true, 'base_imponible' => 50.0, 'iva_porcentaje' => 0.0, 'iva_importe' => 0.0, 'importe' => 50.0],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $entrada
     * @param  array<string, mixed>  $esperado
     */
    #[DataProvider('importes')]
    public function test_calcula_importes_con_y_sin_iva(array $entrada, array $esperado): void
    {
        $this->assertSame($esperado, TesoreriaService::calcularImportes($entrada));
    }

    public function test_rechaza_una_categoria_de_otro_tipo(): void
    {
        $categoria = new CategoriaMovimiento(['nombre' => 'Donativos', 'tipo' => 'ingreso']);
        $categorias = Mockery::mock(CategoriaMovimientoDaoInterface::class);
        $categorias->shouldReceive('obtenerPorId')->with(5)->andReturn($categoria);
        $movimientos = Mockery::mock(MovimientoDaoInterface::class);
        $movimientos->shouldNotReceive('crear');

        $servicio = new TesoreriaService($movimientos, $categorias, Mockery::mock(AnioCofradeService::class), Mockery::mock(AlmacenamientoService::class));

        $this->expectException(ReglaNegocioException::class);
        $this->expectExceptionMessage('La categoría «Donativos» no es de tipo gasto.');
        $servicio->crear(['tipo' => 'gasto', 'categoria_id' => 5, 'fecha' => '2026-01-01', 'importe' => 10], null, null);
    }

    public function test_asigna_el_anio_cofrade_segun_la_fecha_y_calcula_el_total(): void
    {
        $categoria = new CategoriaMovimiento(['nombre' => 'Flores', 'tipo' => 'gasto']);
        $categorias = Mockery::mock(CategoriaMovimientoDaoInterface::class);
        $categorias->shouldReceive('obtenerPorId')->andReturn($categoria);

        $anio = new AnioCofrade(['anio_inicio' => 2025]);
        $anio->id = 9;
        $anios = Mockery::mock(AnioCofradeService::class);
        $anios->shouldReceive('paraFecha')->once()->andReturn($anio);

        $movimientos = Mockery::mock(MovimientoDaoInterface::class);
        $movimientos->shouldReceive('crear')->once()->withArgs(function (array $d) {
            return $d['anio_cofrade_id'] === 9
                && $d['importe'] === 121.0
                && $d['iva_importe'] === 21.0
                && $d['proveedor_id'] === null
                && $d['creado_por'] === null;
        })->andReturn(new Movimiento);

        (new TesoreriaService($movimientos, $categorias, $anios, Mockery::mock(AlmacenamientoService::class)))->crear([
            'tipo' => 'gasto', 'categoria_id' => 1, 'fecha' => '2026-03-10', 'con_iva' => true,
            'base_imponible' => 100, 'iva_porcentaje' => 21, 'proveedor_id' => '',
        ], null, null);
    }

    public function test_formato_de_moneda(): void
    {
        $this->assertSame('1.234,50 €', Moneda::formatear(1234.5));
        $this->assertSame('−12,00 €', Moneda::formatear(-12));
        $this->assertSame('+3,00 €', Moneda::formatear('3', true));
        $this->assertSame('0,00 €', Moneda::formatear(null));
    }
}
