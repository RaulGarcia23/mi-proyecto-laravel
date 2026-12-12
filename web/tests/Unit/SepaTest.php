<?php

namespace Tests\Unit;

use App\Support\Sepa;
use PHPUnit\Framework\TestCase;

class SepaTest extends TestCase
{
    public function test_identificador_de_acreedor_oficial_de_pruebas(): void
    {
        $this->assertSame('DE98ZZZ09999999999', Sepa::idAcreedor('09999999999', 'ZZZ', 'DE'));
        $this->assertTrue(Sepa::esIdAcreedorValido('DE98ZZZ09999999999'));
    }

    public function test_identificador_espanol_desde_cif(): void
    {
        $id = Sepa::idAcreedor('g-23.123.456', '000');

        $this->assertMatchesRegularExpression('/^ES\d{2}000G23123456$/', $id);
        $this->assertTrue(Sepa::esIdAcreedorValido($id));
        $this->assertFalse(Sepa::esIdAcreedorValido(substr($id, 0, 2).'00'.substr($id, 4)));
        $this->assertFalse(Sepa::esIdAcreedorValido(null));
        $this->assertFalse(Sepa::esIdAcreedorValido('basura'));
    }

    public function test_texto_solo_con_caracteres_permitidos(): void
    {
        $this->assertSame('Pena Nunez, Maria (Jose) co', Sepa::texto('Peña  Núñez, María (José) & co', 70));
        $this->assertSame('ABCDE', Sepa::texto('ABCDEFGH', 5));
        $this->assertSame('', Sepa::texto(null, 10));
    }
}
