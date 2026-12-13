<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudAltaRequest;
use App\Models\Enser;
use App\Services\AgendaService;
use App\Services\AjusteService;
use App\Services\AlmacenamientoService;
use App\Services\ContenidoWebService;
use App\Services\SolicitudAltaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebController extends Controller
{
    private const CACHE_IMAGEN = 'public, max-age=86400';

    public function __construct(
        private readonly ContenidoWebService $contenido,
        private readonly AjusteService $ajustes,
    ) {}

    public function inicio(): View
    {
        return view('web.inicio', [
            'noticias' => $this->contenido->ultimasNoticias(3),
            'actos' => $this->contenido->proximosActos(4),
            'titulares' => $this->contenido->titulares(),
            'textos' => $this->ajustes->textosWeb(),
            'salida' => $this->salidaProcesional(),
        ]);
    }

    public function semanaSanta(): View
    {
        $estacion = $this->contenido->estacionActual();

        return view('web.semana-santa', [
            'estacion' => $estacion,
            'puntos' => $estacion?->puntosItinerario() ?? [],
            'salida' => $this->salidaProcesional(),
        ]);
    }

    public function galeria(): View
    {
        return view('web.galeria', ['anios' => $this->contenido->galeriaPorAnio()]);
    }

    public function colabora(): View
    {
        return view('web.colabora', ['textos' => $this->ajustes->textosWeb()]);
    }

    public function calendario(AgendaService $agenda): Response
    {
        return response($agenda->ics(true), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="actos-hermandad.ics"',
        ]);
    }

    private function salidaProcesional(): ?Carbon
    {
        $estacion = $this->contenido->estacionActual();
        if ($estacion?->fecha === null) {
            return null;
        }

        $hora = $estacion->hora('hora_salida');
        $salida = $hora ? $estacion->fecha->copy()->setTimeFromTimeString($hora) : $estacion->fecha->copy()->startOfDay();

        return $salida->copy()->endOfDay()->isPast() ? null : $salida;
    }

    public function hermandad(): View
    {
        return view('web.hermandad', ['textos' => $this->ajustes->textosWeb()]);
    }

    public function titulares(): View
    {
        return view('web.titulares', ['titulares' => $this->contenido->titulares()]);
    }

    public function patrimonio(): View
    {
        return view('web.patrimonio', ['enseres' => $this->contenido->patrimonio()->groupBy(fn (Enser $e) => $e->categoria ?: 'Otros')]);
    }

    public function actos(): View
    {
        return view('web.actos', ['actos' => $this->contenido->proximosActos(30)]);
    }

    public function noticias(): View
    {
        return view('web.noticias', ['noticias' => $this->contenido->noticiasPublicadas()]);
    }

    public function noticia(string $slug): View
    {
        return view('web.noticia', ['noticia' => $this->contenido->noticiaPublicada($slug)]);
    }

    public function imagenNoticia(int $id, AlmacenamientoService $almacenamiento): StreamedResponse
    {
        return $almacenamiento->respuesta($this->contenido->imagenNoticiaPublicada($id), self::CACHE_IMAGEN);
    }

    public function imagenTitular(int $id, AlmacenamientoService $almacenamiento): StreamedResponse
    {
        return $almacenamiento->respuesta($this->contenido->imagenTitular($id), self::CACHE_IMAGEN);
    }

    public function imagenPatrimonio(int $id, AlmacenamientoService $almacenamiento): StreamedResponse
    {
        return $almacenamiento->respuesta($this->contenido->fotoPatrimonio($id), self::CACHE_IMAGEN);
    }

    public function imagenGaleria(int $id, int $imagenId, AlmacenamientoService $almacenamiento): StreamedResponse
    {
        return $almacenamiento->respuesta($this->contenido->imagenGaleriaPublicada($id, $imagenId), self::CACHE_IMAGEN);
    }

    public function privacidad(): View
    {
        return $this->legal('Política de privacidad', 'web_privacidad', 'web.partials.privacidad-modelo');
    }

    public function mapaWeb(): Response
    {
        $paginas = ['web.inicio' => 'weekly', 'web.hermandad' => 'monthly', 'web.titulares' => 'monthly', 'web.patrimonio' => 'monthly', 'web.actos' => 'weekly', 'web.semana-santa' => 'weekly', 'web.galeria' => 'monthly', 'web.colabora' => 'yearly', 'web.noticias' => 'weekly', 'web.alta' => 'yearly'];

        return response()
            ->view('web.sitemap', ['paginas' => $paginas, 'noticias' => $this->contenido->noticiasParaMapaWeb()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lineas = ['User-agent: *', 'Disallow: /gestion', 'Disallow: /portal', 'Disallow: /login', '', 'Sitemap: '.route('web.sitemap')];

        return response(implode("\n", $lineas)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function avisoLegal(): View
    {
        return $this->legal('Aviso legal', 'web_aviso_legal', 'web.partials.aviso-legal-modelo');
    }

    private function legal(string $titulo, string $clave, string $modelo): View
    {
        $textos = $this->ajustes->textosWeb();

        return view('web.legal', ['titulo' => $titulo, 'texto' => $textos[$clave], 'modelo' => $modelo, 'textos' => $textos]);
    }

    public function alta(): View
    {
        return view('web.alta', ['provincia' => 'Jaén', 'localidad' => config('resucitado.localidad')]);
    }

    public function enviarAlta(SolicitudAltaRequest $request, SolicitudAltaService $altas): RedirectResponse
    {
        if ($request->filled('web')) {
            return redirect()->route('web.alta.enviada');
        }

        $altas->registrar($request->safe()->except(['web', 'acepto_privacidad']), $request->ip());

        return redirect()->route('web.alta.enviada');
    }

    public function altaEnviada(): View
    {
        return view('web.alta-enviada');
    }
}
