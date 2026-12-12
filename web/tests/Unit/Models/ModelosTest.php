<?php

namespace Tests\Unit\Models;

use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Models\MiembroJunta;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ModelosTest extends TestCase
{
    public function test_nombre_del_anio_cofrade(): void
    {
        $this->assertSame('2025/26', (new AnioCofrade(['anio_inicio' => 2025]))->nombre);
        $this->assertSame('1999/00', (new AnioCofrade(['anio_inicio' => 1999]))->nombre);
    }

    public function test_nombres_del_hermano(): void
    {
        $hermano = new Hermano(['nombre' => 'Ana', 'apellido1' => 'Ruiz', 'apellido2' => null]);

        $this->assertSame('Ana Ruiz', $hermano->nombre_completo);
        $this->assertSame('Ruiz, Ana', $hermano->nombre_listado);
    }

    public function test_edad_en_una_fecha(): void
    {
        $hermano = new Hermano(['fecha_nacimiento' => '2000-02-29']);

        $this->assertSame(25, $hermano->edadEn(Carbon::parse('2026-02-28')));
        $this->assertSame(26, $hermano->edadEn(Carbon::parse('2026-03-01')));
    }

    public function test_mayoria_de_edad_usa_la_configuracion_por_defecto(): void
    {
        config(['resucitado.edad_mayoria' => 21]);
        $hermano = new Hermano(['fecha_nacimiento' => Carbon::today()->subYears(20)->toDateString()]);

        $this->assertFalse($hermano->esMayorDeEdad());
        $this->assertTrue($hermano->esMayorDeEdad(18));
    }

    public function test_iban_oculto_y_sexo(): void
    {
        $hermano = new Hermano(['iban' => 'ES9121000418450200051332', 'sexo' => 'M']);

        $this->assertSame('ES91 **** **** **** **** 1332', $hermano->iban_oculto);
        $this->assertSame('Mujer', $hermano->sexo_nombre);
    }

    public function test_miembro_de_junta_usa_el_nombre_del_hermano_si_esta_vinculado(): void
    {
        $miembro = new MiembroJunta(['nombre' => 'Texto antiguo']);
        $this->assertSame('Texto antiguo', $miembro->nombre_mostrado);

        $miembro->setRelation('hermano', new Hermano(['nombre' => 'Ana', 'apellido1' => 'Ruiz']));
        $this->assertSame('Ana Ruiz', $miembro->nombre_mostrado);
    }
}
