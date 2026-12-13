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
        'familia_nombres' => 'Una etiqueta por domicilio con el nombre de todos los que viven en él',
        'familia_sin_nombre' => 'Una etiqueta por domicilio, solo con la dirección (sin nombre)',
    ];

    public function __construct(private readonly HermanoDaoInterface $hermanos) {}

    /** @return Collection<int, Etiqueta> */
    public function generar(FiltroHermanos $filtro, string $modo = 'hermano', bool $conNumero = false): Collection
    {
        $hermanos = $this->hermanos->listar($filtro)->toBase();
        $nombre = fn (Hermano $h): string => ($conNumero ? "{$h->numero} · " : '').$h->nombre_completo;

        if (str_starts_with($modo, 'familia')) {
            return $hermanos
                ->groupBy(fn (Hermano $h) => Domicilio::clave($h->domicilio, $h->codigo_postal, $h->localidad))
                ->map(function (Collection $miembros) use ($modo, $nombre) {
                    /** @var Hermano $primero */
                    $primero = $miembros->first();

                    return $this->etiqueta($primero, match ($modo) {
                        'familia_sin_nombre' => [],
                        'familia_nombres' => $miembros->map($nombre)->values()->all(),
                        default => [$primero->cabeza_familia ?: $primero->nombre_completo],
                    });
                })
                ->sortBy(fn (Etiqueta $e) => Str::lower($e->lineas[0] ?? ''))
                ->values();
        }

        return $hermanos
            ->map(fn (Hermano $h) => $this->etiqueta($h, [$nombre($h)]))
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
        return $this->etiqueta($hermano, [$hermano->nombre_completo]);
    }

    /** @param list<string> $nombres */
    private function etiqueta(Hermano $hermano, array $nombres): Etiqueta
    {
        $direccion = array_values(array_filter([
            $hermano->domicilio,
            trim("{$hermano->codigo_postal} {$hermano->localidad}"),
            $hermano->provincia !== $hermano->localidad ? $hermano->provincia : null,
        ], fn ($linea) => $linea !== null && $linea !== ''));

        return new Etiqueta([...$nombres, ...$direccion], count($nombres));
    }
}
