<?php

namespace App\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\DonativoDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Donativo;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DonativoService
{
    public function __construct(
        private readonly DonativoDaoInterface $donativos,
        private readonly HermanoDaoInterface $hermanos,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly TesoreriaService $tesoreria,
        private readonly AnioCofradeService $anios,
    ) {}

    /** @return Collection<int, Donativo> */
    public function deAnio(AnioCofrade $anio, ?string $tipo = null, ?string $texto = null): Collection
    {
        return $this->donativos->deAnio($anio->id, $tipo, $texto);
    }

    public function obtener(int $id): Donativo
    {
        return $this->donativos->obtenerPorId($id);
    }

    /** @return list<string> */
    public function destinos(): array
    {
        return $this->donativos->destinos();
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos, ?int $cuentaId, ?User $autor): Donativo
    {
        $datos = $this->preparar($datos);

        return DB::transaction(function () use ($datos, $cuentaId, $autor) {
            if ($cuentaId !== null) {
                $datos['movimiento_id'] = $this->registrarIngreso($datos, $cuentaId, $autor);
            }

            return $this->donativos->crear($datos);
        });
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Donativo $donativo, array $datos): Donativo
    {
        return $this->donativos->actualizar($donativo, $this->preparar($datos));
    }

    public function eliminar(Donativo $donativo): void
    {
        $this->donativos->eliminar($donativo);
    }

    public function marcarAgradecido(Donativo $donativo): Donativo
    {
        return $donativo->agradecido_en !== null ? $donativo : $this->donativos->actualizar($donativo, ['agradecido_en' => Carbon::today()]);
    }

    /**
     * @param  Collection<int, Donativo>  $donativos
     * @return array{dinero: float, especie: float, numero: int, donantes: int, sin_agradecer: int, principales: list<array{nombre: string, numero: int, importe: float}>}
     */
    public function resumen(Collection $donativos): array
    {
        $importe = fn (string $tipo) => round((float) $donativos->where('tipo', $tipo)->sum(fn (Donativo $d) => (float) $d->importe), 2);
        $porDonante = $donativos->reject(fn (Donativo $d) => $d->anonimo)
            ->groupBy(fn (Donativo $d) => $d->hermano_id !== null ? 'h'.$d->hermano_id : 'd'.mb_strtolower(trim((string) $d->donante)))
            ->map(fn ($grupo) => [
                'nombre' => $grupo->first()->nombreDonante(),
                'numero' => $grupo->count(),
                'importe' => round((float) $grupo->sum(fn (Donativo $d) => (float) $d->importe), 2),
            ])
            ->sortByDesc('importe')
            ->take(10)
            ->values()
            ->all();

        return [
            'dinero' => $importe('dinero'),
            'especie' => $importe('especie'),
            'numero' => $donativos->count(),
            'donantes' => $donativos->map(fn (Donativo $d) => $d->hermano_id !== null ? 'h'.$d->hermano_id : 'd'.mb_strtolower(trim((string) $d->donante)))->unique()->count(),
            'sin_agradecer' => $donativos->whereNull('agradecido_en')->reject(fn (Donativo $d) => $d->anonimo)->count(),
            'principales' => $porDonante,
        ];
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function preparar(array $datos): array
    {
        $hermanoId = null;
        if (! empty($datos['numero_hermano'])) {
            $hermano = $this->hermanos->buscarPorNumero((int) $datos['numero_hermano'])
                ?? throw new ReglaNegocioException("No existe ningún hermano con el número {$datos['numero_hermano']}.");
            $hermanoId = $hermano->id;
        }

        $donante = trim((string) ($datos['donante'] ?? ''));
        if ($hermanoId === null && $donante === '') {
            throw new ReglaNegocioException('Indica el nº de hermano o el nombre de quien hace el donativo.');
        }
        if ($datos['tipo'] === 'dinero' && (float) ($datos['importe'] ?? 0) <= 0) {
            throw new ReglaNegocioException('Indica el importe del donativo en dinero.');
        }

        $fecha = Carbon::parse((string) $datos['fecha']);

        return [
            'fecha' => $fecha->toDateString(),
            'anio_cofrade_id' => $this->anios->paraFecha($fecha)->id,
            'hermano_id' => $hermanoId,
            'donante' => $hermanoId === null ? $donante : null,
            'tipo' => $datos['tipo'],
            'concepto' => trim((string) $datos['concepto']),
            'destino' => isset($datos['destino']) && trim((string) $datos['destino']) !== '' ? trim((string) $datos['destino']) : null,
            'importe' => isset($datos['importe']) && $datos['importe'] !== '' ? round((float) $datos['importe'], 2) : null,
            'anonimo' => (bool) ($datos['anonimo'] ?? false),
            'observaciones' => $datos['observaciones'] ?? null,
        ];
    }

    /** @param array<string, mixed> $datos */
    private function registrarIngreso(array $datos, int $cuentaId, ?User $autor): int
    {
        if ($datos['tipo'] !== 'dinero') {
            throw new ReglaNegocioException('Solo los donativos en dinero se apuntan en tesorería.');
        }

        $categoria = $this->categorias->buscarPorNombre('Donativos') ?? $this->categorias->buscarPorNombre('Donativo');
        $categoria = $categoria instanceof CategoriaMovimiento && $categoria->tipo === 'ingreso' ? $categoria : $this->categorias->deTipo('ingreso')->first();
        if ($categoria === null) {
            throw new ReglaNegocioException('No hay categorías de ingreso en tesorería.');
        }

        return $this->tesoreria->crear([
            'tipo' => 'ingreso',
            'fecha' => $datos['fecha'],
            'concepto' => 'Donativo: '.$datos['concepto'],
            'categoria_id' => $categoria->id,
            'cuenta_id' => $cuentaId,
            'anio_cofrade_id' => $datos['anio_cofrade_id'],
            'importe' => $datos['importe'],
            'estado' => 'pagado',
            'con_iva' => false,
        ], null, $autor)->id;
    }
}
