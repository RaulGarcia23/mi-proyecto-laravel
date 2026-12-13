<?php

namespace App\Services;

use App\DAO\Contracts\ActividadDaoInterface;
use App\DAO\Contracts\CausaBajaDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DTO\FiltroHermanos;
use App\Exceptions\ReglaNegocioException;
use App\Models\Hermano;
use App\Support\Dni;
use App\Support\Domicilio;
use App\Support\Iban;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class HermanoService
{
    public const FALTAS = [
        'dni' => 'Sin DNI (14 años o más)',
        'nacimiento' => 'Sin fecha de nacimiento',
        'telefono' => 'Sin teléfono',
        'email' => 'Sin correo electrónico',
        'domicilio' => 'Sin domicilio',
        'codigo_postal' => 'Sin código postal',
    ];

    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly CausaBajaDaoInterface $causasBaja,
        private readonly ActividadDaoInterface $actividad,
    ) {}

    /** @return LengthAwarePaginator<int, Hermano> */
    public function paginar(FiltroHermanos $filtro): LengthAwarePaginator
    {
        return $this->hermanos->paginar($filtro, (int) config('resucitado.por_pagina', 25));
    }

    /** @return Collection<int, Hermano> */
    public function listar(FiltroHermanos $filtro): Collection
    {
        return $this->hermanos->listar($filtro);
    }

    public function obtener(int $id): Hermano
    {
        return $this->hermanos->obtenerPorId($id);
    }

    public function obtenerFicha(int $id): Hermano
    {
        return $this->hermanos->obtenerConDetalle($id);
    }

    /** @return Collection<int, Hermano> */
    public function fichasPorNumero(int $desde, int $hasta, bool $incluirBajas): Collection
    {
        $hermanos = $this->hermanos->listar(new FiltroHermanos(
            estado: $incluirBajas ? 'todos' : 'activos',
            orden: 'numerico',
            numeroDesde: $desde,
            numeroHasta: $hasta,
        ));

        if ($hermanos->isEmpty()) {
            throw new ReglaNegocioException("No hay hermanos con número entre {$desde} y {$hasta}.");
        }

        return $hermanos;
    }

    public function buscarPorNumero(int $numero): ?Hermano
    {
        return $this->hermanos->buscarPorNumero($numero);
    }

    public function siguienteNumero(): int
    {
        return $this->hermanos->siguienteNumero();
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Hermano
    {
        return DB::transaction(function () use ($datos) {
            $datos = $this->normalizar($datos);
            $datos['numero'] = empty($datos['numero']) ? $this->hermanos->siguienteNumero() : (int) $datos['numero'];

            if ($this->hermanos->existeNumero($datos['numero'])) {
                throw new ReglaNegocioException("Ya existe un hermano con el número {$datos['numero']}.");
            }

            return $this->hermanos->crear($datos);
        });
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Hermano $hermano, array $datos): Hermano
    {
        $datos = $this->normalizar($datos);

        if (isset($datos['numero']) && $this->hermanos->existeNumero((int) $datos['numero'], $hermano->id)) {
            throw new ReglaNegocioException("Ya existe un hermano con el número {$datos['numero']}.");
        }

        return $this->hermanos->actualizar($hermano, $datos);
    }

    public function darDeBaja(Hermano $hermano, Carbon $fecha, int $causaBajaId): Hermano
    {
        if ($hermano->baja) {
            throw new ReglaNegocioException('El hermano ya está de baja.');
        }

        $causa = $this->causasBaja->obtenerPorId($causaBajaId);

        return $this->hermanos->cambiarEstadoBaja($hermano, true, $fecha, $causa->id);
    }

    public function reactivar(Hermano $hermano): Hermano
    {
        if (! $hermano->baja) {
            throw new ReglaNegocioException('El hermano no está de baja.');
        }

        return $this->hermanos->cambiarEstadoBaja($hermano, false, null, null);
    }

    /** @return Collection<int, Activity> */
    public function historial(Hermano $hermano): Collection
    {
        return $this->actividad->deSujeto($hermano);
    }

    /** @return array<int, string> */
    public function cabezasDeFamilia(): array
    {
        return $this->hermanos->cabezasDeFamilia();
    }

    /** @return array{filas: list<array{hermano: Hermano, faltas: list<string>}>, contadores: array<string, int>} */
    public function incompletas(?string $falta = null): array
    {
        $filas = [];
        $contadores = array_fill_keys(array_keys(self::FALTAS), 0);

        foreach ($this->hermanos->listar(new FiltroHermanos(orden: 'numerico')) as $hermano) {
            $faltas = array_keys(array_filter([
                'dni' => blank($hermano->dni) && ($hermano->edad === null || $hermano->edad >= 14),
                'nacimiento' => $hermano->fecha_nacimiento === null,
                'telefono' => blank($hermano->telefono) && blank($hermano->telefono_fijo),
                'email' => blank($hermano->email),
                'domicilio' => trim((string) $hermano->domicilio, " \t-—") === '',
                'codigo_postal' => blank($hermano->codigo_postal),
            ]));
            foreach ($faltas as $clave) {
                $contadores[$clave]++;
            }
            if ($faltas !== [] && ($falta === null || in_array($falta, $faltas, true))) {
                $filas[] = ['hermano' => $hermano, 'faltas' => $faltas];
            }
        }

        return ['filas' => $filas, 'contadores' => $contadores];
    }

    public function antiguedad(Hermano $hermano, ?Carbon $fecha = null): int
    {
        $fecha ??= Carbon::today();
        $alta = $hermano->fecha_alta ?? $hermano->anioAlta->fechaInicio();

        return (int) $alta->diffInYears($fecha, true);
    }

    /** @return Collection<int, Hermano> */
    public function familiaDe(?int $hermanoId): Collection
    {
        $hermano = $hermanoId === null ? null : $this->hermanos->buscarPorId($hermanoId);
        if ($hermano === null) {
            return new Collection;
        }

        if (trim((string) $hermano->domicilio, " \t-—") === '') {
            return new Collection([$hermano]);
        }

        $clave = Domicilio::clave($hermano->domicilio, $hermano->codigo_postal, $hermano->localidad);
        $familia = $this->hermanos->listar(new FiltroHermanos(orden: 'numerico'))
            ->filter(fn (Hermano $h) => $h->id !== $hermano->id && Domicilio::clave($h->domicilio, $h->codigo_postal, $h->localidad) === $clave);

        return (new Collection([$hermano]))->merge($familia->values());
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function normalizar(array $datos): array
    {
        foreach (['dni', 'titular_dni'] as $campo) {
            if (array_key_exists($campo, $datos)) {
                $datos[$campo] = Dni::normalizar($datos[$campo]);
            }
        }

        if (array_key_exists('iban', $datos)) {
            $datos['iban'] = Iban::normalizar($datos['iban']);
            if ($datos['iban'] !== null && array_key_exists('fecha_mandato', $datos) && empty($datos['fecha_mandato'])) {
                $datos['fecha_mandato'] = Carbon::today();
            }
        }

        if (array_key_exists('bic', $datos) && $datos['bic'] !== null) {
            $datos['bic'] = strtoupper(trim((string) $datos['bic'])) ?: null;
        }

        if (array_key_exists('costalero', $datos)) {
            $datos['costalero'] = (bool) $datos['costalero'];
            if (! $datos['costalero']) {
                $datos['trono_id'] = null;
                $datos['trabajadera'] = null;
                $datos['puesto_costalero'] = null;
            }
        }

        return $datos;
    }
}
