<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PortalDatosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'consentimiento_imagen' => $this->boolean('consentimiento_imagen'),
            'consentimiento_comunicaciones' => $this->boolean('consentimiento_comunicaciones'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $reglas = HermanoRequest::reglas();

        return [
            'telefono' => $reglas['telefono'],
            'domicilio' => $reglas['domicilio'],
            'codigo_postal' => $reglas['codigo_postal'],
            'localidad' => $reglas['localidad'],
            'provincia' => $reglas['provincia'],
            'consentimiento_imagen' => $reglas['consentimiento_imagen'],
            'consentimiento_comunicaciones' => $reglas['consentimiento_comunicaciones'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['codigo_postal' => 'código postal', 'telefono' => 'teléfono'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return HermanoRequest::mensajes();
    }
}
