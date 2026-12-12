<?php

namespace App\Rules;

use App\Support\Dni;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class DniValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Dni::esValido($value)) {
            $fail('El :attribute no es un DNI/NIE válido.');
        }
    }
}
