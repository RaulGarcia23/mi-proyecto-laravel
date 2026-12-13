<?php

namespace App\DAO\Contracts;

use App\Models\Noticia;
use App\Models\NoticiaImagen;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<Noticia>
 */
interface NoticiaDaoInterface extends DaoInterface
{
    /** @return LengthAwarePaginator<int, Noticia> */
    public function paginarTodas(int $porPagina): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, Noticia> */
    public function paginarPublicadas(int $porPagina): LengthAwarePaginator;

    /** @return Collection<int, Noticia> */
    public function ultimasPublicadas(int $limite): Collection;

    /** @return Collection<int, Noticia> */
    public function todasPublicadas(): Collection;

    /** @return Collection<int, Noticia> */
    public function publicadasConFotos(): Collection;

    public function publicadaPorSlug(string $slug): ?Noticia;

    public function publicadaPorId(int $id): ?Noticia;

    public function existeSlug(string $slug, ?int $exceptoId = null): bool;

    /** @param list<string> $rutas */
    public function anadirImagenes(Noticia $noticia, array $rutas): void;

    /**
     * @param  list<int>  $ids
     * @return list<string>
     */
    public function quitarImagenes(Noticia $noticia, array $ids): array;

    public function imagenDe(int $noticiaId, int $imagenId): ?NoticiaImagen;
}
