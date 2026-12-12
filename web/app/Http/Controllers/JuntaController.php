<?php

namespace App\Http\Controllers;

use App\Http\Requests\MiembroJuntaRequest;
use App\Models\MiembroJunta;
use App\Services\AlmacenamientoService;
use App\Services\AnioCofradeService;
use App\Services\ExportadorService;
use App\Services\JuntaService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JuntaController extends Controller
{
    public function __construct(
        private readonly JuntaService $junta,
        private readonly AnioCofradeService $anios,
        private readonly SelectoresService $selectores,
    ) {}

    public function index(Request $request): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);

        return view('junta.index', [
            'anio' => $anio,
            'composicion' => $this->junta->composicion($anio),
            'anterior' => $this->junta->anioAnterior($anio),
            'anios' => $this->selectores->anios(),
        ]);
    }

    public function copiar(Request $request): RedirectResponse
    {
        $anio = $this->anios->obtener((int) $request->validate(['anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id']])['anio_cofrade_id']);
        $copiados = $this->junta->copiarDeAnioAnterior($anio);

        return redirect()->route('junta.index', ['anio_cofrade_id' => $anio->id])
            ->with('ok', $copiados === 0 ? 'No había cargos que copiar: ya estaban todos asignados.' : "Copiados {$copiados} cargos del año anterior. Revisa los que cambien.");
    }

    public function pdf(Request $request, ExportadorService $exportador, AlmacenamientoService $almacenamiento): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $miembros = $this->junta->deAnio($anio);

        if ($request->query('formato') === 'xlsx') {
            return $exportador->xlsx("junta directiva {$anio->anio_inicio}", ['Cargo', 'Nombre', 'Nº hermano', 'Teléfono', 'Correo electrónico'], $miembros->map(fn (MiembroJunta $m) => [
                $m->cargo->nombre, $m->nombre_mostrado, $m->hermano?->numero, $m->hermano?->telefono, $m->hermano?->email,
            ])->all());
        }

        if ($request->query('formato') === 'fotos') {
            return $exportador->pdfEnLinea('pdf.junta-fotos', [
                'anio' => $anio,
                'miembros' => $miembros,
                'fotos' => $miembros->mapWithKeys(fn (MiembroJunta $m) => [$m->id => $almacenamiento->enLinea($m->foto)])->all(),
            ], "junta-directiva-fotos-{$anio->anio_inicio}");
        }

        return $exportador->pdfEnLinea('pdf.junta', ['anio' => $anio, 'miembros' => $miembros], "junta-directiva-{$anio->anio_inicio}");
    }

    public function foto(int $id, AlmacenamientoService $almacenamiento): StreamedResponse
    {
        $ruta = $this->junta->rutaFoto($this->junta->obtener($id));
        abort_if($ruta === null, 404);

        return $almacenamiento->respuesta($ruta, 'private, max-age=86400');
    }

    public function create(Request $request): View
    {
        $miembro = new MiembroJunta([
            'anio_cofrade_id' => $this->anios->obtener($request->integer('anio_cofrade_id') ?: null)->id,
            'cargo_id' => $request->integer('cargo_id') ?: null,
        ]);

        return $this->formulario($miembro);
    }

    public function store(MiembroJuntaRequest $request): RedirectResponse
    {
        $miembro = $this->junta->crear($request->safe()->except(['foto', 'quitar_foto']), $request->file('foto'));

        return redirect()->route('junta.index', ['anio_cofrade_id' => $miembro->anio_cofrade_id])->with('ok', 'Miembro añadido a la junta.');
    }

    public function edit(int $id): View
    {
        return $this->formulario($this->junta->obtener($id));
    }

    public function update(MiembroJuntaRequest $request, int $id): RedirectResponse
    {
        $miembro = $this->junta->actualizar(
            $this->junta->obtener($id),
            $request->safe()->except(['foto', 'quitar_foto']),
            $request->file('foto'),
            $request->boolean('quitar_foto'),
        );

        return redirect()->route('junta.index', ['anio_cofrade_id' => $miembro->anio_cofrade_id])->with('ok', 'Miembro actualizado.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $miembro = $this->junta->obtener($id);
        $anioId = $miembro->anio_cofrade_id;
        $this->junta->eliminar($miembro);

        return redirect()->route('junta.index', ['anio_cofrade_id' => $anioId])->with('ok', 'Miembro eliminado de la junta.');
    }

    private function formulario(MiembroJunta $miembro): View
    {
        return view('junta.formulario', [
            'miembro' => $miembro,
            'anios' => $this->selectores->anios(),
            'cargos' => $this->selectores->cargos(),
        ]);
    }
}
