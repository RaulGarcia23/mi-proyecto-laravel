<?php

namespace Tests\Unit\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DTO\Etiqueta;
use App\DTO\FiltroHermanos;
use App\Models\Hermano;
use App\Services\EtiquetaService;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

class EtiquetaServiceTest extends TestCase
{
    private function hermano(array $datos): Hermano
    {
        return new Hermano($datos + [
            'numero' => 1, 'nombre' => 'ANA', 'apellido1' => 'RUIZ', 'apellido2' => 'SOL',
            'domicilio' => 'C/ Real 1', 'codigo_postal' => '23680', 'localidad' => 'Alcalá la Real', 'provincia' => 'Jaén',
        ]);
    }

    private function servicio(array $hermanos): EtiquetaService
    {
        $dao = Mockery::mock(HermanoDaoInterface::class);
        $dao->shouldReceive('listar')->andReturn(new Collection($hermanos));

        return new EtiquetaService($dao);
    }

    public function test_una_etiqueta_por_hermano_con_numero(): void
    {
        $etiquetas = $this->servicio([$this->hermano(['numero' => 7])])->generar(new FiltroHermanos, 'hermano', true);

        $this->assertCount(1, $etiquetas);
        $this->assertSame(['7 · ANA RUIZ SOL', 'C/ Real 1', '23680 Alcalá la Real', 'Jaén'], $etiquetas[0]->lineas);
    }

    public function test_omite_la_provincia_si_coincide_con_la_localidad(): void
    {
        $etiquetas = $this->servicio([$this->hermano(['localidad' => 'Jaén'])])->generar(new FiltroHermanos);

        $this->assertNotContains('Jaén', array_slice($etiquetas[0]->lineas, 3));
        $this->assertCount(3, $etiquetas[0]->lineas);
    }

    public function test_modo_familia_agrupa_por_domicilio_ignorando_mayusculas_y_espacios(): void
    {
        $etiquetas = $this->servicio([
            $this->hermano(['nombre' => 'PEPE', 'cabeza_familia' => 'PEPE RUIZ']),
            $this->hermano(['nombre' => 'ANA', 'domicilio' => 'c/  real 1', 'cabeza_familia' => 'PEPE RUIZ']),
            $this->hermano(['nombre' => 'LUIS', 'domicilio' => 'C/ Otra 2']),
        ])->generar(new FiltroHermanos, 'familia');

        $this->assertCount(2, $etiquetas);
        $this->assertSame('LUIS RUIZ SOL', $etiquetas[0]->lineas[0]);
        $this->assertSame('PEPE RUIZ', $etiquetas[1]->lineas[0]);
    }

    public function test_modo_familia_con_todos_los_nombres(): void
    {
        $etiquetas = $this->servicio([
            $this->hermano(['numero' => 3, 'nombre' => 'PEPE']),
            $this->hermano(['numero' => 4, 'nombre' => 'ANA', 'domicilio' => 'c/ real 1']),
            $this->hermano(['numero' => 5, 'nombre' => 'LUIS', 'domicilio' => 'C/ Otra 2']),
        ])->generar(new FiltroHermanos, 'familia_nombres', true);

        $this->assertCount(2, $etiquetas);
        $this->assertSame(['3 · PEPE RUIZ SOL', '4 · ANA RUIZ SOL', 'C/ Real 1', '23680 Alcalá la Real', 'Jaén'], $etiquetas[0]->lineas);
        $this->assertSame(['5 · LUIS RUIZ SOL', 'C/ Otra 2', '23680 Alcalá la Real', 'Jaén'], $etiquetas[1]->lineas);
        $this->assertSame([2, 1], [$etiquetas[0]->nombres, $etiquetas[1]->nombres]);
    }

    public function test_modo_familia_solo_con_la_direccion(): void
    {
        $etiquetas = $this->servicio([
            $this->hermano(['nombre' => 'PEPE', 'cabeza_familia' => 'PEPE RUIZ']),
            $this->hermano(['nombre' => 'ANA', 'domicilio' => 'c/ real 1']),
            $this->hermano(['nombre' => 'LUIS', 'domicilio' => 'Av. Andalucía 2']),
        ])->generar(new FiltroHermanos, 'familia_sin_nombre');

        $this->assertSame([
            ['Av. Andalucía 2', '23680 Alcalá la Real', 'Jaén'],
            ['C/ Real 1', '23680 Alcalá la Real', 'Jaén'],
        ], $etiquetas->map(fn (Etiqueta $e) => $e->lineas)->all());
        $this->assertSame(0, $etiquetas[0]->nombres);
    }

    public function test_paginar_rellena_huecos_y_respeta_las_etiquetas_saltadas(): void
    {
        $lista = collect(array_map(fn ($i) => new Etiqueta(["E{$i}"]), range(1, 4)));

        $paginas = $this->servicio([])->paginar($lista, 2, 2, 1);

        $this->assertCount(2, $paginas);
        $this->assertNull($paginas[0][0][0]);
        $this->assertSame('E1', $paginas[0][0][1]->lineas[0]);
        $this->assertSame('E3', $paginas[0][1][1]->lineas[0]);
        $this->assertCount(1, $paginas[1]);
        $this->assertSame('E4', $paginas[1][0][0]->lineas[0]);
        $this->assertNull($paginas[1][0][1]);
    }

    public function test_paginar_sin_etiquetas_devuelve_vacio(): void
    {
        $this->assertSame([], $this->servicio([])->paginar(collect(), 3, 8));
    }
}
