<?php

namespace Tests\Feature;

use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Movimiento;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class HojaMovimientosTest extends TestCase
{
    use RefreshDatabase;

    public function test_subir_revisar_e_importar_movimientos(): void
    {
        $anio = $this->anioActualConImporte();
        $venta = CategoriaMovimiento::query()->where('nombre', 'Venta de merchandising')->sole();
        $compra = CategoriaMovimiento::query()->where('nombre', 'Compra de merchandising')->sole();
        $this->assertSame(['ingreso', 'gasto'], [$venta->tipo, $compra->tipo]);
        $donativos = CategoriaMovimiento::query()->create(['nombre' => 'Donativos', 'tipo' => 'ingreso']);
        $banco = Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 0]);
        $caja = Cuenta::query()->create(['nombre' => 'Caja', 'tipo' => 'caja', 'saldo_inicial' => 0]);
        $hace = fn (int $dias) => now()->subDays($dias);
        Movimiento::query()->create([
            'tipo' => 'ingreso', 'fecha' => $hace(9)->toDateString(), 'concepto' => 'Donativo misa', 'categoria_id' => $donativos->id,
            'cuenta_id' => $banco->id, 'anio_cofrade_id' => $anio->id, 'importe' => 20, 'estado' => 'pagado', 'con_iva' => false,
        ]);
        $usuario = $this->entrarComo('tesoreria');

        $this->get('/tesoreria/movimientos')->assertOk()->assertSee('Subir Excel');
        $this->get('/tesoreria/movimientos/excel')->assertOk()->assertSee('Descargar plantilla');
        $plantilla = $this->get('/tesoreria/movimientos/excel/plantilla')->assertOk();
        $this->assertSame(['Fecha', 'Tipo', 'Concepto', 'Categoría', 'Cuenta', 'Importe', 'Estado', 'Proveedor', 'Nº factura', 'Observaciones'], $this->leer($plantilla->baseResponse->getFile()->getPathname())[0]);

        $this->post('/tesoreria/movimientos/excel', ['fichero' => $this->excel([['Fecha', 'Concepto', 'Categoría']])])->assertSessionHas('error');

        $fichero = $this->excel([
            ['Fecha', 'Tipo', 'Concepto', 'Categoría', 'Cuenta', 'Importe', 'Estado', 'Proveedor', 'Columna rara'],
            [new DateTimeImmutable($hace(5)->toDateString()), 'Ingreso', 'Venta de camisetas', 'venta de MERCHANDISING', 'caja', 150.5, '', '', 'x'],
            [$hace(4)->format('d/m/Y'), '', 'Compra de camisetas', 'Compra de merchandising', 'Banco', '-1.080,25 €', 'pendiente', '', ''],
            [$hace(3)->format('d/m/Y'), 'Ingreso', 'Mal tipo', 'Compra de merchandising', 'Banco', 10, '', '', ''],
            ['31/02/2026', '', 'Fecha mala', 'Donativos', 'Banco', 5, '', '', ''],
            [$hace(2)->format('d/m/Y'), '', 'Sin cuenta', 'Donativos', 'Inexistente', 5, '', 'Nadie', ''],
            [$hace(9)->format('d/m/Y'), '', 'donativo  MISA', 'Donativos', 'Banco', 20, '', '', ''],
            ['', '', '', '', '', '', '', '', ''],
        ]);
        $this->post('/tesoreria/movimientos/excel', ['fichero' => $fichero])->assertRedirect('/tesoreria/movimientos/excel/revisar');

        $this->get('/tesoreria/movimientos/excel/revisar')->assertOk()
            ->assertSee('Venta de camisetas')->assertSee('Compra de camisetas')->assertSee('Importar 2')
            ->assertSee('La columna «Columna rara» no se reconoce y no se importa.')
            ->assertSee('La categoría «Compra de merchandising» es de gasto y la fila es de ingreso.')
            ->assertSee('«31/02/2026» no es una fecha válida.')
            ->assertSee('No existe la cuenta «Inexistente».')
            ->assertSee('No existe el proveedor «Nadie».')
            ->assertSee('ya está apuntado');
        $this->assertSame(1, Movimiento::query()->count());

        $this->post('/tesoreria/movimientos/excel/aplicar', ['token' => 'falso'])->assertSessionHas('error');
        $token = session('hoja_movimientos')['token'];
        $this->post('/tesoreria/movimientos/excel/aplicar', ['token' => $token])->assertRedirect('/tesoreria/movimientos')->assertSessionHas('ok', 'Importados 2 movimientos.');

        $ingreso = Movimiento::query()->where('concepto', 'Venta de camisetas')->sole();
        $gasto = Movimiento::query()->where('concepto', 'Compra de camisetas')->sole();
        $this->assertSame(['ingreso', $venta->id, $caja->id, '150.50', 'pagado', $usuario->id], [$ingreso->tipo, $ingreso->categoria_id, $ingreso->cuenta_id, $ingreso->importe, $ingreso->estado, $ingreso->creado_por]);
        $this->assertSame(['gasto', $compra->id, $banco->id, '1080.25', 'pendiente'], [$gasto->tipo, $gasto->categoria_id, $gasto->cuenta_id, $gasto->importe, $gasto->estado]);
        $this->assertNotNull($gasto->anio_cofrade_id);
        $this->get('/tesoreria/movimientos/excel/revisar')->assertRedirect('/tesoreria/movimientos/excel');

        $this->post('/tesoreria/movimientos/excel', ['fichero' => $fichero])->assertRedirect();
        $this->get('/tesoreria/movimientos/excel/revisar')->assertOk()->assertSee('No hay ningún movimiento nuevo que importar.');
        $this->post('/tesoreria/movimientos/excel/descartar')->assertSessionHas('ok');
        $this->assertSame(3, Movimiento::query()->count());
    }

    public function test_sin_permiso_de_edicion(): void
    {
        $this->entrarComo('consulta');

        $this->get('/tesoreria/movimientos/excel')->assertForbidden();
        $this->get('/tesoreria/movimientos/excel/plantilla')->assertForbidden();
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

        return new UploadedFile($ruta, 'movimientos.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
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
