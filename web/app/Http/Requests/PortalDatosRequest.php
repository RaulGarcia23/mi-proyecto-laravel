<?php

namespace App\Http\Requests;

use App\Support\Dni;
use App\Support\Iban;
use Illuminate\Foundation\Http\FormRequest;

class PortalDatosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalizados = [
            'consentimiento_imagen' => $this->boolean('consentimiento_imagen'),
            'consentimiento_comunicaciones' => $this->boolean('consentimiento_comunicaciones'),
        ];
        foreach (['dni', 'titular_dni'] as $campo) {
            if ($this->has($campo)) {
                $normalizados[$campo] = Dni::normalizar($this->input($campo));
            }
        }
        if ($this->has('iban')) {
            $normalizados['iban'] = Iban::normalizar($this->input('iban'));
        }

        $this->merge($normalizados);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $reglas = HermanoRequest::reglas();

        return [
            'nombre' => ['sometimes', ...$reglas['nombre']],
            'apellido1' => ['sometimes', ...$reglas['apellido1']],
            'apellido2' => $reglas['apellido2'],
            'dni' => $reglas['dni'],
            'sexo' => ['sometimes', ...$reglas['sexo']],
            'fecha_nacimiento' => ['sometimes', ...$reglas['fecha_nacimiento']],
            'telefono' => $reglas['telefono'],
            'domicilio' => $reglas['domicilio'],
            'codigo_postal' => $reglas['codigo_postal'],
            'localidad' => $reglas['localidad'],
            'provincia' => $reglas['provincia'],
            'iban' => $reglas['iban'],
            'titular_nombre' => $reglas['titular_nombre'],
            'titular_dni' => $reglas['titular_dni'],
            'consentimiento_imagen' => $reglas['consentimiento_imagen'],
            'consentimiento_comunicaciones' => $reglas['consentimiento_comunicaciones'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'codigo_postal' => 'código postal',
            'telefono' => 'teléfono',
            'apellido1' => 'primer apellido',
            'apellido2' => 'segundo apellido',
            'dni' => 'DNI',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'iban' => 'IBAN',
            'titular_nombre' => 'titular de la cuenta',
            'titular_dni' => 'DNI del titular',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return HermanoRequest::mensajes();
    }
}
