<?php

namespace App\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\CuentaDaoInterface;
use App\DAO\Contracts\ReciboCuotaDaoInterface;
use App\DAO\Contracts\RemesaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\ReciboCuota;
use App\Models\Remesa;
use App\Models\User;
use App\Support\Iban;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RemesaService
{
    public function __construct(
        private readonly RemesaDaoInterface $remesas,
        private readonly ReciboCuotaDaoInterface $recibos,
        private readonly CuentaDaoInterface $cuentas,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly AjusteService $ajustes,
        private readonly GeneradorSepaService $generador,
        private readonly TesoreriaService $tesoreria,
    ) {}

    /** @return Collection<int, Remesa> */
    public function listar(?int $anioCofradeId): Collection
    {
        return $this->remesas->listar($anioCofradeId);
    }

    public function obtener(int $id): Remesa
    {
        return $this->remesas->obtenerConDetalle($id);
    }

    /** @return Collection<int, ReciboCuota> */
    public function recibosDe(Remesa $remesa): Collection
    {
        return $this->recibos->deRemesa($remesa);
    }

    /** @return Collection<int, Cuenta> */
    public function cuentasConIban(): Collection
    {
        return $this->cuentas->todos()->filter(fn (Cuenta $c) => Iban::esValido($c->iban))->values();
    }

    /** @return array{validos: Collection<int, ReciboCuota>, sin_iban: Collection<int, ReciboCuota>, total: float} */
    public function candidatos(AnioCofrade $anio, bool $incluirDevueltos): array
    {
        $todos = $this->recibos->paraRemesa($anio->id, $incluirDevueltos);
        [$validos, $sinIban] = $todos->partition(fn (ReciboCuota $r) => Iban::esValido($r->hermano->iban));

        return [
            'validos' => $validos->values(),
            'sin_iban' => $sinIban->values(),
            'total' => round((float) $validos->sum(fn (ReciboCuota $r) => (float) $r->importe), 2),
        ];
    }

    /** @param list<int>|null $soloRecibos */
    public function crear(AnioCofrade $anio, int $cuentaId, Carbon $fechaCobro, string $concepto, bool $incluirDevueltos, ?array $soloRecibos = null): Remesa
    {
        if ($this->ajustes->idAcreedorSepa() === null) {
            throw new ReglaNegocioException('Falta el CIF de la hermandad. Indícalo en Administración › Ajustes para poder generar remesas.');
        }

        $cuenta = $this->cuentas->obtenerPorId($cuentaId);
        if (! Iban::esValido($cuenta->iban)) {
            throw new ReglaNegocioException("La cuenta «{$cuenta->nombre}» no tiene un IBAN válido. Añádelo en Catálogos › Cuentas.");
        }

        if ($fechaCobro->lt(Carbon::tomorrow())) {
            throw new ReglaNegocioException('La fecha de cobro tiene que ser posterior a hoy.');
        }

        $validos = $this->candidatos($anio, $incluirDevueltos)['validos'];
        if ($soloRecibos !== null) {
            $validos = $validos->whereIn('id', $soloRecibos)->values();
        }
        if ($validos->isEmpty()) {
            throw new ReglaNegocioException($soloRecibos !== null
                ? 'Marca al menos un recibo para incluirlo en la remesa.'
                : 'No hay recibos domiciliados pendientes con IBAN válido para incluir en la remesa.');
        }

        return DB::transaction(function () use ($anio, $cuenta, $fechaCobro, $concepto, $validos) {
            $remesa = $this->remesas->crear([
                'anio_cofrade_id' => $anio->id,
                'cuenta_id' => $cuenta->id,
                'referencia' => $this->remesas->siguienteReferencia($anio),
                'concepto' => $concepto,
                'fecha_cobro' => $fechaCobro,
                'estado' => 'generada',
            ]);

            foreach ($validos->where('estado', 'devuelto') as $devuelto) {
                $this->recibos->actualizar($devuelto, ['estado' => 'pendiente', 'fecha_devolucion' => null, 'motivo_devolucion' => null]);
            }
            $this->recibos->asignarRemesa(array_values(array_map('intval', $validos->modelKeys())), $remesa);

            return $remesa;
        });
    }

    public function xml(Remesa $remesa): string
    {
        if ($this->ajustes->idAcreedorSepa() === null) {
            throw new ReglaNegocioException('Falta el CIF de la hermandad. Indícalo en Administración › Ajustes.');
        }

        $recibos = $this->recibos->deRemesa($remesa)->reject(fn (ReciboCuota $r) => $r->estado === 'anulado')->values();
        activity('cuotas')->performedOn($remesa)->log('Fichero SEPA descargado');

        return $this->generador->generar($remesa, $recibos);
    }

    public function marcarCobrada(Remesa $remesa, bool $registrarIngreso, ?User $autor): Remesa
    {
        if ($remesa->cobrada()) {
            throw new ReglaNegocioException('La remesa ya está marcada como cobrada.');
        }

        return DB::transaction(function () use ($remesa, $registrarIngreso, $autor) {
            $cobrados = $this->recibos->deRemesa($remesa)->where('estado', 'pendiente');
            foreach ($cobrados as $recibo) {
                $this->recibos->actualizar($recibo, ['estado' => 'cobrado', 'fecha_cobro' => $remesa->fecha_cobro]);
            }

            $datos = ['estado' => 'cobrada'];
            $total = round((float) $cobrados->sum(fn (ReciboCuota $r) => (float) $r->importe), 2);
            $categoria = $this->categoriaCuotas();

            if ($registrarIngreso && $total > 0 && $categoria !== null) {
                $datos['movimiento_id'] = $this->tesoreria->crear([
                    'tipo' => 'ingreso',
                    'fecha' => $remesa->fecha_cobro->toDateString(),
                    'concepto' => "Remesa {$remesa->referencia}: {$remesa->concepto}",
                    'categoria_id' => $categoria->id,
                    'cuenta_id' => $remesa->cuenta_id,
                    'anio_cofrade_id' => $remesa->anio_cofrade_id,
                    'importe' => $total,
                    'estado' => 'pagado',
                    'con_iva' => false,
                ], null, $autor)->id;
            }

            return $this->remesas->actualizar($remesa, $datos);
        });
    }

    public function deshacerCobro(Remesa $remesa): int
    {
        if (! $remesa->cobrada()) {
            throw new ReglaNegocioException('La remesa no está marcada como cobrada.');
        }

        return DB::transaction(function () use ($remesa) {
            $recibos = $this->recibos->deRemesa($remesa)
                ->filter(fn (ReciboCuota $r) => $r->estado === 'cobrado' && $r->fecha_cobro?->isSameDay($remesa->fecha_cobro));
            foreach ($recibos as $recibo) {
                $this->recibos->actualizar($recibo, ['estado' => 'pendiente', 'fecha_cobro' => null]);
            }

            if ($remesa->movimiento_id !== null) {
                $movimiento = $remesa->movimiento;
                $this->remesas->actualizar($remesa, ['movimiento_id' => null]);
                if ($movimiento !== null) {
                    $this->tesoreria->eliminar($movimiento);
                }
            }

            $this->remesas->actualizar($remesa, ['estado' => 'generada']);
            activity('cuotas')->performedOn($remesa)->log('Cobro de la remesa deshecho');

            return $recibos->count();
        });
    }

    public function eliminar(Remesa $remesa): void
    {
        if ($remesa->cobrada()) {
            throw new ReglaNegocioException('No se puede eliminar una remesa cobrada.');
        }

        DB::transaction(function () use ($remesa) {
            $ids = array_values(array_map('intval', $this->recibos->deRemesa($remesa)->modelKeys()));
            $this->recibos->asignarRemesa($ids, null);
            $this->remesas->eliminar($remesa);
        });
    }

    private function categoriaCuotas(): ?CategoriaMovimiento
    {
        $categoria = $this->categorias->buscarPorNombre('Cuotas de hermanos');

        return $categoria instanceof CategoriaMovimiento && $categoria->tipo === 'ingreso'
            ? $categoria
            : $this->categorias->deTipo('ingreso')->first();
    }
}
