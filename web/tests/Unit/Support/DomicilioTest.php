<?php

namespace Tests\Unit\Support;

use App\DTO\OpcionesListado;
use App\Support\Domicilio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DomicilioTest extends TestCase
{
    /** @return array<string, array{0: string, 1: string}> */
    public static function equivalentes(): array
    {
        return [
            'abreviatura de calle' => ['C/ Real, 1', 'Calle Real 1'],
            'tildes y mayúsculas' => ['CALLE ÁLAMOS 3', 'calle alamos 3'],
            'avenida' => ['Avda. Andalucía 12', 'Avenida Andalucia 12'],
            'número con nº' => ['Plaza Mayor nº 5', 'Pza. Mayor 5'],
            'espacios extra' => ['  Calle   Real  1 ', 'C/Real 1'],
        ];
    }

    #[DataProvider('equivalentes')]
    public function test_domicilios_equivalentes_tienen_la_misma_clave(string $a, string $b): void
    {
        $this->assertSame(Domicilio::clave($a, '23680', 'Alcalá la Real'), Domicilio::clave($b, '23680', 'ALCALA LA REAL'));
    }

    public function test_domicilios_distintos(): void
    {
        $this->assertNotSame(Domicilio::clave('Calle Real 1'), Domicilio::clave('Calle Real 11'));
        $this->assertNotSame(Domicilio::clave('Calle Real 1', '23680'), Domicilio::clave('Calle Real 1', '23690'));
    }

    public function test_opciones_de_listado_desde_la_query(): void
    {
        $opciones = OpcionesListado::desdeArray(['col' => ['numero', 'email', 'inventada', 5], 'por_domicilio' => '1', 'con_email' => 'on']);

        $this->assertSame(['numero', 'email'], $opciones->columnas);
        $this->assertTrue($opciones->unoPorDomicilio);
        $this->assertTrue($opciones->soloConEmail);
        $this->assertFalse($opciones->soloConTelefono);
        $this->assertTrue($opciones->activas());
        $this->assertEquals($opciones, OpcionesListado::desdeArray($opciones->aQuery()));
        $this->assertFalse(OpcionesListado::desdeArray(['col' => 'no-array'])->activas());
    }
}
