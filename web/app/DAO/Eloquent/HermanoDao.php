<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DTO\FiltroHermanos;
use App\Models\Hermano;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Facades\Activity;

/**
 * @extends EloquentDao<Hermano>
 */
class HermanoDao extends EloquentDao implements HermanoDaoInterface
{
    private const RELACIONES = ['trono', 'anioAlta', 'causaBaja', 'entidadPago'];

    protected function modelo(): string
    {
        return Hermano::class;
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $this->ordenAlfabetico($consulta);
    }

    public function paginar(FiltroHermanos $filtro, int $porPagina): LengthAwarePaginator
    {
        return $this->consultaFiltrada($filtro)->paginate($porPagina)->withQueryString();
    }

    public function listar(FiltroHermanos $filtro): Collection
    {
        return $this->consultaFiltrada($filtro)->get();
    }

    public function buscarRapido(string $texto, int $limite): Collection
    {
        return $this->consultaFiltrada(new FiltroHermanos(texto: $texto, estado: 'todos'))
            ->limit($limite)
            ->get();
    }

    public function buscarPorNumero(int $numero): ?Hermano
    {
        return $this->consulta()->where('numero', $numero)->first();
    }

    public function obtenerConDetalle(int $id): Hermano
    {
        return $this->consulta()
            ->with([...self::RELACIONES, 'cargosJunta.cargo', 'cargosJunta.anioCofrade'])
            ->findOrFail($id);
    }

    public function existeNumero(int $numero, ?int $exceptoId = null): bool
    {
        return $this->consulta()
            ->where('numero', $numero)
            ->when($exceptoId !== null, fn (Builder $q) => $q->whereKeyNot($exceptoId))
            ->exists();
    }

    public function siguienteNumero(): int
    {
        return ((int) $this->consulta()->max('numero')) + 1;
    }

    public function cambiarEstadoBaja(Hermano $hermano, bool $baja, ?Carbon $fecha, ?int $causaBajaId): Hermano
    {
        $hermano->forceFill([
            'baja' => $baja,
            'fecha_baja' => $baja ? $fecha : null,
            'causa_baja_id' => $baja ? $causaBajaId : null,
        ])->save();

        return $hermano;
    }

    public function contadores(): array
    {
        $fila = $this->consulta()
            ->toBase()
            ->selectRaw('SUM(CASE WHEN baja = 0 THEN 1 ELSE 0 END) AS activos')
            ->selectRaw('SUM(CASE WHEN baja = 1 THEN 1 ELSE 0 END) AS bajas')
            ->selectRaw('SUM(CASE WHEN baja = 0 AND costalero = 1 THEN 1 ELSE 0 END) AS costaleros')
            ->selectRaw("SUM(CASE WHEN baja = 0 AND sexo = 'H' THEN 1 ELSE 0 END) AS hombres")
            ->selectRaw("SUM(CASE WHEN baja = 0 AND sexo = 'M' THEN 1 ELSE 0 END) AS mujeres")
            ->first();

        return [
            'activos' => (int) ($fila->activos ?? 0),
            'bajas' => (int) ($fila->bajas ?? 0),
            'costaleros' => (int) ($fila->costaleros ?? 0),
            'hombres' => (int) ($fila->hombres ?? 0),
            'mujeres' => (int) ($fila->mujeres ?? 0),
        ];
    }

