<?php

namespace App\Http\Requests;

use App\Models\Hermano;
use App\Rules\DniValido;
use App\Rules\IbanValido;
use App\Support\Dni;
use App\Support\Iban;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HermanoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => Dni::normalizar($this->input('dni')),
            'titular_dni' => Dni::normalizar($this->input('titular_dni')),
            'iban' => Iban::normalizar($this->input('iban')),
            'costalero' => $this->boolean('costalero'),
            'consentimiento_imagen' => $this->boolean('consentimiento_imagen'),
            'consentimiento_comunicaciones' => $this->boolean('consentimiento_comunicaciones'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return self::reglas($this->route('id') === null ? null : (int) $this->route('id'));
    }

    /** @return array<string, mixed> */
    public static function reglas(?int $id = null): array
    {
        return [
            'numero' => [$id ? 'required' : 'nullable', 'integer', 'min:1', 'max:999999', Rule::unique('hermanos', 'numero')->ignore($id)],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido1' => ['required', 'string', 'max:100'],
            'apellido2' => ['nullable', 'string', 'max:100'],
            'dni' => ['nullable', 'string', new DniValido],
            'sexo' => ['required', Rule::in(['H', 'M'])],
            'fecha_nacimiento' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s().-]{6,20}$/'],
            'telefono_fijo' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s().-]{6,20}$/'],
            'domicilio' => ['required', 'string', 'max:255'],
            'codigo_postal' => ['nullable', 'digits:5'],
            'localidad' => ['required', 'string', 'max:100'],
            'provincia' => ['required', 'string', 'max:100'],
            'cabeza_familia' => ['nullable', 'string', 'max:255'],
            'entidad_pago_id' => ['nullable', 'integer', 'exists:entidades_pago,id'],
            'iban' => ['nullable', 'string', new IbanValido],
            'bic' => ['nullable', 'string', 'regex:/^[A-Za-z]{6}[A-Za-z0-9]{2}([A-Za-z0-9]{3})?$/'],
            'titular_dni' => ['nullable', 'string', new DniValido],
            'titular_nombre' => ['nullable', 'string', 'max:150'],
            'fecha_mandato' => ['nullable', 'date', 'before_or_equal:today'],
            'costalero' => ['boolean'],
            'trono_id' => ['nullable', 'required_if:costalero,true', 'integer', 'exists:tronos,id'],
            'altura_cm' => ['nullable', 'integer', 'between:100,230'],
            'trabajadera' => ['nullable', 'integer', 'between:1,20'],
            'puesto_costalero' => ['nullable', Rule::in(array_keys(Hermano::PUESTOS_COSTALERO))],
            'consentimiento_fecha' => ['nullable', 'date', 'before_or_equal:today'],
            'consentimiento_imagen' => ['boolean'],
            'consentimiento_comunicaciones' => ['boolean'],
            'anio_alta_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'fecha_alta' => ['nullable', 'date', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'bautismo_parroquia' => ['nullable', 'string', 'max:150'],
            'bautismo_fecha' => ['nullable', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'bautismo_libro' => ['nullable', 'string', 'max:20'],
            'bautismo_folio' => ['nullable', 'string', 'max:20'],
            'bautismo_numero' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'numero' => 'número de hermano',
            'apellido1' => 'primer apellido',
            'apellido2' => 'segundo apellido',
            'dni' => 'DNI',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'codigo_postal' => 'código postal',
            'cabeza_familia' => 'cabeza de familia',
            'entidad_pago_id' => 'domicilio de pago',
            'iban' => 'IBAN',
            'bic' => 'BIC',
            'titular_dni' => 'DNI del titular',
            'titular_nombre' => 'titular de la cuenta',
            'fecha_mandato' => 'fecha de la orden de domiciliación',
            'trono_id' => 'trono',
            'altura_cm' => 'altura',
            'consentimiento_fecha' => 'fecha del consentimiento',
            'anio_alta_id' => 'año cofrade de alta',
            'fecha_alta' => 'fecha de alta',
            'telefono_fijo' => 'teléfono fijo',
            'bautismo_parroquia' => 'parroquia de bautismo',
            'bautismo_fecha' => 'fecha de bautismo',
            'bautismo_libro' => 'libro',
            'bautismo_folio' => 'folio',
            'bautismo_numero' => 'número de la partida',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return self::mensajes();
    }

    /** @return array<string, string> */
    public static function mensajes(): array
    {
        return [
            'trono_id.required_if' => 'Indica el trono del costalero.',
            'telefono.regex' => 'El teléfono no tiene un formato válido.',
            'telefono_fijo.regex' => 'El teléfono fijo no tiene un formato válido.',
            'bic.regex' => 'El BIC no tiene un formato válido.',
        ];
    }
}
