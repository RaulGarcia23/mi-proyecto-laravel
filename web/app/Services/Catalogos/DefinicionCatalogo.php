<?php

namespace App\Services\Catalogos;

use App\DAO\Contracts\CatalogoDaoInterface;
use Closure;

final readonly class DefinicionCatalogo
{
    /**
     * @param  class-string<CatalogoDaoInterface<covariant \Illuminate\Database\Eloquent\Model>>  $dao
     * @param  array<string, array{etiqueta: string, tipo: string, opciones?: array<string, string>}>  $campos
     * @param  Closure(?int): array<string, mixed>  $reglas
     */
    public function __construct(
        public string $clave,
        public string $titulo,
        public string $singular,
        public string $icono,
        public string $dao,
        public array $campos,
        public Closure $reglas,
        public string $grupo = 'General',
        public string $permiso = 'catalogos.editar',
    ) {}
}
