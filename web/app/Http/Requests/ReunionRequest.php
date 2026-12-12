<?php

namespace App\Http\Requests;

use App\Models\Reunion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReunionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(array_keys(Reunion::TIPOS))],
            'fecha' => ['required', 'date'],
            'hora_primera' => ['nullable', 'date_format:H:i'],
            'hora_segunda' => ['nullable', 'date_format:H:i', 'after:hora_primera'],
            'titulo' => ['required', 'string', 'max:150'],
            'lugar' => ['nullable', 'string', 'max:150'],
            'preside' => ['nullable', 'string', 'max:150'],
            'secretario' => ['nullable', 'string', 'max:150'],
            'anio_cofrade_id' => ['nullable', 'integer', 'exists:anios_cofrades,id'],
            'orden_del_dia' => ['nullable', 'string', 'max:10000'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'anio_cofrade_id' => 'año cofrade',
            'titulo' => 'título',
            'hora_primera' => 'hora de primera convocatoria',
            'hora_segunda' => 'hora de segunda convocatoria',
            'orden_del_dia' => 'orden del día',
        ];
    }
}
