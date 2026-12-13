<?php

namespace App\Services;

use App\DAO\Contracts\EnserDaoInterface;
use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\EventoDaoInterface;
use App\DAO\Contracts\NoticiaDaoInterface;
use App\DAO\Contracts\TitularDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\Enser;
use App\Models\Estacion;
use App\Models\Evento;
use App\Models\Noticia;
use App\Models\Titular;
use App\Support\TipoImagen;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as ColeccionBase;
use Illuminate\Support\Str;

/**
 * @phpstan-type Acto array{titulo: string, tipo: string, inicio: Carbon, fin: ?Carbon, todo_el_dia: bool, lugar: ?string, descripcion: ?string}
 */
class ContenidoWebService
{
    public const CARPETA_NOTICIAS = 'web/noticias';

    public const CARPETA_TITULARES = 'web/titulares';

    public const MAXIMO_GALERIA = 30;

    public function __construct(
        private readonly NoticiaDaoInterface $noticias,
        private readonly TitularDaoInterface $titulares,
        private readonly EnserDaoInterface $enseres,
        private readonly EventoDaoInterface $eventos,
        private readonly EstacionDaoInterface $estaciones,
        private readonly AnioCofradeService $anios,
        private readonly AlmacenamientoService $almacenamiento,
    ) {}

    /** @return Collection<int, Noticia> */
    public function ultimasNoticias(int $limite = 3): Collection
    {
        return $this->noticias->ultimasPublicadas($limite);
    }

    /** @return LengthAwarePaginator<int, Noticia> */
    public function noticiasPublicadas(int $porPagina = 9): LengthAwarePaginator
    {
        return $this->noticias->paginarPublicadas($porPagina);
    }

    /** @return Collection<int, Noticia> */
    public function noticiasParaMapaWeb(): Collection
    {
        return $this->noticias->todasPublicadas();
    }

    public function noticiaPublicada(string $slug): Noticia
    {
        return $this->noticias->publicadaPorSlug($slug) ?? abort(404);
    }

    /** @return LengthAwarePaginator<int, Noticia> */
    public function todasLasNoticias(): LengthAwarePaginator
    {
        return $this->noticias->paginarTodas((int) config('resucitado.por_pagina', 25));
    }

