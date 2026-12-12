<?php

namespace App\Services;

use App\DAO\Contracts\EnserDaoInterface;
use App\DTO\FiltroEnseres;
use App\Exceptions\ReglaNegocioException;
use App\Models\Enser;
use App\Models\PrestamoEnser;
use App\Support\TipoImagen;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EnserService
{
    public const CARPETA_FOTOS = 'enseres';

    public function __construct(
        private readonly EnserDaoInterface $enseres,
        private readonly AlmacenamientoService $almacenamiento,
    ) {}

    /** @return LengthAwarePaginator<int, Enser> */
    public function paginar(FiltroEnseres $filtro): LengthAwarePaginator
    {
        return $this->enseres->paginar($filtro, (int) config('resucitado.por_pagina', 25));
    }

    /** @return Collection<int, Enser> */
    public function listar(FiltroEnseres $filtro): Collection
    {
        return $this->enseres->listar($filtro);
    }

    public function obtener(int $id): Enser
    {
        return $this->enseres->obtenerConDetalle($id);
    }

    /** @return array{total: int, piezas: int, prestados: int, valor: float, restauracion: int} */
    public function contadores(): array
    {
        return $this->enseres->contadores();
    }

    /** @return array{categorias: list<string>, ubicaciones: list<string>} */
    public function sugerencias(): array
    {
        return [
            'categorias' => array_values(array_unique([...$this->enseres->categorias(), ...Enser::CATEGORIAS_SUGERIDAS])),
            'ubicaciones' => $this->enseres->ubicaciones(),
        ];
    }

    public function siguienteCodigo(): string
    {
        return $this->enseres->siguienteCodigo();
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos, ?UploadedFile $foto): Enser
    {
        $datos = $this->preparar($datos, null);
        if ($foto !== null) {
            $datos['foto'] = $this->almacenamiento->guardar($foto, self::CARPETA_FOTOS, TipoImagen::Foto);
        }

        try {
            return $this->enseres->crear($datos);
        } catch (\Throwable $e) {
            $this->borrarFoto($datos['foto'] ?? null);
            throw $e;
        }
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Enser $enser, array $datos, ?UploadedFile $foto, bool $quitarFoto = false): Enser
    {
        $datos = $this->preparar($datos, $enser);
        $anterior = $enser->foto;

        if ($foto !== null) {
            $datos['foto'] = $this->almacenamiento->guardar($foto, self::CARPETA_FOTOS, TipoImagen::Foto);
        } elseif ($quitarFoto) {
            $datos['foto'] = null;
        }

        $this->enseres->actualizar($enser, $datos);

        if (array_key_exists('foto', $datos) && $anterior !== $datos['foto']) {
            $this->borrarFoto($anterior);
        }

        return $enser;
    }

    public function eliminar(Enser $enser): void
    {
        $foto = $enser->foto;
        $this->enseres->eliminar($enser);
        $this->borrarFoto($foto);
    }

    public function rutaFoto(Enser $enser): ?string
    {
        return $this->almacenamiento->existe($enser->foto) ? $enser->foto : null;
    }

    /** @param array<string, mixed> $datos */
    public function prestar(Enser $enser, array $datos): PrestamoEnser
    {
        if ($enser->estado === 'baja') {
            throw new ReglaNegocioException('No se puede prestar un enser dado de baja.');
        }
        if ($enser->prestamoActivo !== null) {
            throw new ReglaNegocioException("«{$enser->nombre}» ya está prestado a {$enser->prestamoActivo->prestado_a}.");
        }

        return DB::transaction(fn () => $this->enseres->registrarPrestamo($enser, $datos));
    }

    public function devolver(Enser $enser, Carbon $fecha, ?string $observaciones): PrestamoEnser
    {
        $prestamo = $enser->prestamoActivo ?? throw new ReglaNegocioException('Este enser no está prestado.');

        if ($fecha->lt($prestamo->fecha_salida)) {
            throw new ReglaNegocioException('La fecha de devolución no puede ser anterior a la de salida.');
        }

        $prestamo = $this->enseres->cerrarPrestamo($prestamo, $fecha, $observaciones);
        $enser->unsetRelation('prestamoActivo');

        return $prestamo;
    }

    public function prestamo(int $id): PrestamoEnser
    {
        return $this->enseres->prestamo($id);
    }

    /** @param array{prestado_a: string, contacto?: ?string, fecha_salida: string, fecha_prevista?: ?string, fecha_devolucion?: ?string, observaciones?: ?string} $datos */
    public function corregirPrestamo(PrestamoEnser $prestamo, array $datos): PrestamoEnser
    {
        $devolucion = empty($datos['fecha_devolucion']) ? null : Carbon::parse($datos['fecha_devolucion']);
        if ($devolucion !== null && $devolucion->lt(Carbon::parse($datos['fecha_salida']))) {
            throw new ReglaNegocioException('La fecha de devolución no puede ser anterior a la de salida.');
        }

        $activo = $prestamo->enser->prestamoActivo;
        if ($devolucion === null && $activo !== null && $activo->id !== $prestamo->id) {
            throw new ReglaNegocioException("«{$prestamo->enser->nombre}» ya está prestado a {$activo->prestado_a}; no puede haber dos préstamos sin devolver.");
        }

        return $this->enseres->actualizarPrestamo($prestamo, [
            'prestado_a' => $datos['prestado_a'],
            'contacto' => $datos['contacto'] ?? null,
            'fecha_salida' => $datos['fecha_salida'],
            'fecha_prevista' => $datos['fecha_prevista'] ?? null,
            'fecha_devolucion' => $devolucion,
            'observaciones' => $datos['observaciones'] ?? null,
        ]);
    }

    public function eliminarPrestamo(PrestamoEnser $prestamo): void
    {
        $this->enseres->eliminarPrestamo($prestamo);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function preparar(array $datos, ?Enser $enser): array
    {
        unset($datos['foto'], $datos['quitar_foto']);

        $codigo = trim((string) ($datos['codigo'] ?? ''));
        $datos['codigo'] = $codigo === '' ? ($enser->codigo ?? $this->enseres->siguienteCodigo()) : mb_strtoupper($codigo);

        if ($this->enseres->existeCodigo($datos['codigo'], $enser?->id)) {
            throw new ReglaNegocioException("Ya existe un enser con el código {$datos['codigo']}.");
        }

        return $datos;
    }

    private function borrarFoto(?string $ruta): void
    {
        $this->almacenamiento->borrar($ruta);
    }
}
