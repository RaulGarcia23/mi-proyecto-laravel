<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActaRequest;
use App\Models\Reunion;
use App\Services\ActaService;
use App\Services\AnioCofradeService;
use App\Services\ExportadorService;
use App\Services\ReunionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActaController extends Controller
{
    public function __construct(
        private readonly ReunionService $reuniones,
        private readonly ActaService $actas,
        private readonly ExportadorService $exportador,
    ) {}

    public function edit(int $id): View
    {
        $reunion = $this->reuniones->obtenerConPuntos($id);

        return view('reuniones.acta', [
            'reunion' => $reunion,
            'firmantes' => $this->actas->firmantesSugeridos($reunion),
            'miembrosJunta' => $this->actas->miembrosJunta($reunion->anioCofrade),
            'totalAsistentes' => $this->reuniones->asistentes($reunion)->count(),
        ]);
    }

    public function update(ActaRequest $request, int $id): RedirectResponse
    {
        $datos = $request->validated();
        $this->actas->guardar($this->reuniones->obtenerConPuntos($id), $datos, (array) ($datos['puntos'] ?? []));

        return redirect()->route('reuniones.acta.edit', $id)->with('ok', 'Acta guardada.');
    }

    public function reabrir(int $id): RedirectResponse
    {
        $this->actas->reabrir($this->reuniones->obtener($id));

        return redirect()->route('reuniones.acta.edit', $id)->with('ok', 'Acta reabierta para su modificación.');
    }

    public function pdf(int $id): Response
    {
        $reunion = $this->reuniones->obtenerConPuntos($id);
        $reunion->setRelation('asistentes', $this->reuniones->asistentes($reunion));

        return $this->exportador->pdfEnLinea('pdf.acta', [
            'actas' => [$reunion],
            'firmantes' => [$reunion->id => $this->actas->firmantesSugeridos($reunion)],
        ], "acta {$reunion->numero_acta} {$reunion->fecha->format('Y-m-d')}");
    }

    public function convocatoria(Request $request, int $id): Response
    {
        $reunion = $this->reuniones->obtenerConPuntos($id);
        $porDomicilio = $request->query('modo') === 'domicilio';

        return $this->exportador->pdfEnLinea('pdf.convocatoria', [
            'reunion' => $reunion,
            'firmantes' => $this->actas->firmantesSugeridos($reunion),
            'destinatarios' => $porDomicilio ? $this->actas->destinatariosConvocatoria()->all() : [null],
        ], "convocatoria {$reunion->fecha->format('Y-m-d')}");
    }

    public function libro(Request $request, AnioCofradeService $anios): Response
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['nullable', 'integer', 'exists:anios_cofrades,id'],
            'libro' => ['nullable', Rule::in(array_keys(Reunion::LIBROS))],
        ]);
        $anio = $anios->obtener(isset($datos['anio_cofrade_id']) ? (int) $datos['anio_cofrade_id'] : null);
        $libro = (string) ($datos['libro'] ?? 'cabildos');
        $actas = $this->actas->libro($anio->id, $libro);

        return $this->exportador->pdfEnLinea('pdf.acta', [
            'actas' => $actas->all(),
            'firmantes' => $actas->mapWithKeys(fn (Reunion $r) => [$r->id => $this->actas->firmantesSugeridos($r)])->all(),
            'libro' => Reunion::LIBROS[$libro].' · Año cofrade '.$anio->nombre,
        ], "libro de actas {$libro} {$anio->nombre}");
    }
}
