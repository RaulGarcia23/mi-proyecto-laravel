<?php

namespace App\Support;

use Illuminate\Support\Str;

final class Domicilio
{
    private const ABREVIATURAS = [
        '/\b(c|cl|cll|calle)\b/' => 'calle',
        '/\b(av|avd|avda|avenida)\b/' => 'avenida',
        '/\b(pl|pza|plz|plaza)\b/' => 'plaza',
        '/\b(ps|pso|paseo)\b/' => 'paseo',
        '/\b(ctra|carretera)\b/' => 'carretera',
        '/\b(urb|urbanizacion)\b/' => 'urbanizacion',
        '/\b(n|no|num|numero)\b/' => '',
        '/\b(s n|sn)\b/' => 'sn',
    ];

    public static function clave(?string $domicilio, ?string $codigoPostal = null, ?string $localidad = null): string
    {
        $texto = Str::lower(Str::ascii((string) $domicilio));
        $texto = (string) preg_replace('/[^a-z0-9]+/', ' ', $texto);
        $texto = (string) preg_replace(array_keys(self::ABREVIATURAS), array_values(self::ABREVIATURAS), $texto);
        $texto = Str::squish($texto);

        $localidad = Str::squish((string) preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii((string) $localidad))));

        return $texto.'|'.preg_replace('/\D/', '', (string) $codigoPostal).'|'.$localidad;
    }
}
