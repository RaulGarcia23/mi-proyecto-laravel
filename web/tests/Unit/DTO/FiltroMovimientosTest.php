<?php

namespace Tests\Unit\DTO;

use App\DTO\FiltroMovimientos;
use PHPUnit\Framework\TestCase;

class FiltroMovimientosTest extends TestCase
{
    public function test_descarta_valores_no_validos(): void
    {
        $filtro = FiltroMovimientos::desdeArray([
            'tipo' => 'robo',
            'estado' => 'x',
            'desde' => '31/12/2026',
            'hasta' => '2026-02-30',
            'categoria_id' => 'abc',
            'q' => ['x'],
        ]);

        $this->assertNull($filtro->tipo);
        $this->assertNull($filtro->estado);
        $this->assertNull($filtro->desde);
        $this->assertNull($filtro->categoriaId);
        $this->assertNull($filtro->texto);
    }

    public function test_convierte_y_es_reversible(): void
    {
        $filtro = FiltroMovimientos::desdeArray([
            'anio_cofrade_id' => '3', 'tipo' => 'gasto', 'categoria_id' => '4', 'cuenta_id' => '1',
            'proveedor_id' => '2', 'estado' => 'pendiente', 'desde' => '2026-01-01', 'hasta' => '2026-06-30',
            'q' => ' flores ', 'con_factura' => '0',
        ]);

        $this->assertSame(3, $filtro->anioCofradeId);
        $this->assertSame('gasto', $filtro->tipo);
        $this->assertSame('2026-01-01', $filtro->desde?->toDateString());
        $this->assertSame('flores', $filtro->texto);
        $this->assertFalse($filtro->conFactura);
        $this->assertEquals($filtro, FiltroMovimientos::desdeArray($filtro->aQuery()));
    }
}
