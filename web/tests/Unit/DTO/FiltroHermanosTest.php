<?php

namespace Tests\Unit\DTO;

use App\DTO\FiltroHermanos;
use PHPUnit\Framework\TestCase;

class FiltroHermanosTest extends TestCase
{
    public function test_valores_por_defecto(): void
    {
        $filtro = FiltroHermanos::desdeArray([]);

        $this->assertNull($filtro->texto);
        $this->assertSame('activos', $filtro->estado);
        $this->assertSame('alfabetico', $filtro->orden);
        $this->assertNull($filtro->costalero);
    }

    public function test_descarta_valores_no_permitidos(): void
    {
        $filtro = FiltroHermanos::desdeArray([
            'estado' => 'borrados',
            'orden' => 'DROP TABLE',
            'sexo' => 'X',
            'edad_min' => 'abc',
            'trono_id' => ['1'],
            'q' => ['array'],
        ]);

        $this->assertSame('activos', $filtro->estado);
        $this->assertSame('alfabetico', $filtro->orden);
        $this->assertNull($filtro->sexo);
        $this->assertNull($filtro->edadMinima);
        $this->assertNull($filtro->tronoId);
        $this->assertNull($filtro->texto);
    }

    public function test_convierte_tipos_desde_la_query(): void
    {
        $filtro = FiltroHermanos::desdeArray([
            'q' => '  García ',
            'estado' => 'todos',
            'sexo' => 'M',
            'edad_min' => '18',
            'edad_max' => '30',
            'costalero' => '0',
            'trono_id' => '2',
            'anio_alta_id' => '5',
            'entidad_pago_id' => '7',
            'orden' => 'numerico',
        ]);

        $this->assertSame('García', $filtro->texto);
        $this->assertSame('todos', $filtro->estado);
        $this->assertSame('M', $filtro->sexo);
        $this->assertSame(18, $filtro->edadMinima);
        $this->assertSame(30, $filtro->edadMaxima);
        $this->assertFalse($filtro->costalero);
        $this->assertSame(2, $filtro->tronoId);
        $this->assertSame(5, $filtro->anioAltaId);
        $this->assertSame(7, $filtro->entidadPagoId);
        $this->assertSame('numerico', $filtro->orden);
    }

    public function test_a_query_es_reversible(): void
    {
        $original = FiltroHermanos::desdeArray(['q' => 'ana', 'costalero' => '1', 'edad_min' => '10', 'orden' => 'edad']);

        $this->assertEquals($original, FiltroHermanos::desdeArray($original->aQuery()));
        $this->assertArrayNotHasKey('sexo', $original->aQuery());
    }

    public function test_con_devuelve_una_copia_modificada(): void
    {
        $original = new FiltroHermanos(texto: 'ana');
        $copia = $original->con(['estado' => 'bajas']);

        $this->assertSame('activos', $original->estado);
        $this->assertSame('bajas', $copia->estado);
        $this->assertSame('ana', $copia->texto);
    }
}
