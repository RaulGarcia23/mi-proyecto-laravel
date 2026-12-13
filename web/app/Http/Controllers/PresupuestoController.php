<?php

namespace App\Http\Controllers;

use App\Services\AnioCofradeService;
use App\Services\ExportadorService;
use App\Services\PresupuestoService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PresupuestoController extends Controller
{
    public function __construct(
        private readonly PresupuestoService $presupuestos,
        private readonly AnioCofradeService $anios,
    ) {}

    public function index(Request $request, SelectoresService $selectores): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);

        return view('tesoreria.presupuesto', [
            'anio' => $anio,
            'anios' => $selectores->anios(),
            'informe' => $this->presupuestos->informe($anio),
            'anterior' => $this->presupuestos->anioAnterior($anio),
            'editando' => $request->boolean('editar'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'importes' => ['array'],
            'importes.*' => ['nullable', 'numeric', 'between:0,9999999'],
        ], [], ['importes.*' => 'importe']);
        $anio = $this->anios->obtener((int) $datos['anio_cofrade_id']);
        $this->presupuestos->guardar($anio, $datos['importes'] ?? []);

        return redirect()->route('tesoreria.presupuesto', ['anio_cofrade_id' => $anio->id])->with('ok', "Presupuesto de {$anio->nombre} guardado.");
    }

    public function copiar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'origen' => ['required', 'in:presupuesto,real'],
        ]);
        $anio = $this->anios->obtener((int) $datos['anio_cofrade_id']);
        $total = $this->presupuestos->copiarDeAnioAnterior($anio, $datos['origen']);

        return redirect()->route('tesoreria.presupuesto', ['anio_cofrade_id' => $anio->id, 'editar' => 1])->with('ok', "Copiadas {$total} partidas. Revisa los importes y guarda.");
    }

    public function exportar(Request $request, ExportadorService $exportador): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $informe = $this->presupuestos->informe($anio);

        if ($request->query('formato') === 'xlsx') {
            $filas = [];
            foreach (['ingresos' => 'Ingreso', 'gastos' => 'Gasto'] as $clave => $tipo) {
                foreach ($informe[$clave] as $fila) {
                    $filas[] = [$tipo, $fila['categoria']->nombre, $fila['previsto'], $fila['real'], $fila['desviacion'], $fila['porcentaje'], $fila['anterior']];
                }
            }

            return $exportador->xlsx("presupuesto {$anio->nombre}", ['Tipo', 'Partida', 'Previsto', 'Real', 'Diferencia', '% ejecutado', 'Real '.($informe['anterior']->nombre ?? 'año anterior')], $filas);
        }

        return $exportador->pdfEnLinea('pdf.presupuesto', ['anio' => $anio, 'informe' => $informe], "presupuesto {$anio->nombre}");
    }
}
