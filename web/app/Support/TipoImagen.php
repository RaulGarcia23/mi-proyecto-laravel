<?php

namespace App\Support;

enum TipoImagen
{
    case Foto;
    case Retrato;
    case Documento;

    public function ladoMaximo(): int
    {
        return match ($this) {
            self::Foto => 1280,
            self::Retrato => 600,
            self::Documento => 2000,
        };
    }

    public function calidad(): int
    {
        return match ($this) {
            self::Foto => 72,
            self::Retrato => 80,
            self::Documento => 78,
        };
    }

    public function admiteWebp(): bool
    {
        return $this !== self::Retrato;
    }
}
