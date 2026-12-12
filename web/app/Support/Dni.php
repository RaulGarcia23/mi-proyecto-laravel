<?php

namespace App\Support;

final class Dni
{
    private const LETRAS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    public static function normalizar(?string $dni): ?string
    {
        if ($dni === null) {
            return null;
        }

        $limpio = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $dni));

        return $limpio === '' ? null : $limpio;
    }

    public static function esValido(?string $dni): bool
    {
        $dni = self::normalizar($dni);
        if ($dni === null || preg_match('/^([XYZ]|\d)(\d{7})([A-Z])$/', $dni, $partes) !== 1) {
            return false;
        }

        $prefijo = strtr($partes[1], ['X' => '0', 'Y' => '1', 'Z' => '2']);
        $numero = (int) ($prefijo.$partes[2]);

        return self::LETRAS[$numero % 23] === $partes[3];
    }

    public static function completarLetra(?string $dni): ?string
    {
        $dni = self::normalizar($dni);
        if ($dni === null || preg_match('/^([XYZ]\d{7}|\d{8})$/', $dni) !== 1) {
            return $dni;
        }

        $numero = (int) strtr($dni, ['X' => '0', 'Y' => '1', 'Z' => '2']);

        return $dni.self::LETRAS[$numero % 23];
    }
}
