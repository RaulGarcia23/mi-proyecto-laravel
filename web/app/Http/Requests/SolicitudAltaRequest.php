<?php

namespace App\Http\Requests;

use App\Rules\DniValido;
use App\Support\Dni;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class SolicitudAltaRequest extends FormRequest
{
    public const EDAD_CONSENTIMIENTO = 14;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => Dni::normalizar($this->input('dni')),
            'consentimiento_imagen' => $this->boolean('consentimiento_imagen'),
            'consentimiento_comunicaciones' => $this->boolean('consentimiento_comunicaciones'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $reglas = HermanoRequest::reglas();

        return [
            'nombre' => $reglas['nombre'],
            'apellido1' => $reglas['apellido1'],
            'apellido2' => $reglas['apellido2'],
            'dni' => ['nullable', 'string', new DniValido],
            'sexo' => $reglas['sexo'],
            'fecha_nacimiento' => $reglas['fecha_nacimiento'],
            'email' => ['nullable', 'required_without:telefono', 'email:rfc', 'max:255'],
            'telefono' => ['nullable', 'required_without:email', 'string', 'max:20', 'regex:/^[0-9+\s().-]{6,20}$/'],
            'domicilio' => $reglas['domicilio'],
            'codigo_postal' => $reglas['codigo_postal'],
            'localidad' => $reglas['localidad'],
            'provincia' => $reglas['provincia'],
            'tutor' => ['nullable', 'string', 'max:150', Rule::requiredIf(fn () => $this->esMenorDeCatorce())],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'consentimiento_imagen' => ['boolean'],
            'consentimiento_comunicaciones' => ['boolean'],
            'acepto_privacidad' => ['accepted'],
            'web' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'apellido1' => 'primer apellido',
            'apellido2' => 'segundo apellido',
            'dni' => 'DNI',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'codigo_postal' => 'código postal',
            'telefono' => 'teléfono',
            'email' => 'correo electrónico',
            'tutor' => 'padre, madre o tutor',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return HermanoRequest::mensajes() + [
            'acepto_privacidad.accepted' => 'Tienes que aceptar la política de privacidad.',
            'tutor.required' => 'Para menores de 14 años indica el nombre del padre, madre o tutor que autoriza la inscripción.',
            'email.required_without' => 'Indica un correo electrónico o un teléfono de contacto.',
            'telefono.required_without' => 'Indica un correo electrónico o un teléfono de contacto.',
        ];
    }

    private function esMenorDeCatorce(): bool
    {
        $fecha = $this->input('fecha_nacimiento');
        if (! is_string($fecha) || strtotime($fecha) === false) {
            return false;
        }

        return Carbon::parse($fecha)->diffInYears(Carbon::today(), true) < self::EDAD_CONSENTIMIENTO;
    }
}
