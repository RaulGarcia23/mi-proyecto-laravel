<?php

namespace App\Http\Controllers;

use App\DTO\FiltroHermanos;
use App\DTO\Recibo;
use App\Http\Requests\ImporteCuotaRequest;
use App\Services\AnioCofradeService;
use App\Services\CobroCuotasService;
use App\Services\CuotaService;
use App\Services\ExportadorService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CuotaController extends Controller
{
    public function __construct(
        private readonly CuotaService $cuotas,
        private readonly AnioCofradeService $anios,
        private readonly ExportadorService $exportador,
        private readonly SelectoresService $selectores,
    ) {}

    public function index(Request $request, CobroCuotasService $cobros): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $importe = $this->cuotas->importeVigente($anio);

        return view('cuotas.index', [
            'anio' => $anio,
            'importe' => $importe,
            'resumen' => $importe ? $this->cuotas->resumenPorEntidad($anio) : collect(),
            'resumenCobro' => $cobros->resumen($anio),
            'mayoria' => $this->cuotas->cumplenMayoria($anio),
        ] + $this->selectores->paraHermano());
    }

    public function guardarImporte(ImporteCuotaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $anio = $this->anios->obtener((int) $datos['anio_cofrade_id']);
        $this->cuotas->guardarImporte($anio, [
            'importe_mayor' => $datos['importe_mayor'],
            'importe_menor' => $datos['importe_menor'],
            'edad_mayoria' => (int) $datos['edad_mayoria'],
        ]);

        return redirect()->route('cuotas.index', ['anio_cofrade_id' => $anio->id])->with('ok', "Importes de {$anio->nombre} guardados.");
    }

    public function recibos(Request $request): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $porHoja = (int) ($request->validate(['por_hoja' => ['nullable', 'integer', 'between:1,3']], [], ['por_hoja' => 'recibos por hoja'])['por_hoja'] ?? 3);
        $filtro = FiltroHermanos::desdeArray($request->query());
        $recibos = $this->cuotas->recibos($filtro, $anio);

        if ($request->query('formato') === 'xlsx') {
            return $this->exportador->xlsx("recibos {$anio->nombre}", ['Recibo', 'Nº', 'Hermano', 'Domicilio', 'Domicilio de pago', 'IBAN', 'Importe'], $recibos->map(fn (Recibo $r) => [
                $r->numero(), $r->hermano->numero, $r->hermano->nombre_listado, $r->hermano->domicilio,
                $r->hermano->entidadPago?->descripcion, $r->hermano->iban_oculto, $r->importe,
            ])->all());
        }

        return $this->exportador->pdfEnLinea('pdf.recibos', ['recibos' => $recibos, 'anio' => $anio, 'porHoja' => $porHoja], "recibos-{$anio->anio_inicio}");
    }

    public function resumen(Request $request): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $resumen = $this->cuotas->resumenPorEntidad($anio);

        if ($request->query('formato') === 'xlsx') {
            return $this->exportador->xlsx("resumen recibos {$anio->nombre}", ['Domicilio de pago', 'Hermanos', 'Mayores', 'Menores', 'Total'], $resumen->map(fn (array $f) => array_values($f))->all());
        }

        return $this->exportador->pdfEnLinea('pdf.resumen-cobro', ['resumen' => $resumen, 'anio' => $anio], "resumen-cobro-{$anio->anio_inicio}");
    }

    public function familias(Request $request): View|Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $familias = $this->cuotas->resumenPorFamilia($anio);

        if ($request->query('formato') === 'pdf') {
            return $this->exportador->pdf('pdf.familias', ['familias' => $familias, 'anio' => $anio], "recibos-familias-{$anio->anio_inicio}");
        }

        if ($request->query('formato') === 'xlsx') {
            $filas = [];
            foreach ($familias as $familia) {
                foreach ($familia['miembros'] as $recibo) {
                    $filas[] = [$familia['familia'], $familia['domicilio'], $recibo->hermano->numero, $recibo->hermano->nombre_listado, $recibo->hermano->edad, $recibo->hermano->entidadPago?->descripcion, $recibo->importe, $familia['total']];
                }
            }

            return $this->exportador->xlsx("recibos familias {$anio->nombre}", ['Familia', 'Domicilio', 'Nº', 'Hermano', 'Edad', 'Domicilio de pago', 'Cuota', 'Total familia'], $filas);
        }

        return view('cuotas.familias', ['familias' => $familias, 'anio' => $anio, 'anios' => $this->selectores->anios()]);
    }
}
