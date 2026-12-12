<?php

namespace App\Support;

final class Iban
{
    private const LONGITUDES = [
        'AD' => 24, 'AT' => 20, 'BE' => 16, 'CH' => 21, 'DE' => 22, 'ES' => 24, 'FR' => 27,
        'GB' => 22, 'IE' => 22, 'IT' => 27, 'LU' => 20, 'NL' => 18, 'PT' => 25,
    ];

    public static function normalizar(?string $iban): ?string
    {
        if ($iban === null) {
            return null;
        }

        $limpio = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $iban));

        return $limpio === '' ? null : $limpio;
    }

    public static function esValido(?string $iban): bool
    {
        $iban = self::normalizar($iban);
        if ($iban === null || preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban) !== 1) {
            return false;
        }

        $pais = substr($iban, 0, 2);
        if (isset(self::LONGITUDES[$pais]) && strlen($iban) !== self::LONGITUDES[$pais]) {
            return false;
        }

        $reordenado = substr($iban, 4).substr($iban, 0, 4);
        $numerico = '';
        foreach (str_split($reordenado) as $caracter) {
            $numerico .= ctype_alpha($caracter) ? (string) (ord($caracter) - 55) : $caracter;
        }

        $resto = 0;
        foreach (str_split($numerico, 7) as $bloque) {
            $resto = (int) ($resto.$bloque) % 97;
        }

        return $resto === 1;
    }

    public static function formatear(?string $iban): ?string
    {
        $iban = self::normalizar($iban);

        return $iban === null ? null : trim(chunk_split($iban, 4, ' '));
    }

    public static function ocultar(string $iban): string
    {
        $iban = (string) self::normalizar($iban);
        if (strlen($iban) <= 8) {
            return $iban;
        }

        return trim(chunk_split(substr($iban, 0, 4).str_repeat('*', strlen($iban) - 8).substr($iban, -4), 4, ' '));
    }
}
