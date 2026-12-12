<?php

namespace Tests\Integration\DAO;

use App\DAO\Contracts\MovimientoDaoInterface;
use App\DTO\FiltroMovimientos;
use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\Proveedor;
use App\Services\EstadisticasTesoreriaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovimientoDaoTest extends TestCase
{
    use RefreshDatabase;

    private MovimientoDaoInterface $dao;

    private AnioCofrade $anio;

    private Cuenta $banco;

    private Cuenta $caja;

    private CategoriaMovimiento $flores;

    private CategoriaMovimiento $cera;

    private CategoriaMovimiento $cuotas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dao = app(MovimientoDaoInterface::class);
        $this->anio = AnioCofrade::factory()->create(['anio_inicio' => 2025]);
        $this->banco = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 1000]);
        $this->caja = Cuenta::query()->create(['nombre' => 'Caja', 'tipo' => 'caja', 'saldo_inicial' => 50]);
        $this->flores = CategoriaMovimiento::query()->create(['nombre' => 'Flores', 'tipo' => 'gasto']);
        $this->cera = CategoriaMovimiento::query()->create(['nombre' => 'Cera', 'tipo' => 'gasto']);
        $this->cuotas = CategoriaMovimiento::query()->create(['nombre' => 'Cuotas', 'tipo' => 'ingreso']);
    }

    private function movimiento(array $datos): Movimiento
    {
        return Movimiento::factory()->create($datos + [
            'anio_cofrade_id' => $this->anio->id,
            'cuenta_id' => $this->banco->id,
            'fecha' => '2025-10-15',
        ]);
    }

    private function datosEjemplo(): void
    {
        $floristeria = Proveedor::query()->create(['nombre' => 'Floristería Rosa']);
        $this->movimiento(['tipo' => 'gasto', 'categoria_id' => $this->flores->id, 'importe' => 121, 'con_iva' => true, 'base_imponible' => 100, 'iva_porcentaje' => 21, 'iva_importe' => 21, 'proveedor_id' => $floristeria->id, 'factura_ruta' => 'facturas/x.pdf']);
        $this->movimiento(['tipo' => 'gasto', 'categoria_id' => $this->flores->id, 'importe' => 30, 'proveedor_id' => $floristeria->id, 'fecha' => '2026-01-10']);
        $this->movimiento(['tipo' => 'gasto', 'categoria_id' => $this->cera->id, 'importe' => 200, 'estado' => 'pendiente']);
        $this->movimiento(['tipo' => 'ingreso', 'categoria_id' => $this->cuotas->id, 'importe' => 500, 'cuenta_id' => $this->caja->id]);
        $this->movimiento(['tipo' => 'ingreso', 'categoria_id' => $this->cuotas->id, 'importe' => 80, 'estado' => 'pendiente']);
    }

    public function test_totales_separan_pagado_y_pendiente(): void
    {
        $this->datosEjemplo();

        $this->assertSame([
            'ingresos' => 500.0,
            'gastos' => 151.0,
            'pendiente_cobro' => 80.0,
            'pendiente_pago' => 200.0,
            'iva_soportado' => 21.0,
            'movimientos' => 5,
        ], $this->dao->totales(new FiltroMovimientos(anioCofradeId: $this->anio->id)));
    }

    public function test_filtros(): void
    {
        $this->datosEjemplo();

        $this->assertCount(3, $this->dao->listar(new FiltroMovimientos(tipo: 'gasto')));
        $this->assertCount(2, $this->dao->listar(new FiltroMovimientos(categoriaId: $this->flores->id)));
        $this->assertCount(1, $this->dao->listar(new FiltroMovimientos(cuentaId: $this->caja->id)));
        $this->assertCount(2, $this->dao->listar(new FiltroMovimientos(estado: 'pendiente')));
        $this->assertCount(1, $this->dao->listar(new FiltroMovimientos(conFactura: true)));
        $this->assertCount(1, $this->dao->listar(new FiltroMovimientos(desde: now()->setDate(2026, 1, 1))));
        $this->assertCount(0, $this->dao->listar(new FiltroMovimientos(anioCofradeId: $this->anio->id + 99)));
        $this->assertSame('2026-01-10', $this->dao->listar(new FiltroMovimientos)->first()?->fecha->toDateString());
    }

    public function test_totales_por_categoria_y_proveedor(): void
    {
        $this->datosEjemplo();
        $filtro = new FiltroMovimientos(anioCofradeId: $this->anio->id);

        $categorias = collect($this->dao->totalesPorCategoria($filtro))->keyBy('categoria');
        $this->assertSame(151.0, $categorias['Flores']['total']);
        $this->assertSame(2, $categorias['Flores']['movimientos']);
        $this->assertSame('ingreso', $categorias['Cuotas']['tipo']);
        $this->assertSame(500.0, $categorias['Cuotas']['total']);
        $this->assertArrayNotHasKey('Cera', $categorias->all());

        $this->assertSame([['proveedor' => 'Floristería Rosa', 'total' => 151.0, 'movimientos' => 2]], $this->dao->totalesPorProveedor($filtro, 5));
    }

    public function test_saldos_por_cuenta_solo_cuentan_lo_pagado(): void
    {
        $this->datosEjemplo();

        $saldos = collect($this->dao->saldosPorCuenta())->keyBy(fn ($f) => $f['cuenta']->nombre);

        $this->assertSame(849.0, $saldos['Banco']['saldo']);
        $this->assertSame(550.0, $saldos['Caja']['saldo']);
    }

    public function test_estadisticas_por_mes_cubren_el_anio_cofrade(): void
    {
        $this->datosEjemplo();

        $resumen = app(EstadisticasTesoreriaService::class)->resumen(new FiltroMovimientos(anioCofradeId: $this->anio->id), $this->anio);

        $this->assertCount(12, $resumen['porMes']['etiquetas']);
        $this->assertSame('Sep. 2025', $resumen['porMes']['etiquetas'][0]);
        $this->assertSame(500.0, $resumen['porMes']['ingresos'][1]);
        $this->assertSame(121.0, $resumen['porMes']['gastos'][1]);
        $this->assertSame(30.0, $resumen['porMes']['gastos'][4]);
        $this->assertSame(349.0, $resumen['balance']);
        $this->assertSame(['2025/26' => ['ingresos' => 500.0, 'gastos' => 151.0]], $resumen['evolucion']);
    }
}
