<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReunionRequest;
use App\Models\Hermano;
use App\Models\Reunion;
use App\Services\ActaService;
use App\Services\AnioCofradeService;
use App\Services\ExportadorService;
use App\Services\HermanoService;
use App\Services\ReunionService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReunionController extends Controller
{
    public function __construct(
        private readonly ReunionService $reuniones,
        private readonly SelectoresService $selectores,
    ) {}

    public function index(Request $request): View
    {
        return view('reuniones.index', [
            'reuniones' => $this->reuniones->paginar($request->integer('anio_cofrade_id') ?: null),
            'anios' => $this->selectores->anios(),
        ]);
    }

    public function exportar(Request $request, ExportadorService $exportador): Response
    {
        $reuniones = $this->reuniones->listar($request->integer('anio_cofrade_id') ?: null);

        return $exportador->xlsx('reuniones '.now()->format('Y-m-d'), ['Fecha', 'Tipo', 'Título', 'Lugar', 'Año cofrade', 'Nº acta', 'Estado acta', 'Asistentes'], $reuniones->map(fn (Reunion $r) => [
            $r->fecha->format('d/m/Y'), $r->tipoNombre(), $r->titulo, $r->lugar, $r->anioCofrade->nombre, $r->numero_acta, $r->estadoActaNombre(), (int) $r->getAttribute('asistentes_count'),
        ])->all());
    }

    public function create(ActaService $actas, AnioCofradeService $anios): View
    {
        return view('reuniones.formulario', [
            'reunion' => new Reunion(['fecha' => Carbon::today(), 'titulo' => 'Cabildo general ordinario', 'tipo' => 'cabildo_ordinario']),
            'ordenDelDia' => implode("\n", Reunion::ORDEN_DEL_DIA['cabildo_ordinario']),
            'anios' => $this->selectores->anios(),
            'miembrosJunta' => $actas->miembrosJunta($anios->actual()),
        ]);
    }

    public function store(ReunionRequest $request): RedirectResponse
    {
        $reunion = $this->reuniones->crear($request->validated());

        return redirect()->route('reuniones.show', $reunion->id)->with('ok', 'Reunión creada.');
    }

    public function show(Request $request, int $id): View
    {
        $reunion = $this->reuniones->obtenerConPuntos($id);
        $orden = $request->query('orden') === 'numerico' ? 'numerico' : 'alfabetico';

        return view('reuniones.show', [
            'reunion' => $reunion,
            'asistentes' => $this->reuniones->asistentes($reunion, $orden),
            'orden' => $orden,
        ]);
    }

    public function listado(Request $request, int $id, ExportadorService $exportador): Response
    {
        $reunion = $this->reuniones->obtener($id);
        $orden = $request->query('orden') === 'numerico' ? 'numerico' : 'alfabetico';
        $asistentes = $this->reuniones->asistentes($reunion, $orden);
        $nombre = "asistentes {$reunion->titulo} {$reunion->fecha->format('Y-m-d')}";

        if ($request->query('formato') === 'xlsx') {
            return $exportador->xlsx($nombre, ['Nº', 'Apellidos y nombre', 'DNI', 'Edad', 'Sorteo'], $asistentes->map(fn (Hermano $h) => [
                $h->numero, $h->nombre_listado, $h->dni, $h->getRelationValue('pivot')?->edad, $h->getRelationValue('pivot')?->sorteo ? 'Sí' : 'No',
            ])->all());
        }

        return $exportador->pdfEnLinea('pdf.asistentes', ['reunion' => $reunion, 'asistentes' => $asistentes], $nombre);
    }

    public function edit(int $id, ActaService $actas): View
    {
        $reunion = $this->reuniones->obtenerConPuntos($id);
        $this->reuniones->comprobarEditable($reunion);

        return view('reuniones.formulario', [
            'reunion' => $reunion,
            'ordenDelDia' => $reunion->puntos->pluck('titulo')->implode("\n"),
            'anios' => $this->selectores->anios(),
            'miembrosJunta' => $actas->miembrosJunta($reunion->anioCofrade),
        ]);
    }

    public function update(ReunionRequest $request, int $id): RedirectResponse
    {
        $reunion = $this->reuniones->actualizar($this->reuniones->obtener($id), $request->validated());

        return redirect()->route('reuniones.show', $reunion->id)->with('ok', 'Reunión actualizada.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->reuniones->eliminar($this->reuniones->obtener($id));

        return redirect()->route('reuniones.index')->with('ok', 'Reunión eliminada.');
    }

    public function registrarAsistente(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['numero' => ['required', 'integer', 'min:1']], [], ['numero' => 'número de hermano']);
        $hermano = $this->reuniones->registrarPorNumero($this->reuniones->obtener($id), (int) $datos['numero']);

        return back()->with('ok', "Asistencia registrada: {$hermano->nombre_completo}.");
    }

    public function quitarAsistente(int $id, int $hermanoId, HermanoService $hermanos): RedirectResponse
    {
        $this->reuniones->quitarAsistente($this->reuniones->obtener($id), $hermanos->obtener($hermanoId));

        return back()->with('ok', 'Asistente eliminado.');
    }

    public function sorteo(Request $request, int $id, int $hermanoId, HermanoService $hermanos): RedirectResponse
    {
        $this->reuniones->marcarSorteo($this->reuniones->obtener($id), $hermanos->obtener($hermanoId), $request->boolean('sorteo'));

        return back();
    }
}
