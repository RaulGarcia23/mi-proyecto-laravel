<?php

namespace Tests\Feature;

use App\Models\Hermano;
use App\Models\Trono;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class HojaHermanosTest extends TestCase
{
    use RefreshDatabase;

    private Hermano $uno;

    private Hermano $dos;

    private Hermano $tres;

    protected function setUp(): void
    {
        parent::setUp();
        Trono::query()->create(['nombre' => 'Palio']);
        $this->uno = Hermano::factory()->create(['numero' => 1, 'nombre' => 'Juan', 'telefono' => '600111222', 'codigo_postal' => '23001', 'fecha_nacimiento' => '1980-05-01', 'email' => null]);
        $this->dos = Hermano::factory()->create(['numero' => 2, 'nombre' => 'Ana', 'telefono' => '600333444', 'fecha_nacimiento' => '1990-01-01']);
        $this->tres = Hermano::factory()->create(['numero' => 3, 'nombre' => 'Luis']);
    }

    public function test_descargar_con_los_campos_elegidos(): void
    {
        $this->entrarComo('secretaria');

        $this->get('/hermanos')->assertOk()->assertSee('Editar en Excel');
        $this->get('/hermanos/excel?estado=todos')->assertOk()->assertSee('Descargar Excel');
        $this->get('/hermanos/excel/descargar')->assertSessionHasErrors('campos');
        $this->get('/hermanos/excel/descargar?campos[]=iban&campos[]=inventado')->assertSessionHasErrors('campos.1');

        $respuesta = $this->get('/hermanos/excel/descargar?num_desde=1&num_hasta=2&campos[]=telefono&campos[]=nombre&campos[]=fecha_nacimiento&campos[]=costalero')->assertOk();
        $filas = $this->leer($respuesta->baseResponse->getFile()->getPathname());

        $this->assertSame(['Nº', 'Hermano (no se importa)', 'Nombre', 'Fecha de nacimiento', 'Teléfono', 'Costalero'], $filas[0]);
        $this->assertSame([1, $this->uno->nombre_listado, 'Juan', '01/05/1980', '600111222', 'No'], $filas[1]);
        $this->assertSame(2, $filas[2][0]);
        $this->assertCount(3, $filas);
    }

    public function test_subir_revisar_y_aplicar_cambios(): void
    {
        $this->entrarComo('secretaria');
        $fichero = $this->excel([
            ['Nº', 'Hermano (no se importa)', 'Nombre', 'Teléfono', 'Código postal', 'Fecha de nacimiento', 'Costalero', 'Paso', 'Email', 'Columna rara'],
            [1, 'lo que sea', 'Juan Carlos', 600111222, 3001, new DateTimeImmutable('1980-05-02'), 'Sí', 'palio', '', 'x'],
            [2, '', 'Ana', '600333444', $this->dos->codigo_postal, '31/02/2000', 'no', '', '', ''],
            [3, '', 'Luis', $this->tres->telefono, $this->tres->codigo_postal, $this->tres->fecha_nacimiento?->format('d/m/Y'), 'Sí', '', '', ''],
            [99, '', 'Nadie', '', '', '', '', '', '', ''],
            [1, '', 'Otra vez', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', '', ''],
            [2, '', 'Ana María', '600333444', $this->dos->codigo_postal, '1/1/1990', 'NO', '', 'ana@ejemplo.es', ''],
        ]);

        $this->post('/hermanos/excel', ['fichero' => $fichero])->assertRedirect('/hermanos/excel/revisar');
        $this->get('/hermanos/excel/revisar')->assertOk()
            ->assertSee('Juan Carlos')->assertSee('02/05/1980')->assertSee('03001')->assertSee('Palio')
            ->assertSee('La columna «Columna rara» no se reconoce y no se importa.')
            ->assertSee('«31/02/2000» no es una fecha válida.')
            ->assertSee('Indica el trono del costalero.', false)
            ->assertSee('No existe ningún hermano con el nº 99.')
            ->assertSee('El nº 1 está repetido (ya aparece en la fila 2).')
            ->assertSee('El nº 2 está repetido (ya aparece en la fila 3).');

        $this->assertSame('Juan', $this->uno->fresh()?->nombre);
        $this->get('/hermanos/excel')->assertOk()->assertSee('Tienes un fichero subido sin confirmar');

        $this->post('/hermanos/excel/aplicar', ['token' => 'falso'])->assertSessionHas('error', 'La revisión ha caducado. Vuelve a subir el fichero.');
        $token = session('hoja_hermanos.token');
        $this->assertCount(1, session('hoja_hermanos.hermanos'));
        $this->post('/hermanos/excel/aplicar', ['token' => $token])->assertRedirect('/hermanos')->assertSessionHas('ok', 'Actualizado 1 hermano.');

        $uno = $this->uno->fresh();
        $this->assertSame(['Juan Carlos', '600111222', '03001', '1980-05-02', true, Trono::query()->value('id'), null], [
            $uno?->nombre, $uno?->telefono, $uno?->codigo_postal, $uno?->fecha_nacimiento?->toDateString(), $uno?->costalero, $uno?->trono_id, $uno?->email,
        ]);
        $this->assertSame('Ana', $this->dos->fresh()?->nombre);
        $this->assertFalse((bool) $this->tres->fresh()?->costalero);
        $this->assertSame(2, Activity::query()->where('subject_id', $this->uno->id)->where('subject_type', $this->uno->getMorphClass())->count());
        $this->get('/hermanos/excel/revisar')->assertRedirect('/hermanos/excel');
    }

    public function test_sin_cambios_vaciar_datos_y_descartar(): void
    {
        $this->entrarComo('admin');
        $this->post('/hermanos/excel', ['fichero' => $this->excel([
            ['Nº', 'Teléfono'],
            [1, '600111222'],
        ])])->assertRedirect();
        $this->get('/hermanos/excel/revisar')->assertOk()->assertSee('No hay ningún cambio');

        $this->post('/hermanos/excel', ['fichero' => $this->excel([
            ['N.º', 'TELÉFONO', 'Nombre'],
            [1, '', ''],
            [2, '', 'Ana'],
        ])])->assertRedirect();
        $this->get('/hermanos/excel/revisar')->assertOk()->assertSee('se borra')->assertSee('nombre es obligatorio', false);
        $this->post('/hermanos/excel/descartar')->assertRedirect('/hermanos/excel');
        $this->assertSame('600333444', $this->dos->fresh()?->telefono);

        $this->post('/hermanos/excel', ['fichero' => $this->excel([['Nombre'], ['Pepe']])])->assertSessionHas('error');
        $this->post('/hermanos/excel', ['fichero' => UploadedFile::fake()->createWithContent('hermanos.xlsx', 'esto no es un excel')])->assertSessionHas('error', 'No se ha podido leer el fichero. Debe ser un Excel (.xlsx).');
        $this->post('/hermanos/excel', ['fichero' => UploadedFile::fake()->createWithContent('hermanos.csv', 'a;b')])->assertSessionHasErrors('fichero');
    }

    public function test_solo_quien_edita_hermanos(): void
    {
        $this->entrarComo('consulta');

        $this->get('/hermanos/excel')->assertForbidden();
        $this->get('/hermanos/excel/descargar?campos[]=nombre')->assertForbidden();
        $this->get('/hermanos')->assertOk()->assertDontSee('Editar en Excel');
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

    /** @return list<array<int, mixed>> */
    private function leer(string $ruta): array
    {
        $reader = new Reader;
        $reader->open($ruta);
        $filas = [];
        foreach ($reader->getSheetIterator() as $hoja) {
            foreach ($hoja->getRowIterator() as $row) {
                $filas[] = $row->toArray();
            }
            break;
        }
        $reader->close();

        return $filas;
    }
}
