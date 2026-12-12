<?php

namespace App\Http\Controllers;

use App\Http\Requests\NoticiaRequest;
use App\Models\Noticia;
use App\Services\AlmacenamientoService;
use App\Services\ContenidoWebService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NoticiaController extends Controller
{
    public function __construct(private readonly ContenidoWebService $contenido) {}

    public function index(): View
    {
        return view('contenido.noticias.index', ['noticias' => $this->contenido->todasLasNoticias()]);
    }

    public function create(): View
    {
        return view('contenido.noticias.formulario', ['noticia' => new Noticia(['publicada' => true])]);
    }

    public function store(NoticiaRequest $request): RedirectResponse
    {
        $noticia = $this->contenido->crearNoticia($this->datos($request), $request->file('imagen'), $this->galeria($request));

        return redirect()->route('contenido.noticias.index')->with('ok', "Noticia «{$noticia->titulo}» guardada.");
    }

    public function edit(int $id): View
    {
        return view('contenido.noticias.formulario', ['noticia' => $this->contenido->noticia($id)]);
    }

    public function update(NoticiaRequest $request, int $id): RedirectResponse
    {
        $noticia = $this->contenido->actualizarNoticia(
            $this->contenido->noticia($id),
            $this->datos($request),
            $request->file('imagen'),
            $request->boolean('quitar_imagen'),
            $this->galeria($request),
            array_values(array_map('intval', (array) $request->input('quitar_galeria', []))),
        );

        return redirect()->route('contenido.noticias.index')->with('ok', "Noticia «{$noticia->titulo}» actualizada.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->contenido->eliminarNoticia($this->contenido->noticia($id));

        return redirect()->route('contenido.noticias.index')->with('ok', 'Noticia eliminada.');
    }

    public function imagen(int $id, AlmacenamientoService $almacenamiento): StreamedResponse
    {
        return $almacenamiento->respuesta($this->contenido->imagenNoticia($id), 'private, max-age=3600');
    }

    public function imagenGaleria(int $id, int $imagenId, AlmacenamientoService $almacenamiento): StreamedResponse
    {
        return $almacenamiento->respuesta($this->contenido->imagenGaleria($id, $imagenId), 'private, max-age=3600');
    }

    /** @return array<string, mixed> */
    private function datos(NoticiaRequest $request): array
    {
        return $request->safe()->except(['imagen', 'quitar_imagen', 'galeria', 'quitar_galeria']);
    }

    /** @return list<UploadedFile> */
    private function galeria(NoticiaRequest $request): array
    {
        return array_values(array_filter((array) $request->file('galeria', []), fn ($f) => $f instanceof UploadedFile));
    }
}
