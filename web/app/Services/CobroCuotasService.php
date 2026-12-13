<?php

namespace App\Services;

use App\DAO\Contracts\ReciboCuotaDaoInterface;
use App\DTO\FiltroHermanos;
use App\DTO\FiltroRecibos;
use App\DTO\Recibo;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Models\ReciboCuota;
use App\Support\Iban;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as ColeccionBase;
use Illuminate\Support\Facades\DB;

class CobroCuotasService
{
    public function __construct(
        private readonly ReciboCuotaDaoInterface $recibos,
        private readonly CuotaService $cuotas,
    ) {}

    /** @return LengthAwarePaginator<int, ReciboCuota> */
    public function paginar(FiltroRecibos $filtro): LengthAwarePaginator
    {
        return $this->recibos->paginar($filtro, 50);
    }

    /** @return Collection<int, ReciboCuota> */
    public function listar(FiltroRecibos $filtro): Collection
    {
        return $this->recibos->listar($filtro);
    }

    public function obtener(int $id): ReciboCuota
    {
        return $this->recibos->obtenerPorId($id);
    }

    public function paraJustificante(int $id, ?Hermano $propietario = null): ReciboCuota
    {
        $recibo = $this->recibos->obtenerPorId($id);
        if ($propietario !== null && $recibo->hermano_id !== $propietario->id) {
            throw (new ModelNotFoundException)->setModel(ReciboCuota::class, [$id]);
        }
        if ($recibo->estado !== 'cobrado') {
            throw new ReglaNegocioException("El recibo {$recibo->numero} no está cobrado; solo se da justificante de los recibos pagados.");
        }

        return $recibo->load(['hermano', 'anioCofrade']);
    }

    /** @return array<string, array{recibos: int, importe: float}> */
    public function resumen(AnioCofrade $anio): array
    {
        return $this->recibos->resumenPorEstado($anio->id);
    }

    public function generar(AnioCofrade $anio): int
    {
        $existentes = array_flip($this->recibos->hermanosConRecibo($anio->id));
        $nuevos = $this->cuotas->recibos(new FiltroHermanos(orden: 'numerico'), $anio)
            ->reject(fn (Recibo $r) => isset($existentes[$r->hermano->id]))
            ->map(fn (Recibo $r) => [
                'anio_cofrade_id' => $anio->id,
                'hermano_id' => $r->hermano->id,
                'numero' => $r->numero(),
                'importe' => $r->importe,
                'mayor_de_edad' => $r->mayorDeEdad,
                'forma_pago' => self::formaPagoPara($r->hermano),
                'estado' => 'pendiente',
            ])
            ->values()
            ->all();

        DB::transaction(fn () => $this->recibos->insertarVarios($nuevos));

        return count($nuevos);
    }

    public static function formaPagoPara(Hermano $hermano): string
    {
        return Iban::esValido($hermano->iban) ? 'domiciliacion' : 'efectivo';
    }

    /** @param list<int> $ids */
    public function marcarCobrados(array $ids, Carbon $fecha, ?string $formaPago = null): int
    {
        $recibos = $this->recibos->porIds($ids)->filter(fn (ReciboCuota $r) => in_array($r->estado, ['pendiente', 'devuelto'], true));

        DB::transaction(function () use ($recibos, $fecha, $formaPago) {
            foreach ($recibos as $recibo) {
                $this->recibos->actualizar($recibo, array_filter([
                    'estado' => 'cobrado',
                    'fecha_cobro' => $fecha,
                    'forma_pago' => $formaPago,
                ], fn ($v) => $v !== null));
            }
        });

        return $recibos->count();
    }

    public function devolver(ReciboCuota $recibo, Carbon $fecha, string $motivo): ReciboCuota
    {
        if ($recibo->estado !== 'cobrado' && $recibo->remesa_id === null) {
            throw new ReglaNegocioException('Solo se puede devolver un recibo cobrado o enviado en una remesa.');
        }

        return $this->recibos->actualizar($recibo, [
            'estado' => 'devuelto',
            'fecha_devolucion' => $fecha,
            'motivo_devolucion' => $motivo,
            'fecha_cobro' => null,
        ]);
    }

    public function anular(ReciboCuota $recibo, ?string $observaciones): ReciboCuota
    {
        if ($recibo->estado === 'cobrado') {
            throw new ReglaNegocioException('No se puede anular un recibo cobrado. Pásalo antes a pendiente.');
        }

        return $this->recibos->actualizar($recibo, ['estado' => 'anulado', 'observaciones' => $observaciones ?? $recibo->observaciones]);
    }

    public function aPendiente(ReciboCuota $recibo): ReciboCuota
    {
        return $this->recibos->actualizar($recibo, [
            'estado' => 'pendiente',
            'fecha_cobro' => null,
            'fecha_devolucion' => null,
            'motivo_devolucion' => null,
        ]);
    }

    public function cambiarImporte(ReciboCuota $recibo, float $importe, ?string $observaciones): ReciboCuota
    {
        if (! $recibo->cobrable()) {
            throw new ReglaNegocioException('Solo se puede cambiar el importe de un recibo pendiente o devuelto.');
        }
        if ($recibo->remesa_id !== null && $recibo->estado === 'pendiente') {
            throw new ReglaNegocioException('El recibo está en una remesa enviada al banco. Elimina antes la remesa o espera a que se cobre o se devuelva.');
        }

        return $this->recibos->actualizar($recibo, [
            'importe' => round($importe, 2),
            'observaciones' => $observaciones ?? $recibo->observaciones,
        ]);
    }

    public function cambiarFormaPago(ReciboCuota $recibo, string $formaPago): ReciboCuota
    {
        if ($formaPago === 'domiciliacion' && ! Iban::esValido($recibo->hermano->iban)) {
            throw new ReglaNegocioException("El hermano nº {$recibo->hermano->numero} no tiene un IBAN válido para domiciliar.");
        }

        return $this->recibos->actualizar($recibo, ['forma_pago' => $formaPago]);
    }

    /** @return ColeccionBase<int, array{hermano: Hermano, recibos: ColeccionBase<int, ReciboCuota>, total: float}> */
    public function morosos(?AnioCofrade $sinPendientesDe = null): ColeccionBase
    {
        return $this->recibos->pendientesDeCobro()
            ->toBase()
            ->filter(fn (ReciboCuota $r) => $sinPendientesDe === null || $r->estado === 'devuelto' || $r->anio_cofrade_id !== $sinPendientesDe->id)
            ->groupBy('hermano_id')
            ->map(function (ColeccionBase $grupo) {
                /** @var ReciboCuota $primero */
                $primero = $grupo->first();

                return [
                    'hermano' => $primero->hermano,
                    'recibos' => $grupo->values(),
                    'total' => round((float) $grupo->sum(fn (ReciboCuota $r) => (float) $r->importe), 2),
                ];
            })
            ->values();
    }
}