    public function altasPorAnio(): array
    {
        return $this->consulta()
            ->toBase()
            ->selectRaw('anio_alta_id, COUNT(*) AS total')
            ->groupBy('anio_alta_id')
            ->pluck('total', 'anio_alta_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    public function fechasNacimientoActivos(): array
    {
        return $this->consulta()
            ->where('baja', false)
            ->whereNotNull('fecha_nacimiento')
            ->pluck('fecha_nacimiento')
            ->map(fn ($fecha) => Carbon::parse($fecha))
            ->values()
            ->all();
    }

    public function cabezasDeFamilia(): array
    {
        return $this->consulta()
            ->whereNotNull('cabeza_familia')
            ->where('cabeza_familia', '!=', '')
            ->distinct()
            ->orderBy('cabeza_familia')
            ->pluck('cabeza_familia')
            ->all();
    }

    public function activosNacidosEntre(Carbon $desde, Carbon $hasta): Collection
    {
        return $this->consulta()
            ->with(self::RELACIONES)
            ->where('baja', false)
            ->whereDate('fecha_nacimiento', '>=', $desde->toDateString())
            ->whereDate('fecha_nacimiento', '<=', $hasta->toDateString())
            ->orderBy('fecha_nacimiento')
            ->get();
    }

    public function activosPorEmail(string $email): Collection
    {
        return $this->consulta()
            ->whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower(trim($email))])
            ->where('baja', false)
            ->whereNull('anonimizado_en')
            ->with('anioAlta')
            ->orderBy('numero')
            ->get();
    }

    public function anonimizar(Hermano $hermano): void
    {
        $hermano->forceFill([
            'nombre' => 'Anonimizado',
            'apellido1' => 'Hermano '.$hermano->numero,
            'apellido2' => null,
            'dni' => null,
            'fecha_nacimiento' => null,
            'email' => null,
            'telefono' => null,
            'telefono_fijo' => null,
            'bautismo_parroquia' => null,
            'bautismo_fecha' => null,
            'bautismo_libro' => null,
            'bautismo_folio' => null,
            'bautismo_numero' => null,
            'domicilio' => '—',
            'codigo_postal' => null,
            'cabeza_familia' => null,
            'iban' => null,
            'bic' => null,
            'titular_dni' => null,
            'titular_nombre' => null,
            'fecha_mandato' => null,
            'altura_cm' => null,
            'observaciones' => null,
            'consentimiento_imagen' => false,
            'consentimiento_comunicaciones' => false,
            'anonimizado_en' => now(),
        ]);
        Activity::withoutLogging(fn () => $hermano->save());
    }

    public function bajasAnonimizables(Carbon $bajaAntesDe): Collection
    {
        return $this->consulta()
            ->where('baja', true)
            ->whereNull('anonimizado_en')
            ->whereNotNull('fecha_baja')
            ->whereDate('fecha_baja', '<', $bajaAntesDe->toDateString())
            ->orderBy('numero')
            ->get();
    }

    public function contadoresProteccionDatos(): array
    {
        $fila = $this->consulta()
            ->toBase()
            ->selectRaw('SUM(CASE WHEN baja = 0 AND consentimiento_fecha IS NULL THEN 1 ELSE 0 END) AS sin_consentimiento')
            ->selectRaw('SUM(CASE WHEN baja = 0 AND consentimiento_imagen = 1 THEN 1 ELSE 0 END) AS con_imagen')
            ->selectRaw('SUM(CASE WHEN baja = 0 AND consentimiento_comunicaciones = 1 THEN 1 ELSE 0 END) AS con_comunicaciones')
            ->selectRaw('SUM(CASE WHEN anonimizado_en IS NOT NULL THEN 1 ELSE 0 END) AS anonimizados')
            ->first();

        return [
            'sin_consentimiento' => (int) ($fila->sin_consentimiento ?? 0),
            'con_imagen' => (int) ($fila->con_imagen ?? 0),
            'con_comunicaciones' => (int) ($fila->con_comunicaciones ?? 0),
            'anonimizados' => (int) ($fila->anonimizados ?? 0),
        ];
    }

    public function datosCenso(): array
    {
        $fecha = static fn (mixed $valor): ?Carbon => $valor === null || $valor === '' ? null : Carbon::parse((string) $valor);

        return $this->consulta()
            ->toBase()
            ->select(['anio_alta_id', 'fecha_alta', 'fecha_nacimiento', 'sexo', 'baja', 'fecha_baja', 'causa_baja_id'])
            ->get()
            ->map(fn (object $f) => [
                'anio_alta_id' => $f->anio_alta_id === null ? null : (int) $f->anio_alta_id,
                'fecha_alta' => $fecha($f->fecha_alta),
                'fecha_nacimiento' => $fecha($f->fecha_nacimiento),
                'sexo' => $f->sexo === null ? null : (string) $f->sexo,
                'baja' => (bool) $f->baja,
                'fecha_baja' => $fecha($f->fecha_baja),
                'causa_baja_id' => $f->causa_baja_id === null ? null : (int) $f->causa_baja_id,
            ])
            ->values()
            ->all();
    }

