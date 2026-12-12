<?php

namespace Tests\Unit;

use App\Models\Reunion;
use App\Services\ReunionService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OrdenDelDiaTest extends TestCase
{
    /** @return iterable<string, array{mixed, list<string>}> */
    public static function textos(): iterable
    {
        yield 'nulo' => [null, []];
        yield 'vacio' => ["  \n\n ", []];
        yield 'numerado' => ["1. Preces.\r\n2) Cuentas\n3.- Ruegos", ['Preces.', 'Cuentas', 'Ruegos']];
        yield 'viñetas' => ["- Uno\n* Dos\n• Tres", ['Uno', 'Dos', 'Tres']];
        yield 'numero sin signo se conserva' => ['2027 presupuesto', ['2027 presupuesto']];
        yield 'ordinal' => ['1º Lectura', ['Lectura']];
    }

    #[DataProvider('textos')]
    public function test_puntos_desde_texto(mixed $texto, array $esperado): void
    {
        $this->assertSame($esperado, ReunionService::puntosDesdeTexto($texto));
    }

    public function test_recorta_titulos_largos(): void
    {
        $this->assertSame(255, mb_strlen(ReunionService::puntosDesdeTexto(str_repeat('á', 300))[0]));
    }

    public function test_libros_y_tipos(): void
    {
        $this->assertSame(['cabildo_ordinario', 'cabildo_extraordinario'], Reunion::tiposDeLibro('cabildos'));
        $this->assertSame(['junta'], Reunion::tiposDeLibro('junta'));
        $this->assertSame(['ensayo', 'iguala', 'otra'], Reunion::tiposDeLibro('otras'));

        $reunion = new Reunion(['tipo' => 'otra', 'titulo' => 'Convivencia']);
        $this->assertSame('reunión «Convivencia»', $reunion->denominacion());
        $this->assertFalse($reunion->esCabildo());
        $this->assertSame('otras', $reunion->libro());

        $reunion->tipo = 'cabildo_extraordinario';
        $this->assertTrue($reunion->esCabildo());
        $this->assertSame('Cabildo General Extraordinario', $reunion->denominacion());
    }

    public function test_hora_recorta_segundos(): void
    {
        $reunion = new Reunion(['hora_inicio' => '20:30:00', 'hora_fin' => '']);

        $this->assertSame('20:30', $reunion->hora('hora_inicio'));
        $this->assertNull($reunion->hora('hora_fin'));
        $this->assertNull($reunion->hora('hora_primera'));
    }
}