    public function noticia(int $id): Noticia
    {
        return $this->noticias->obtenerPorId($id);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<UploadedFile>  $galeria
     */
    public function crearNoticia(array $datos, ?UploadedFile $imagen, array $galeria = []): Noticia
    {
        $datos = $this->prepararNoticia($datos, null);
        if ($imagen !== null) {
            $datos['imagen'] = $this->almacenamiento->guardar($imagen, self::CARPETA_NOTICIAS, TipoImagen::Foto);
        }

        try {
            $noticia = $this->noticias->crear($datos);
        } catch (\Throwable $e) {
            $this->almacenamiento->borrar($datos['imagen'] ?? null);
            throw $e;
        }

        $this->anadirGaleria($noticia, $galeria);

        return $noticia;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<UploadedFile>  $galeria
     * @param  list<int>  $quitarGaleria
     */
    public function actualizarNoticia(Noticia $noticia, array $datos, ?UploadedFile $imagen, bool $quitarImagen, array $galeria = [], array $quitarGaleria = []): Noticia
    {
        $datos = $this->prepararNoticia($datos, $noticia);
        $noticia = $this->conImagen($noticia, $datos, $imagen, $quitarImagen, self::CARPETA_NOTICIAS, fn (array $d) => $this->noticias->actualizar($noticia, $d));

        foreach ($this->noticias->quitarImagenes($noticia, $quitarGaleria) as $ruta) {
            $this->almacenamiento->borrar($ruta);
        }
        $this->anadirGaleria($noticia, $galeria);

        return $noticia;
    }

    public function eliminarNoticia(Noticia $noticia): void
    {
        $rutas = [$noticia->imagen, ...$noticia->imagenes->pluck('ruta')->all()];
        $this->noticias->eliminar($noticia);
        foreach ($rutas as $ruta) {
            $this->almacenamiento->borrar($ruta);
        }
    }

    public function imagenNoticiaPublicada(int $id): string
    {
        return $this->rutaExistente($this->noticias->publicadaPorId($id)?->imagen);
    }

    public function imagenNoticia(int $id): string
    {
        return $this->rutaExistente($this->noticias->obtenerPorId($id)->imagen);
    }

    public function imagenGaleriaPublicada(int $noticiaId, int $imagenId): string
    {
        abort_if($this->noticias->publicadaPorId($noticiaId) === null, 404);

        return $this->imagenGaleria($noticiaId, $imagenId);
    }

    public function imagenGaleria(int $noticiaId, int $imagenId): string
    {
        return $this->rutaExistente($this->noticias->imagenDe($noticiaId, $imagenId)?->ruta);
    }

    /** @param list<UploadedFile> $galeria */
    private function anadirGaleria(Noticia $noticia, array $galeria): void
    {
        if ($galeria === []) {
            return;
        }

        if ($noticia->imagenes()->count() + count($galeria) > self::MAXIMO_GALERIA) {
            throw new ReglaNegocioException('Una noticia puede tener como mucho '.self::MAXIMO_GALERIA.' fotos en la galería.');
        }

        $rutas = [];
        try {
            foreach ($galeria as $foto) {
                $rutas[] = $this->almacenamiento->guardar($foto, self::CARPETA_NOTICIAS.'/'.$noticia->id, TipoImagen::Foto);
            }
            $this->noticias->anadirImagenes($noticia, $rutas);
        } catch (\Throwable $e) {
            foreach ($rutas as $ruta) {
                $this->almacenamiento->borrar($ruta);
            }
            throw $e;
        }
    }

    /** @return Collection<int, Titular> */
    public function titulares(): Collection
    {
        return $this->titulares->todos();
    }

    public function titular(int $id): Titular
    {
        return $this->titulares->obtenerPorId($id);
    }

    /** @param array<string, mixed> $datos */
    public function crearTitular(array $datos, ?UploadedFile $imagen): Titular
    {
        unset($datos['imagen'], $datos['quitar_imagen']);
        if ($imagen !== null) {
            $datos['imagen'] = $this->almacenamiento->guardar($imagen, self::CARPETA_TITULARES, TipoImagen::Foto);
        }

        try {
            return $this->titulares->crear($datos);
        } catch (\Throwable $e) {
            $this->almacenamiento->borrar($datos['imagen'] ?? null);
            throw $e;
        }
    }

    /** @param array<string, mixed> $datos */
    public function actualizarTitular(Titular $titular, array $datos, ?UploadedFile $imagen, bool $quitarImagen): Titular
    {
        unset($datos['imagen'], $datos['quitar_imagen']);

        return $this->conImagen($titular, $datos, $imagen, $quitarImagen, self::CARPETA_TITULARES, fn (array $d) => $this->titulares->actualizar($titular, $d));
    }

    public function eliminarTitular(Titular $titular): void
    {
        $imagen = $titular->imagen;
        $this->titulares->eliminar($titular);
        $this->almacenamiento->borrar($imagen);
    }

    public function imagenTitular(int $id): string
    {
        return $this->rutaExistente($this->titulares->obtenerPorId($id)->imagen);
    }

    /** @return Collection<int, Enser> */
    public function patrimonio(): Collection
    {
        return $this->enseres->visiblesEnWeb();
    }

    public function estacionActual(): ?Estacion
    {
        return $this->estaciones->deAnio($this->anios->actual());
    }

    /** @return ColeccionBase<int, ColeccionBase<int, Noticia>> */
    public function galeriaPorAnio(): ColeccionBase
    {
        return $this->noticias->publicadasConFotos()->toBase()
            ->groupBy(fn (Noticia $n) => (int) $n->publicada_en?->year)
            ->sortKeysDesc();
    }

    public function fotoPatrimonio(int $id): string
    {
        $enser = $this->enseres->obtenerPorId($id);
        abort_unless($enser->visible_web && $enser->estado !== 'baja', 404);

        return $this->rutaExistente($enser->foto);
    }

    /** @return ColeccionBase<int, Acto> */
    public function proximosActos(int $limite = 6): ColeccionBase
    {
        $hoy = Carbon::today();
        $actos = $this->eventos->publicosDesde($hoy, $limite)->toBase()->map(fn (Evento $e) => [
            'titulo' => $e->titulo,
            'tipo' => Evento::TIPOS[$e->tipo] ?? $e->tipo,
            'inicio' => $e->inicio,
            'fin' => $e->fin,
            'todo_el_dia' => $e->todo_el_dia,
            'lugar' => $e->lugar,
            'descripcion' => $e->descripcion,
        ]);

        $estacion = $this->estaciones->deAnio($this->anios->actual());
        if ($estacion?->fecha !== null && $estacion->fecha->gte($hoy)) {
            $hora = $estacion->hora('hora_salida');
            $actos->push([
                'titulo' => 'Estación de penitencia',
                'tipo' => Evento::TIPOS['procesion'],
                'inicio' => $hora ? $estacion->fecha->copy()->setTimeFromTimeString($hora) : $estacion->fecha->copy(),
                'fin' => null,
                'todo_el_dia' => $hora === null,
                'lugar' => null,
                'descripcion' => null,
            ]);
        }

        return $actos->sortBy(fn (array $a) => $a['inicio']->timestamp)->take($limite)->values();
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function prepararNoticia(array $datos, ?Noticia $noticia): array
    {
        unset($datos['imagen'], $datos['quitar_imagen']);

        $datos['publicada'] = (bool) ($datos['publicada'] ?? false);
        $datos['destacada'] = (bool) ($datos['destacada'] ?? false);
        $datos['publicada_en'] = empty($datos['publicada_en'])
            ? ($datos['publicada'] ? ($noticia?->publicada_en ?? now()) : null)
            : Carbon::parse((string) $datos['publicada_en']);

        if ($noticia === null || $noticia->titulo !== $datos['titulo']) {
            $datos['slug'] = $this->slugUnico((string) $datos['titulo'], $noticia?->id);
        }

        return $datos;
    }

    private function slugUnico(string $titulo, ?int $exceptoId): string
    {
        $base = Str::limit(Str::slug($titulo), 150, '') ?: 'noticia';
        $slug = $base;
        for ($i = 2; $this->noticias->existeSlug($slug, $exceptoId); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /**
     * @template T of Noticia|Titular
     *
     * @param  T  $modelo
     * @param  array<string, mixed>  $datos
     * @param  callable(array<string, mixed>): T  $guardar
     * @return T
     */
    private function conImagen(Noticia|Titular $modelo, array $datos, ?UploadedFile $imagen, bool $quitar, string $carpeta, callable $guardar): Noticia|Titular
    {
        $anterior = $modelo->imagen;
        if ($imagen !== null) {
            $datos['imagen'] = $this->almacenamiento->guardar($imagen, $carpeta, TipoImagen::Foto);
        } elseif ($quitar) {
            $datos['imagen'] = null;
        }

        $guardado = $guardar($datos);

        if (array_key_exists('imagen', $datos) && $anterior !== $datos['imagen']) {
            $this->almacenamiento->borrar($anterior);
        }

        return $guardado;
    }

    private function rutaExistente(?string $ruta): string
    {
        abort_unless($this->almacenamiento->existe($ruta), 404);

        return (string) $ruta;
    }
}
