<?php

namespace App\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DTO\Etiqueta;
use App\DTO\FiltroHermanos;
use App\Models\Hermano;
use App\Support\Domicilio;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class EtiquetaService
{
    public const MODOS = [
        'hermano' => 'Una etiqueta por hermano',
        'familia' => 'Una etiqueta por domicilio (cabeza de familia)',
    ];

    public function __construct(private readonly HermanoDaoInterface $hermanos) {}

    /** @return Collection<int, Etiqueta> */
    public function generar(FiltroHermanos $filtro, string $modo = 'hermano', bool $conNumero = false): Collection
    {
        $hermanos = $this->hermanos->listar($filtro)->toBase();

        if ($modo === 'familia') {
            return $hermanos
                ->groupBy(fn (Hermano $h) => Domicilio::clave($h->domicilio, $h->codigo_postal, $h->localidad))
                ->map(function (Collection $miembros) {
                    /** @var Hermano $primero */
                    $primero = $miembros->first();

                    return $this->etiqueta($primero, $primero->cabeza_familia ?: $primero->nombre_completo);
                })
                ->sortBy(fn (Etiqueta $e) => Str::lower($e->lineas[0]))
                ->values();
        }

        return $hermanos
            ->map(fn (Hermano $h) => $this->etiqueta($h, ($conNumero ? "{$h->numero} · " : '').$h->nombre_completo))
            ->values();
    }

    /**
     * @param  Collection<int, Etiqueta>  $etiquetas
     * @return list<list<list<Etiqueta|null>>>
     */
    public function paginar(Collection $etiquetas, int $columnas, int $filas, int $saltar = 0): array
    {
        $celdas = array_merge(array_fill(0, max(0, $saltar), null), $etiquetas->all());
        $paginas = [];

        foreach (array_chunk($celdas, max(1, $columnas * $filas)) as $pagina) {
            $paginas[] = array_map(
                fn (array $fila) => array_pad($fila, $columnas, null),
                array_chunk($pagina, max(1, $columnas)),
            );
        }

        return $paginas;
    }

    public function deHermano(Hermano $hermano): Etiqueta
    {
        return $this->etiqueta($hermano, $hermano->nombre_completo);
    }

    private function etiqueta(Hermano $hermano, string $nombre): Etiqueta
    {
        return new Etiqueta(array_values(array_filter([
            $nombre,
            $hermano->domicilio,
            trim("{$hermano->codigo_postal} {$hermano->localidad}"),
            $hermano->provincia !== $hermano->localidad ? $hermano->provincia : null,
        ], fn ($linea) => $linea !== null && $linea !== '')));
    }
}
