<?php

namespace App\Support;

use Illuminate\Support\Str;

final class Sepa
{
    public static function idAcreedor(string $nif, string $sufijo = '000', string $pais = 'ES'): string
    {
        $nif = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $nif));
        $pais = strtoupper($pais);

        return $pais.self::digitosControl($nif.$pais.'00').strtoupper($sufijo).$nif;
    }

    public static function esIdAcreedorValido(?string $id): bool
    {
        if ($id === null || preg_match('/^([A-Z]{2})(\d{2})([A-Z0-9]{3})([A-Z0-9]{1,28})$/', $id, $partes) !== 1) {
            return false;
        }

        return self::digitosControl($partes[4].$partes[1].'00') === $partes[2];
    }

    public static function texto(?string $texto, int $maximo): string
    {
        $limpio = (string) preg_replace("/[^A-Za-z0-9\\/\\-?:().,'+ ]/", '', Str::ascii((string) $texto));

        return trim(mb_substr((string) preg_replace('/\s+/', ' ', $limpio), 0, $maximo));
    }

    private static function digitosControl(string $base): string
    {
        $numerico = '';
        foreach (str_split($base) as $caracter) {
            $numerico .= ctype_alpha($caracter) ? (string) (ord($caracter) - 55) : $caracter;
        }

        $resto = 0;
        foreach (str_split($numerico, 7) as $bloque) {
            $resto = (int) ($resto.$bloque) % 97;
        }

        return str_pad((string) (98 - $resto), 2, '0', STR_PAD_LEFT);
    }
}
