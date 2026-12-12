<?php

namespace App\DAO\Contracts;

use App\Models\PrestamoTunica;
use App\Models\Tunica;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<Tunica>
 */
interface TunicaDaoInterface extends DaoInterface
{
    /**
     * @param  array{talla?: ?string, estado?: ?string, prestadas?: ?bool, texto?: ?string}  $filtro
     * @return Collection<int, Tunica>
     */
    public function listar(array $filtro): Collection;

    public function obtenerConDetalle(int $id): Tunica;

    public function existeCodigo(string $codigo, ?int $exceptoId = null): bool;

    public function siguienteNumero(): int;

    /** @param list<array<string, mixed>> $filas */
    public function crearVarias(array $filas): void;

    /** @return list<array{talla: string, total: int, prestadas: int, disponibles: int, arreglar: int}> */
    public function resumenPorTalla(): array;

    /** @return list<string> */
    public function tallas(): array;

    /** @return list<string> */
    public function tipos(): array;

    /** @param array<string, mixed> $datos */
    public function prestar(Tunica $tunica, array $datos): PrestamoTunica;

    public function prestamo(int $id): PrestamoTunica;

    public function eliminarPrestamo(PrestamoTunica $prestamo): void;

    /** @param array<string, mixed> $datos */
    public function actualizarPrestamo(PrestamoTunica $prestamo, array $datos): PrestamoTunica;

    /** @return Collection<int, PrestamoTunica> */
    public function prestamosActivos(): Collection;

    /** @return Collection<int, PrestamoTunica> */
    public function prestamosDeHermano(int $hermanoId): Collection;

    public function prestamoActivoDeHermano(int $hermanoId): ?PrestamoTunica;

    public function sinDevolverDeAniosAnteriores(int $anioActualId): int;

    public function fianzasPendientes(): float;
}
