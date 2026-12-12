<?php

namespace Tests\Feature;

use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Hermano;
use App\Services\AvisoService;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class AltasExcelYPrimerosPasosTest extends TestCase
{
    use RefreshDatabase;

    private const CABECERA = ['Nº', 'Nombre', 'Primer apellido', 'Segundo apellido', 'DNI', 'Sexo', 'Fecha de nacimiento', 'Domicilio', 'Localidad', 'Provincia', 'Fecha de alta'];

    public function test_altas_nuevas_desde_excel(): void
    {
        $anio = $this->anioActualConImporte();
        Hermano::factory()->create(['numero' => 10, 'nombre' => 'Juan', 'apellido1' => 'López', 'apellido2' => 'Ruiz', 'fecha_nacimiento' => '1980-01-01', 'dni' => '12345678Z', 'anio_alta_id' => $anio->id]);
        $this->entrarComo('secretaria');

        $this->get('/hermanos/excel')->assertOk()->assertSee('Dar de alta las filas nuevas');
        $this->get('/hermanos/excel/plantilla')->assertOk();

        $fichero = fn () => $this->excel([
            self::CABECERA,
            ['', 'Lucía', 'Martín', 'Gil', '', 'Mujer', '03/04/2015', 'C/ Real, 1', 'Alcalá la Real', 'Jaén', ''],
            [50, 'Pedro', 'Sánchez', '', '', 'H', new DateTimeImmutable('2001-06-15'), 'C/ Mayor, 2', 'Alcalá la Real', 'Jaén', '01/10/2025'],
            ['', 'Ana', 'Pérez', '', '', 'Mujer', '01/01/1990', '', 'Alcalá la Real', 'Jaén', ''],
            ['', 'Otro', 'Juan', '', '12345678Z', 'Hombre', '01/01/1970', 'C/ X', 'Alcalá la Real', 'Jaén', ''],
            ['', 'JUAN', 'LOPEZ', 'RUIZ', '', 'Hombre', '01/01/1980', 'C/ Y', 'Alcalá la Real', 'Jaén', ''],
        ]);

        $this->post('/hermanos/excel', ['fichero' => $fichero()])->assertRedirect();
        $this->get('/hermanos/excel/revisar')->assertOk()->assertSee('Falta el nº de hermano. Para dar altas nuevas');
        $this->assertSame(0, count(session('hoja_hermanos.altas')));

        $this->post('/hermanos/excel', ['fichero' => $fichero(), 'altas' => '1'])->assertRedirect();
        $this->get('/hermanos/excel/revisar')->assertOk()
            ->assertSee('Hermanos nuevos que se darán de alta')->assertSee('Martín Gil, Lucía')->assertSee('automático')
            ->assertSee('domicilio es obligatorio')
            ->assertSee('Ya existe un hermano con el DNI 12345678Z: nº 10')
            ->assertSee('Parece que ya está dado de alta: nº 10');
        $this->assertCount(2, session('hoja_hermanos.altas'));

        $this->post('/hermanos/excel/aplicar', ['token' => session('hoja_hermanos.token')])->assertRedirect('/hermanos')
            ->assertSessionHas('ok', 'Dados de alta 2 hermanos nuevos.');

        $lucia = Hermano::query()->where('nombre', 'Lucía')->sole();
        $this->assertSame([11, 'M', '2015-04-03', now()->toDateString(), $anio->id], [$lucia->numero, $lucia->sexo, $lucia->fecha_nacimiento?->toDateString(), $lucia->fecha_alta?->toDateString(), $lucia->anio_alta_id]);
        $pedro = Hermano::query()->where('numero', 50)->sole();
        $this->assertSame(['Sánchez', '2001-06-15', '2025-10-01', 2025], [$pedro->apellido1, $pedro->fecha_nacimiento?->toDateString(), $pedro->fecha_alta?->toDateString(), $pedro->anioAlta->anio_inicio]);
        $this->assertSame(3, Hermano::query()->count());
    }

    public function test_primeros_pasos_en_el_inicio(): void
    {
        $this->anioActualConImporte();
        $this->entrarComo('admin');

        $this->get('/gestion')->assertOk()->assertSee('Primeros pasos')->assertSee('Cuenta del banco con IBAN')->assertDontSee('Cuota de ');

        Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'iban' => 'ES7921000813610123456789', 'saldo_inicial' => 0]);
        CategoriaMovimiento::query()->where('tipo', 'gasto')->delete();
        CategoriaMovimiento::query()->create(['nombre' => 'Cuotas', 'tipo' => 'ingreso']);
        AvisoService::invalidar();
        $this->get('/gestion')->assertOk()->assertDontSee('Cuenta del banco con IBAN')->assertSee('Categorías de ingresos y gastos');

        $this->entrarComo('secretaria');
        $this->get('/gestion')->assertOk()->assertDontSee('Primeros pasos');
        $this->post('/primeros-pasos/omitir', ['clave' => 'datos'])->assertForbidden();
    }

    public function test_omitir_y_volver_a_mostrar_primeros_pasos(): void
    {
        $this->anioActualConImporte();
        $this->entrarComo('admin');

        $this->get('/gestion')->assertOk()->assertSee('Datos de la hermandad')->assertSee('No hace falta');
        $this->post('/primeros-pasos/omitir', ['clave' => 'inventado'])->assertSessionHasErrors('clave');
        $this->post('/primeros-pasos/omitir', ['clave' => 'datos'])->assertSessionHas('ok', 'Paso marcado como «no hace falta».');
        $this->get('/gestion')->assertOk()->assertDontSee('Datos de la hermandad')->assertSee('1 no hacen falta')->assertSee('Cuenta del banco con IBAN');

        $this->post('/primeros-pasos/omitir', ['clave' => 'todos'])->assertSessionHas('ok');
        $this->get('/gestion')->assertOk()->assertDontSee('Ocultar todos')->assertDontSee('Cuenta del banco con IBAN');
        $this->get('/ajustes')->assertOk()->assertSee('Volver a mostrarlos en el Inicio');

        $this->post('/primeros-pasos/restaurar')->assertSessionHas('ok');
        $this->get('/gestion')->assertOk()->assertSee('Datos de la hermandad');
        $this->get('/ajustes')->assertOk()->assertDontSee('Volver a mostrarlos en el Inicio');
    }

    public function test_los_avisos_se_guardan_y_se_renuevan_al_guardar_algo(): void
    {
        $anio = $this->anioActualConImporte();
        $this->entrarComo('admin');
        $this->get('/gestion')->assertOk()->assertDontSee('cumple la mayoría de edad');

        Hermano::factory()->create(['numero' => 1, 'fecha_nacimiento' => $anio->fechaInicio()->subYears(18)->toDateString(), 'anio_alta_id' => $anio->id]);
        $this->get('/gestion')->assertOk()->assertDontSee('cumple la mayoría de edad');

        $this->post('/logout');
        $this->entrarComo('admin');
        $this->put('/perfil/password', [])->assertSessionHasErrors();
        $this->get('/gestion')->assertOk()->assertSee('1 hermano cumple la mayoría de edad');
    }

    /** @param list<list<mixed>> $filas */
    private function excel(array $filas): UploadedFile
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'xlsx');
        $writer = new Writer;
        $writer->openToFile($ruta);
        foreach ($filas as $fila) {
            $writer->addRow(Row::fromValues($fila));
        }
        $writer->close();

        return new UploadedFile($ruta, 'hermanos.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