    /** @return Builder<Hermano> */
    private function consultaFiltrada(FiltroHermanos $filtro): Builder
    {
        $consulta = $this->consulta()->with(self::RELACIONES);

        match ($filtro->estado) {
            'bajas' => $consulta->where('baja', true),
            'todos' => null,
            default => $consulta->where('baja', false),
        };

        $this->aplicarBusqueda($consulta, $filtro->texto);
        $this->aplicarEdad($consulta, $filtro->edadMinima, $filtro->edadMaxima);

        $consulta
            ->when($filtro->sexo !== null, fn (Builder $q) => $q->where('sexo', $filtro->sexo))
            ->when($filtro->costalero !== null, fn (Builder $q) => $q->where('costalero', $filtro->costalero))
            ->when($filtro->tronoId !== null, fn (Builder $q) => $q->where('trono_id', $filtro->tronoId))
            ->when($filtro->anioAltaId !== null, fn (Builder $q) => $q->where('anio_alta_id', $filtro->anioAltaId))
            ->when($filtro->entidadPagoId !== null, fn (Builder $q) => $q->where('entidad_pago_id', $filtro->entidadPagoId))
            ->when($filtro->numeroDesde !== null, fn (Builder $q) => $q->where('numero', '>=', $filtro->numeroDesde))
            ->when($filtro->numeroHasta !== null, fn (Builder $q) => $q->where('numero', '<=', $filtro->numeroHasta));

        $this->aplicarOrden($consulta, $filtro->orden);

        return $consulta;
    }

    /** @param Builder<Hermano> $consulta */
    private function aplicarBusqueda(Builder $consulta, ?string $texto): void
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return;
        }

        if (ctype_digit($texto)) {
            $consulta->where('numero', (int) $texto);

            return;
        }

        foreach (preg_split('/\s+/', $texto) ?: [] as $palabra) {
            $like = '%'.addcslashes($palabra, '\\%_').'%';
            $consulta->where(function (Builder $q) use ($like) {
                $q->where('nombre', 'like', $like)
                    ->orWhere('apellido1', 'like', $like)
                    ->orWhere('apellido2', 'like', $like)
                    ->orWhere('dni', 'like', $like)
                    ->orWhere('cabeza_familia', 'like', $like);
            });
        }
    }

    /** @param Builder<Hermano> $consulta */
    private function aplicarEdad(Builder $consulta, ?int $minima, ?int $maxima): void
    {
        $hoy = Carbon::today();
        if ($minima !== null) {
            $consulta->whereDate('fecha_nacimiento', '<=', $hoy->copy()->subYears($minima)->toDateString());
        }
        if ($maxima !== null) {
            $consulta->whereDate('fecha_nacimiento', '>', $hoy->copy()->subYears($maxima + 1)->toDateString());
        }
    }

    /** @param Builder<Hermano> $consulta */
    private function aplicarOrden(Builder $consulta, string $orden): void
    {
        match ($orden) {
            'numerico' => $consulta->orderBy('numero'),
            'domicilio' => $consulta->orderBy('domicilio'),
            'familia' => $consulta->orderBy('cabeza_familia'),
            'edad' => $consulta->orderByDesc('fecha_nacimiento'),
            default => null,
        };

        if ($orden !== 'numerico') {
            $this->ordenAlfabetico($consulta);
        }
    }

    /** @param Builder<Hermano> $consulta */
    private function ordenAlfabetico(Builder $consulta): void
    {
        $consulta->orderBy('apellido1')->orderBy('apellido2')->orderBy('nombre');
    }
}
