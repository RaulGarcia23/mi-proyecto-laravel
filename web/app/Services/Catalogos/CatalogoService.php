<?php

namespace App\Services\Catalogos;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\CatalogoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CatalogoService
{
    public function __construct(
        private readonly CatalogoRegistro $registro,
        private readonly Container $contenedor,
    ) {}

    public function definicion(string $clave): DefinicionCatalogo
    {
        return $this->registro->obtener($clave);
    }

    /** @return array<string, DefinicionCatalogo> */
    public function definiciones(): array
    {
        return $this->registro->todas();
    }

    /** @return Collection<int, Model> */
    public function listar(string $clave): Collection
    {
        return $this->dao($clave)->todos();
    }

    public function obtener(string $clave, int $id): Model
    {
        return $this->dao($clave)->obtenerPorId($id);
    }

    public function valorMostrado(DefinicionCatalogo $definicion, Model $registro, string $campo): string
    {
        $config = $definicion->campos[$campo] ?? ['tipo' => 'text'];
        $valor = $registro->getAttribute($campo);

        return match (true) {
            $registro instanceof AnioCofrade && $campo === 'anio_inicio' => $registro->nombre,
            $config['tipo'] === 'checkbox' => $valor ? 'Sí' : '',
            $config['tipo'] === 'select' => (string) ($config['opciones'][$valor] ?? $valor),
            default => (string) $valor,
        };
    }

    /** @param array<string, mixed> $datos */
    public function crear(string $clave, array $datos): Model
    {
        return DB::transaction(function () use ($clave, $datos) {
            $modelo = $this->dao($clave)->crear($this->sinActual($datos));
            $this->aplicarActual($modelo, $datos);

            return $modelo;
        });
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(string $clave, Model $modelo, array $datos): Model
    {
        return DB::transaction(function () use ($clave, $modelo, $datos) {
            $this->dao($clave)->actualizar($modelo, $this->sinActual($datos));
            $this->aplicarActual($modelo, $datos);

            return $modelo;
        });
    }

    public function eliminar(string $clave, Model $modelo): void
    {
        $dao = $this->dao($clave);
        if ($dao->estaEnUso($modelo)) {
            $singular = $this->definicion($clave)->singular;
            throw new ReglaNegocioException("No se puede eliminar: el {$singular} está en uso.");
        }

        $dao->eliminar($modelo);
    }

    /** @return CatalogoDaoInterface<Model> */
    private function dao(string $clave): CatalogoDaoInterface
    {
        return $this->contenedor->make($this->definicion($clave)->dao);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function sinActual(array $datos): array
    {
        unset($datos['actual']);

        return $datos;
    }

    /** @param array<string, mixed> $datos */
    private function aplicarActual(Model $modelo, array $datos): void
    {
        if ($modelo instanceof AnioCofrade && ! empty($datos['actual'])) {
            $this->contenedor->make(AnioCofradeDaoInterface::class)->marcarComoActual($modelo);
        }
    }
}
