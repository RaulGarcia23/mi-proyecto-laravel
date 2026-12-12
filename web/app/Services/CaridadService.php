<?php

namespace App\Services;

use App\DAO\Contracts\AyudaDaoInterface;
use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\Ayuda;
use App\Models\CategoriaMovimiento;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CaridadService
{
    public function __construct(
        private readonly AyudaDaoInterface $ayudas,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly TesoreriaService $tesoreria,
        private readonly AnioCofradeService $anios,
    ) {}

    /** @return Collection<int, Ayuda> */
    public function deAnio(AnioCofrade $anio, ?string $tipo = null, ?string $texto = null): Collection
    {
        return $this->ayudas->deAnio($anio->id, $tipo, $texto);
    }

    public function obtener(int $id): Ayuda
    {
        return $this->ayudas->obtenerPorId($id);
    }

    /** @return list<string> */
    public function entidades(): array
    {
        return array_values(array_unique([...Ayuda::ENTIDADES_SUGERIDAS, ...$this->ayudas->entidades()]));
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos, ?int $cuentaGastoId, ?User $autor): Ayuda
    {
        $datos = $this->preparar($datos);

        return DB::transaction(function () use ($datos, $cuentaGastoId, $autor) {
            if ($cuentaGastoId !== null) {
                $datos['movimiento_id'] = $this->registrarGasto($datos, $cuentaGastoId, $autor);
            }

            return $this->ayudas->crear($datos);
        });
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Ayuda $ayuda, array $datos): Ayuda
    {
        return $this->ayudas->actualizar($ayuda, $this->preparar($datos));
    }

    public function eliminar(Ayuda $ayuda): void
    {
        $this->ayudas->eliminar($ayuda);
    }

    /**
     * @param  Collection<int, Ayuda>  $ayudas
     * @return array{total: float, numero: int, destinatarios: int, por_tipo: list<array{tipo: string, nombre: string, numero: int, importe: float}>, por_entidad: list<array{entidad: string, numero: int, importe: float}>}
     */
    public function resumen(Collection $ayudas): array
    {
        $porTipo = [];
        foreach (Ayuda::TIPOS as $clave => $nombre) {
            $grupo = $ayudas->where('tipo', $clave);
            if ($grupo->isNotEmpty()) {
                $porTipo[] = ['tipo' => $clave, 'nombre' => $nombre, 'numero' => $grupo->count(), 'importe' => round((float) $grupo->sum(fn (Ayuda $a) => (float) $a->importe), 2)];
            }
        }

        $porEntidad = $ayudas->groupBy(fn (Ayuda $a) => $a->entidad ?: 'Directa (sin entidad)')
            ->map(fn ($grupo, $entidad) => ['entidad' => (string) $entidad, 'numero' => $grupo->count(), 'importe' => round((float) $grupo->sum(fn (Ayuda $a) => (float) $a->importe), 2)])
            ->sortByDesc('importe')
            ->values()
            ->all();

        return [
            'total' => round((float) $ayudas->sum(fn (Ayuda $a) => (float) $a->importe), 2),
            'numero' => $ayudas->count(),
            'destinatarios' => $ayudas->map(fn (Ayuda $a) => mb_strtolower(trim($a->destinatario)))->unique()->count(),
            'por_tipo' => $porTipo,
            'por_entidad' => $porEntidad,
        ];
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function preparar(array $datos): array
    {
        $fecha = Carbon::parse((string) $datos['fecha']);

        return [
            'fecha' => $fecha->toDateString(),
            'anio_cofrade_id' => $this->anios->paraFecha($fecha)->id,
            'tipo' => $datos['tipo'],
            'destinatario' => trim((string) $datos['destinatario']),
            'entidad' => isset($datos['entidad']) && trim((string) $datos['entidad']) !== '' ? trim((string) $datos['entidad']) : null,
            'importe' => isset($datos['importe']) && $datos['importe'] !== '' ? round((float) $datos['importe'], 2) : null,
            'descripcion' => $datos['descripcion'] ?? null,
        ];
    }

    /** @param array<string, mixed> $datos */
    private function registrarGasto(array $datos, int $cuentaId, ?User $autor): int
    {
        if ((float) ($datos['importe'] ?? 0) <= 0) {
            throw new ReglaNegocioException('Para apuntarla como gasto en tesorería indica el importe.');
        }

        $categoria = $this->categorias->buscarPorNombre('Caridad') ?? $this->categorias->buscarPorNombre('Obra social');
        $categoria = $categoria instanceof CategoriaMovimiento && $categoria->tipo === 'gasto' ? $categoria : $this->categorias->deTipo('gasto')->first();
        if ($categoria === null) {
            throw new ReglaNegocioException('No hay categorías de gasto en tesorería.');
        }

        return $this->tesoreria->crear([
            'tipo' => 'gasto',
            'fecha' => $datos['fecha'],
            'concepto' => 'Caridad: '.(Ayuda::TIPOS[$datos['tipo']] ?? $datos['tipo']).($datos['entidad'] ? ' · '.$datos['entidad'] : ''),
            'categoria_id' => $categoria->id,
            'cuenta_id' => $cuentaId,
            'anio_cofrade_id' => $datos['anio_cofrade_id'],
            'importe' => $datos['importe'],
            'estado' => 'pagado',
            'con_iva' => false,
        ], null, $autor)->id;
    }
}
