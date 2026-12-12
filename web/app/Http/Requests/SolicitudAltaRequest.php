<?php

namespace App\Http\Requests;

use App\Rules\DniValido;
use App\Rules\IbanValido;
use App\Support\Dni;
use App\Support\Iban;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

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
            'iban' => Iban::normalizar($this->input('iban')),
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
            'apellido2' => ['required', 'string', 'max:100'],
            'dni' => ['nullable', Rule::requiredIf(fn () => ! $this->esMenorDeCatorce()), 'string', new DniValido],
            'sexo' => $reglas['sexo'],
            'fecha_nacimiento' => $reglas['fecha_nacimiento'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'telefono' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s().-]{6,20}$/'],
            'telefono_fijo' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s().-]{6,20}$/'],
            'domicilio' => $reglas['domicilio'],
            'codigo_postal' => ['required', 'digits:5'],
            'localidad' => $reglas['localidad'],
            'provincia' => $reglas['provincia'],
            'bautismo_parroquia' => ['required', 'string', 'max:150'],
            'bautismo_fecha' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:fecha_nacimiento'],
            'bautismo_libro' => ['required', 'string', 'max:20'],
            'bautismo_folio' => ['required', 'string', 'max:20'],
            'bautismo_numero' => ['required', 'string', 'max:20'],
            'iban' => ['nullable', 'string', new IbanValido],
            'titular_nombre' => ['nullable', 'required_with:iban', 'string', 'max:150'],
            'password' => ['required', 'confirmed', Password::defaults()],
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
            'telefono' => 'teléfono móvil',
            'email' => 'correo electrónico',
            'tutor' => 'padre, madre o tutor',
            'telefono_fijo' => 'teléfono fijo',
            'bautismo_parroquia' => 'parroquia de bautismo',
            'bautismo_fecha' => 'fecha de bautismo',
            'bautismo_libro' => 'libro',
            'bautismo_folio' => 'folio',
            'bautismo_numero' => 'número de la partida',
            'iban' => 'IBAN',
            'titular_nombre' => 'titular de la cuenta',
            'password' => 'contraseña',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return HermanoRequest::mensajes() + [
            'acepto_privacidad.accepted' => 'Tienes que aceptar la política de privacidad.',
            'tutor.required' => 'Para menores de 14 años indica el nombre del padre, madre o tutor que autoriza la inscripción.',
            'dni.required' => 'Indica el DNI (solo puede faltar en menores de 14 años).',
            'bautismo_fecha.after_or_equal' => 'La fecha de bautismo no puede ser anterior a la de nacimiento.',
            'telefono_fijo.regex' => 'El teléfono fijo no tiene un formato válido.',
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
