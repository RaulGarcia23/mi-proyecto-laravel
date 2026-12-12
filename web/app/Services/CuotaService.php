<?php

namespace App\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\ImporteCuotaDaoInterface;
use App\DTO\FiltroHermanos;
use App\DTO\Recibo;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Models\ImporteCuota;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class CuotaService
{
    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly ImporteCuotaDaoInterface $importes,
    ) {}

    public function importeVigente(AnioCofrade $anio): ?ImporteCuota
    {
        return $this->importes->vigentePara($anio);
    }

    /** @param array{importe_mayor: float|string, importe_menor: float|string, edad_mayoria: int} $datos */
    public function guardarImporte(AnioCofrade $anio, array $datos): ImporteCuota
    {
        return $this->importes->guardarPara($anio, $datos);
    }

    public function reciboPara(Hermano $hermano, AnioCofrade $anio, ImporteCuota $importe, ?Carbon $fecha = null): Recibo
    {
        $mayor = $hermano->esMayorDeEdad($importe->edad_mayoria, $fecha ?? Carbon::today());

        return new Recibo(
            hermano: $hermano,
            anio: $anio,
            importe: (float) ($mayor ? $importe->importe_mayor : $importe->importe_menor),
            mayorDeEdad: $mayor,
        );
    }

    /** @return Collection<int, Recibo> */
    public function recibos(FiltroHermanos $filtro, AnioCofrade $anio): Collection
    {
        $importe = $this->exigirImporte($anio);
        $hoy = Carbon::today();

        return $this->hermanos->listar($filtro->con(['estado' => 'activos']))
            ->toBase()
            ->map(fn (Hermano $hermano) => $this->reciboPara($hermano, $anio, $importe, $hoy))
            ->values();
    }

    /** @return Collection<int, array{entidad: string, hermanos: int, mayores: int, menores: int, total: float}> */
    public function resumenPorEntidad(AnioCofrade $anio): Collection
    {
        return $this->recibos(new FiltroHermanos(orden: 'alfabetico'), $anio)
            ->groupBy(fn (Recibo $r) => $r->hermano->entidadPago->descripcion ?? 'Sin domicilio de pago')
            ->map(fn (Collection $grupo, string $entidad) => [
                'entidad' => $entidad,
                'hermanos' => $grupo->count(),
                'mayores' => $grupo->where('mayorDeEdad', true)->count(),
                'menores' => $grupo->where('mayorDeEdad', false)->count(),
                'total' => round((float) $grupo->sum('importe'), 2),
            ])
            ->sortKeys()
            ->values();
    }

    /** @return Collection<int, array{familia: string, domicilio: string, miembros: Collection<int, Recibo>, total: float}> */
    public function resumenPorFamilia(AnioCofrade $anio): Collection
    {
        return $this->recibos(new FiltroHermanos(orden: 'familia'), $anio)
            ->groupBy(fn (Recibo $r) => $r->hermano->cabeza_familia ?: $r->hermano->nombre_completo)
            ->map(fn (Collection $grupo, string $familia) => [
                'familia' => $familia,
                'domicilio' => (string) $grupo->first()?->hermano->domicilio,
                'miembros' => $grupo->values(),
                'total' => round((float) $grupo->sum('importe'), 2),
            ])
            ->values();
    }

    /** @return Collection<int, array{hermano: Hermano, fecha: Carbon}> */
    public function cumplenMayoria(AnioCofrade $anio): Collection
    {
        $edad = $this->importes->vigentePara($anio)->edad_mayoria ?? (int) config('resucitado.edad_mayoria', 18);

        return $this->hermanos->activosNacidosEntre($anio->fechaInicio()->subYears($edad), $anio->fechaFin()->subYears($edad))
            ->toBase()
            ->map(fn (Hermano $h) => ['hermano' => $h, 'fecha' => $h->fecha_nacimiento?->copy()->addYears($edad) ?? $anio->fechaInicio()])
            ->values();
    }

    private function exigirImporte(AnioCofrade $anio): ImporteCuota
    {
        return $this->importes->vigentePara($anio)
            ?? throw new ReglaNegocioException("No hay importes de cuota definidos para el año cofrade {$anio->nombre}.");
    }
}
