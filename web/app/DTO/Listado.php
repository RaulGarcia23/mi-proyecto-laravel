<?php

namespace App\DTO;

final readonly class Listado
{
    /**
     * @param  list<string>  $cabeceras
     * @param  array<string, list<list<string>>>  $grupos
     */
    public function __construct(
        public string $titulo,
        public array $cabeceras,
        public array $grupos,
        public int $total,
    ) {}

    public function agrupado(): bool
    {
        return count($this->grupos) > 1 || array_key_first($this->grupos) !== '';
    }

    /** @return list<list<string>> */
    public function filas(): array
    {
        return array_merge(...array_values($this->grupos ?: ['' => []]));
    }
}
