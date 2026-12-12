<?php

namespace App\DAO\Contracts;

use App\Models\AnioCofrade;

/**
 * @extends CatalogoDaoInterface<AnioCofrade>
 */
interface AnioCofradeDaoInterface extends CatalogoDaoInterface
{
    public function actual(): ?AnioCofrade;

    public function buscarPorAnioInicio(int $anioInicio): ?AnioCofrade;

    public function obtenerOCrearPorAnioInicio(int $anioInicio): AnioCofrade;

    public function marcarComoActual(AnioCofrade $anio): void;
}
