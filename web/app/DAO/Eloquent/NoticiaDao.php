<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\NoticiaDaoInterface;
use App\Models\Noticia;
use App\Models\NoticiaImagen;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<Noticia>
 */
class NoticiaDao extends EloquentDao implements NoticiaDaoInterface
{
    protected function modelo(): string
    {
        return Noticia::class;
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderByDesc('publicada_en')->orderByDesc('id');
    }

    public function paginarTodas(int $porPagina): LengthAwarePaginator
    {
        $consulta = $this->consulta();
        $this->ordenPorDefecto($consulta);

        return $consulta->paginate($porPagina)->withQueryString();
    }

    public function paginarPublicadas(int $porPagina): LengthAwarePaginator
    {
        return $this->publicadas()->paginate($porPagina)->withQueryString();
    }

    public function ultimasPublicadas(int $limite): Collection
    {
        return $this->publicadas()->limit($limite)->get();
    }

    public function todasPublicadas(): Collection
    {
        return $this->publicadas()->get(['id', 'slug', 'publicada_en', 'updated_at']);
    }

    public function publicadasConFotos(): Collection
    {
        return $this->consulta()
            ->with('imagenes')
            ->where('publicada', true)
            ->whereNotNull('publicada_en')
            ->where('publicada_en', '<=', now())
            ->where(fn (Builder $q) => $q->whereNotNull('imagen')->orWhereHas('imagenes'))
            ->orderByDesc('publicada_en')
            ->orderByDesc('id')
            ->get();
    }

    public function publicadaPorSlug(string $slug): ?Noticia
    {
        return $this->publicadas()->with('imagenes')->where('slug', $slug)->first();
    }

    public function publicadaPorId(int $id): ?Noticia
    {
        return $this->publicadas()->whereKey($id)->first();
    }

    public function existeSlug(string $slug, ?int $exceptoId = null): bool
    {
        return $this->consulta()
            ->where('slug', $slug)
            ->when($exceptoId !== null, fn (Builder $q) => $q->whereKeyNot($exceptoId))
            ->exists();
    }

    public function anadirImagenes(Noticia $noticia, array $rutas): void
    {
        $orden = (int) $noticia->imagenes()->max('orden');
        foreach ($rutas as $ruta) {
            $noticia->imagenes()->create(['ruta' => $ruta, 'orden' => ++$orden]);
        }
        $noticia->unsetRelation('imagenes');
    }

    public function quitarImagenes(Noticia $noticia, array $ids): array
    {
        $imagenes = $noticia->imagenes()->whereKey($ids)->get();
        NoticiaImagen::query()->whereKey($imagenes->modelKeys())->delete();
        $noticia->unsetRelation('imagenes');

        return array_values($imagenes->pluck('ruta')->all());
    }

    public function imagenDe(int $noticiaId, int $imagenId): ?NoticiaImagen
    {
        return NoticiaImagen::query()->where('noticia_id', $noticiaId)->whereKey($imagenId)->first();
    }

    /** @return Builder<Noticia> */
    private function publicadas(): Builder
    {
        return $this->consulta()
            ->where('publicada', true)
            ->whereNotNull('publicada_en')
            ->where('publicada_en', '<=', now())
            ->orderByDesc('destacada')
            ->orderByDesc('publicada_en')
            ->orderByDesc('id');
    }
}
