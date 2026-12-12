<?php

namespace App\Support;

final class Moneda
{
    public static function formatear(float|int|string|null $importe, bool $conSigno = false): string
    {
        $valor = (float) $importe;
        $texto = number_format(abs($valor), 2, ',', '.').' €';

        if ($valor < 0) {
            return '−'.$texto;
        }

        return $conSigno && $valor > 0 ? '+'.$texto : $texto;
    }
}
