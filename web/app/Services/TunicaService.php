<?php

namespace App\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\TunicaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\PrestamoTunica;
use App\Models\Tunica;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TunicaService
{
    public function __construct(
        private readonly TunicaDaoInterface $tunicas,
        private readonly HermanoDaoInterface $hermanos,
        private readonly AnioCofradeService $anios,
    ) {}

    /**
     * @param  array{talla?: ?string, estado?: ?string, prestadas?: ?bool, texto?: ?string}  $filtro
     * @return Collection<int, Tunica>
     */
    public function listar(array $filtro): Collection
    {
        return $this->tunicas->listar($filtro);
    }

    public function obtener(int $id): Tunica
    {
        return $this->tunicas->obtenerConDetalle($id);
    }

    /** @return list<array{talla: string, total: int, prestadas: int, disponibles: int, arreglar: int}> */
    public function resumen(): array
    {
        return $this->tunicas->resumenPorTalla();
    }

    /** @return list<string> */
    public function tallas(): array
    {
        return array_values(array_unique([...$this->tunicas->tallas(), ...Tunica::TALLAS_SUGERIDAS]));
    }

    /** @return list<string> */
    public function tipos(): array
    {
        return array_values(array_unique([...Tunica::TIPOS_SUGERIDOS, ...$this->tunicas->tipos()]));
    }

    public function siguienteCodigo(): string
    {
        return $this->codigo($this->tunicas->siguienteNumero());
    }

    public function fianzasPendientes(): float
    {
        return $this->tunicas->fianzasPendientes();
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Tunica
    {
        $datos['codigo'] = $this->normalizarCodigo($datos['codigo'] ?? null) ?? $this->siguienteCodigo();
        $this->comprobarCodigo($datos['codigo']);

        return $this->tunicas->crear($datos);
    }

    public function crearVarias(int $cantidad, string $talla, ?string $tipo): int
    {
        $primero = $this->tunicas->siguienteNumero();
        $filas = [];
        for ($i = 0; $i < $cantidad; $i++) {
            $filas[] = ['codigo' => $this->codigo($primero + $i), 'talla' => trim($talla), 'tipo' => $tipo, 'estado' => 'buena'];
        }

        DB::transaction(fn () => $this->tunicas->crearVarias($filas));

        return $cantidad;
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Tunica $tunica, array $datos): Tunica
    {
        $datos['codigo'] = $this->normalizarCodigo($datos['codigo'] ?? null) ?? $tunica->codigo;
        $this->comprobarCodigo($datos['codigo'], $tunica->id);

        if (($datos['estado'] ?? null) === 'baja' && $tunica->prestamoActivo !== null) {
            throw new ReglaNegocioException('No se puede dar de baja una túnica que está prestada.');
        }

        return $this->tunicas->actualizar($tunica, $datos);
    }

    public function eliminar(Tunica $tunica): void
    {
        if ($tunica->prestamos->isNotEmpty()) {
            throw new ReglaNegocioException('Esta túnica ya se ha prestado alguna vez. Para conservar el historial, márcala «De baja» en lugar de eliminarla.');
        }

        $this->tunicas->eliminar($tunica);
    }

    /** @param array{numero: int, fecha_entrega?: ?string, fianza?: mixed, observaciones?: ?string} $datos */
    public function prestar(Tunica $tunica, array $datos): PrestamoTunica
    {
        if ($tunica->estado === 'baja') {
            throw new ReglaNegocioException('La túnica está de baja.');
        }
        if ($tunica->prestamoActivo !== null) {
            throw new ReglaNegocioException("La túnica {$tunica->codigo} ya está prestada a {$tunica->prestamoActivo->hermano->nombre_completo}.");
        }

        $hermano = $this->hermanos->buscarPorNumero((int) $datos['numero'])
            ?? throw new ReglaNegocioException("No existe ningún hermano con el número {$datos['numero']}.");
        if ($hermano->baja) {
            throw new ReglaNegocioException("El hermano nº {$hermano->numero} está de baja.");
        }

        $otra = $this->tunicas->prestamoActivoDeHermano($hermano->id);
        if ($otra !== null) {
            throw new ReglaNegocioException("{$hermano->nombre_completo} ya tiene la túnica {$otra->tunica->codigo} sin devolver.");
        }

        $fecha = empty($datos['fecha_entrega']) ? Carbon::today() : Carbon::parse($datos['fecha_entrega']);

        return $this->tunicas->prestar($tunica, [
            'hermano_id' => $hermano->id,
            'anio_cofrade_id' => $this->anios->paraFecha($fecha)->id,
            'fecha_entrega' => $fecha,
            'fianza' => round((float) ($datos['fianza'] ?? 0), 2),
            'fianza_devuelta' => false,
            'observaciones' => $datos['observaciones'] ?? null,
        ]);
    }

    public function prestamo(int $id): PrestamoTunica
    {
        return $this->tunicas->prestamo($id);
    }

    public function devolver(PrestamoTunica $prestamo, Carbon $fecha, bool $devolverFianza, ?string $observaciones): PrestamoTunica
    {
        if ($prestamo->fecha_devolucion !== null) {
            throw new ReglaNegocioException('Esta túnica ya estaba devuelta.');
        }
        if ($fecha->lt($prestamo->fecha_entrega)) {
            throw new ReglaNegocioException('La fecha de devolución no puede ser anterior a la de entrega.');
        }

        return $this->tunicas->actualizarPrestamo($prestamo, [
            'fecha_devolucion' => $fecha,
            'fianza_devuelta' => $devolverFianza && (float) $prestamo->fianza > 0,
            'observaciones' => $observaciones ?? $prestamo->observaciones,
        ]);
    }

    public function devolverFianza(PrestamoTunica $prestamo): PrestamoTunica
    {
        if ((float) $prestamo->fianza <= 0 || $prestamo->fianza_devuelta) {
            throw new ReglaNegocioException('No hay fianza pendiente de devolver.');
        }

        return $this->tunicas->actualizarPrestamo($prestamo, ['fianza_devuelta' => true]);
    }

    /** @param array{fecha_entrega: string, fecha_devolucion?: ?string, fianza?: mixed, fianza_devuelta?: bool, observaciones?: ?string} $datos */
    public function corregirPrestamo(PrestamoTunica $prestamo, array $datos): PrestamoTunica
    {
        $entrega = Carbon::parse($datos['fecha_entrega']);
        $devolucion = empty($datos['fecha_devolucion']) ? null : Carbon::parse($datos['fecha_devolucion']);
        if ($devolucion !== null && $devolucion->lt($entrega)) {
            throw new ReglaNegocioException('La fecha de devolución no puede ser anterior a la de entrega.');
        }

        if ($devolucion === null && $prestamo->fecha_devolucion !== null) {
            $activa = $prestamo->tunica->prestamoActivo;
            if ($activa !== null && $activa->id !== $prestamo->id) {
                throw new ReglaNegocioException("La túnica {$prestamo->tunica->codigo} ya está prestada a {$activa->hermano->nombre_completo}.");
            }
            $otra = $this->tunicas->prestamoActivoDeHermano($prestamo->hermano_id);
            if ($otra !== null && $otra->id !== $prestamo->id) {
                throw new ReglaNegocioException("{$prestamo->hermano->nombre_completo} ya tiene la túnica {$otra->tunica->codigo} sin devolver.");
            }
        }

        $fianza = round((float) ($datos['fianza'] ?? 0), 2);

        return $this->tunicas->actualizarPrestamo($prestamo, [
            'fecha_entrega' => $entrega,
            'anio_cofrade_id' => $this->anios->paraFecha($entrega)->id,
            'fecha_devolucion' => $devolucion,
            'fianza' => $fianza,
            'fianza_devuelta' => $fianza > 0 && (bool) ($datos['fianza_devuelta'] ?? false),
            'observaciones' => $datos['observaciones'] ?? null,
        ]);
    }

    public function eliminarPrestamo(PrestamoTunica $prestamo): void
    {
        $this->tunicas->eliminarPrestamo($prestamo);
    }

    /** @return Collection<int, PrestamoTunica> */
    public function prestadas(): Collection
    {
        return $this->tunicas->prestamosActivos();
    }

    /** @return Collection<int, PrestamoTunica> */
    public function deHermano(int $hermanoId): Collection
    {
        return $this->tunicas->prestamosDeHermano($hermanoId);
    }

    public function sinDevolverDeAniosAnteriores(): int
    {
        return $this->tunicas->sinDevolverDeAniosAnteriores($this->anios->actual()->id);
    }

    private function codigo(int $numero): string
    {
        return 'T-'.str_pad((string) $numero, 4, '0', STR_PAD_LEFT);
    }

    private function normalizarCodigo(mixed $codigo): ?string
    {
        $codigo = strtoupper(trim((string) $codigo));

        return $codigo === '' ? null : $codigo;
    }

    private function comprobarCodigo(string $codigo, ?int $exceptoId = null): void
    {
        if ($this->tunicas->existeCodigo($codigo, $exceptoId)) {
            throw new ReglaNegocioException("Ya existe una túnica con el código {$codigo}.");
        }
    }
}
