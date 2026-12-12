<?php

namespace App\Services;

use App\DAO\Contracts\DuplicadoDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\DuplicadoDescartado;
use App\Models\Hermano;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DuplicadoService
{
    public const NIVELES = [
        'seguro' => ['Casi seguro', 'danger'],
        'probable' => ['Probable', 'warning'],
        'posible' => ['Posible', 'secondary'],
    ];

    private const MAX_GRUPO = 6;

    public function __construct(
        private readonly DuplicadoDaoInterface $duplicados,
        private readonly HermanoDaoInterface $hermanos,
    ) {}

    /** @return list<array{a: Hermano, b: Hermano, motivo: string, nivel: string}> */
    public function buscar(): array
    {
        $hermanos = $this->duplicados->candidatos();
        $omitir = array_flip($this->duplicados->descartados());
        $criterios = [
            [fn (Hermano $h) => $h->dni ? 'dni:'.$h->dni : null, 'Mismo DNI', 'seguro'],
            [fn (Hermano $h) => $h->fecha_nacimiento ? $this->clave($h).'|'.$h->fecha_nacimiento->toDateString() : null, 'Mismo nombre y fecha de nacimiento', 'seguro'],
            [fn (Hermano $h) => $h->email ? 'email:'.mb_strtolower(trim($h->email)).'|'.$this->clave($h, false) : null, 'Mismo email, nombre y primer apellido', 'probable'],
            [fn (Hermano $h) => $this->clave($h), 'Mismo nombre y apellidos', 'posible'],
        ];

        $parejas = [];
        foreach ($criterios as [$clave, $motivo, $nivel]) {
            foreach ($this->parejas($hermanos, $clave) as $llave => [$a, $b]) {
                if (! isset($omitir[$llave])) {
                    if ($motivo === 'Mismo DNI' && $this->clave($a, false) !== $this->clave($b, false)) {
                        $parejas[] = ['a' => $a, 'b' => $b, 'motivo' => 'Mismo DNI pero distinto nombre (¿DNI mal copiado?)', 'nivel' => 'probable'];
                    } else {
                        $parejas[] = ['a' => $a, 'b' => $b, 'motivo' => $motivo, 'nivel' => $nivel];
                    }
                    $omitir[$llave] = true;
                }
            }
        }

        $orden = array_flip(array_keys(self::NIVELES));
        usort($parejas, fn (array $x, array $y) => [$orden[$x['nivel']], $x['a']->numero] <=> [$orden[$y['nivel']], $y['a']->numero]);

        return $parejas;
    }

    /**
     * @param  iterable<Hermano>  $hermanos
     * @param  callable(Hermano): ?string  $clave
     * @return array<string, array{0: Hermano, 1: Hermano}>
     */
    private function parejas(iterable $hermanos, callable $clave): array
    {
        $grupos = [];
        foreach ($hermanos as $hermano) {
            $valor = $clave($hermano);
            if ($valor !== null && $valor !== '') {
                $grupos[$valor][] = $hermano;
            }
        }

        $parejas = [];
        foreach ($grupos as $grupo) {
            if (count($grupo) < 2 || count($grupo) > self::MAX_GRUPO) {
                continue;
            }
            foreach ($grupo as $i => $a) {
                foreach (array_slice($grupo, $i + 1) as $b) {
                    $parejas[min($a->id, $b->id).'-'.max($a->id, $b->id)] = $a->numero <= $b->numero ? [$a, $b] : [$b, $a];
                }
            }
        }

        return $parejas;
    }

    public function contarSeguros(): int
    {
        return count(array_filter($this->buscar(), fn (array $p) => $p['nivel'] === 'seguro'));
    }

    /** @return array{a: Hermano, b: Hermano, campos: list<array{campo: string, etiqueta: string, a: ?string, b: ?string, iguales: bool}>, referencias_a: array<string, int>, referencias_b: array<string, int>} */
    public function comparar(int $idA, int $idB): array
    {
        if ($idA === $idB) {
            throw new ReglaNegocioException('Elige dos fichas distintas.');
        }
        $a = $this->hermanos->obtenerConDetalle($idA);
        $b = $this->hermanos->obtenerConDetalle($idB);
        if ($a->anonimizado_en !== null || $b->anonimizado_en !== null) {
            throw new ReglaNegocioException('No se pueden unir fichas anonimizadas.');
        }

        $campos = [];
        foreach (HojaHermanosService::CAMPOS as $campo => [$etiqueta]) {
            $va = $this->texto($a, $campo);
            $vb = $this->texto($b, $campo);
            if ($va === null && $vb === null) {
                continue;
            }
            $campos[] = ['campo' => $campo, 'etiqueta' => $etiqueta, 'a' => $va, 'b' => $vb, 'iguales' => $va === $vb];
        }

        return [
            'a' => $a,
            'b' => $b,
            'campos' => $campos,
            'referencias_a' => $this->duplicados->referencias($a),
            'referencias_b' => $this->duplicados->referencias($b),
        ];
    }

    /**
     * @param  array<string, string>  $elegidos  campo => 'principal'|'secundario'
     * @return array<string, int>
     */
    public function unir(Hermano $principal, Hermano $secundario, array $elegidos): array
    {
        if ($principal->id === $secundario->id) {
            throw new ReglaNegocioException('Elige dos fichas distintas.');
        }
        if ($principal->anonimizado_en !== null || $secundario->anonimizado_en !== null) {
            throw new ReglaNegocioException('No se pueden unir fichas anonimizadas.');
        }

        $datos = [];
        foreach (array_keys(HojaHermanosService::CAMPOS) as $campo) {
            $usarSecundario = ($elegidos[$campo] ?? null) === 'secundario'
                || (! isset($elegidos[$campo]) && $this->vacio($principal->getAttribute($campo)) && ! $this->vacio($secundario->getAttribute($campo)));
            if ($usarSecundario) {
                $datos[$campo] = $secundario->getAttribute($campo);
            }
        }

        $foto = $secundario->only(['numero', 'nombre', 'apellido1', 'apellido2', 'dni', 'fecha_nacimiento', 'domicilio', 'localidad', 'baja', 'fecha_alta', 'anio_alta_id']);

        return DB::transaction(function () use ($principal, $secundario, $datos, $foto) {
            $movidas = $this->duplicados->moverReferencias($principal, $secundario);
            $this->hermanos->eliminar($secundario);
            if ($datos !== []) {
                $this->hermanos->actualizar($principal, $datos);
            }

            activity('hermanos')
                ->performedOn($principal)
                ->withProperties(['ficha_unida' => $foto, 'movidas' => $movidas, 'campos' => array_keys($datos)])
                ->log("Unida con la ficha duplicada nº {$foto['numero']}");

            return $movidas;
        });
    }

    public function descartar(int $idA, int $idB): void
    {
        if ($idA === $idB) {
            throw new ReglaNegocioException('Elige dos fichas distintas.');
        }
        $this->hermanos->obtenerPorId($idA);
        $this->hermanos->obtenerPorId($idB);
        $this->duplicados->descartar($idA, $idB);
    }

    /** @return Collection<int, DuplicadoDescartado> */
    public function descartes(): Collection
    {
        return $this->duplicados->descartes();
    }

    public function quitarDescarte(int $id): void
    {
        $this->duplicados->quitarDescarte($id);
    }

    private function clave(Hermano $hermano, bool $conApellidos = true): string
    {
        $texto = $conApellidos ? "{$hermano->nombre} {$hermano->apellido1} {$hermano->apellido2}" : "{$hermano->nombre} {$hermano->apellido1}";

        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^a-z0-9 ]/', '', Str::lower(Str::ascii($texto)))));
    }

    private function texto(Hermano $hermano, string $campo): ?string
    {
        $valor = $hermano->getAttribute($campo);

        return match (true) {
            $valor === null || $valor === '' => null,
            $valor instanceof \DateTimeInterface => $valor->format('d/m/Y'),
            is_bool($valor) => $valor ? 'Sí' : 'No',
            $campo === 'sexo' => Hermano::SEXOS[$valor] ?? (string) $valor,
            $campo === 'trono_id' => $hermano->trono->nombre ?? (string) $valor,
            $campo === 'entidad_pago_id' => $hermano->entidadPago->descripcion ?? (string) $valor,
            $campo === 'puesto_costalero' => Hermano::PUESTOS_COSTALERO[$valor] ?? (string) $valor,
            is_scalar($valor) => trim((string) $valor) === '' ? null : trim((string) $valor),
            default => null,
        };
    }

    private function vacio(mixed $valor): bool
    {
        return $valor === null || (is_string($valor) && trim($valor) === '');
    }
}
