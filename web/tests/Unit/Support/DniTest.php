<?php

namespace Tests\Unit\Support;

use App\Support\Dni;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DniTest extends TestCase
{
    /** @return array<string, array{0: string|null, 1: bool}> */
    public static function documentos(): array
    {
        return [
            'DNI válido' => ['12345678Z', true],
            'DNI con guion y minúscula' => ['12345678-z', true],
            'NIE X válido' => ['X1234567L', true],
            'NIE Y válido' => ['Y1234567X', true],
            'letra incorrecta' => ['12345678A', false],
            'sin letra' => ['12345678', false],
            'demasiado corto' => ['1234567Z', false],
            'nulo' => [null, false],
        ];
    }

    #[DataProvider('documentos')]
    public function test_valida_dni_y_nie(?string $dni, bool $esperado): void
    {
        $this->assertSame($esperado, Dni::esValido($dni));
    }

    public function test_completa_la_letra_cuando_falta(): void
    {
        $this->assertSame('12345678Z', Dni::completarLetra('12345678'));
        $this->assertSame('X1234567L', Dni::completarLetra('x1234567'));
    }

    public function test_no_modifica_documentos_con_letra_o_formato_desconocido(): void
    {
        $this->assertSame('12345678A', Dni::completarLetra('12345678a'));
        $this->assertSame('ABC', Dni::completarLetra('abc'));
        $this->assertNull(Dni::completarLetra(null));
    }
}
