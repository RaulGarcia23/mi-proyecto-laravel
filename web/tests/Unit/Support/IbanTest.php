<?php

namespace Tests\Unit\Support;

use App\Support\Iban;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IbanTest extends TestCase
{
    /** @return array<string, array{0: string|null, 1: bool}> */
    public static function ibans(): array
    {
        return [
            'español válido' => ['ES9121000418450200051332', true],
            'con espacios y minúsculas' => ['es91 2100 0418 4502 0005 1332', true],
            'alemán válido' => ['DE89370400440532013000', true],
            'dígito de control incorrecto' => ['ES9121000418450200051333', false],
            'longitud española incorrecta' => ['ES912100041845020005133', false],
            'formato no IBAN' => ['1234', false],
            'vacío' => ['', false],
            'nulo' => [null, false],
        ];
    }

    #[DataProvider('ibans')]
    public function test_valida_ibans(?string $iban, bool $esperado): void
    {
        $this->assertSame($esperado, Iban::esValido($iban));
    }

    public function test_normaliza_quitando_separadores(): void
    {
        $this->assertSame('ES9121000418450200051332', Iban::normalizar(' es91-2100 0418.4502 0005 1332 '));
        $this->assertNull(Iban::normalizar('  '));
        $this->assertNull(Iban::normalizar(null));
    }

    public function test_formatea_en_grupos_de_cuatro(): void
    {
        $this->assertSame('ES91 2100 0418 4502 0005 1332', Iban::formatear('ES9121000418450200051332'));
        $this->assertNull(Iban::formatear(null));
    }

    public function test_oculta_los_digitos_centrales(): void
    {
        $this->assertSame('ES91 **** **** **** **** 1332', Iban::ocultar('ES9121000418450200051332'));
        $this->assertSame('ES91', Iban::ocultar('ES91'));
    }
}
