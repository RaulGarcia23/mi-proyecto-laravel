<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImporteCuotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'importe_mayor' => ['required', 'numeric', 'between:0,9999.99'],
            'importe_menor' => ['required', 'numeric', 'between:0,9999.99'],
            'edad_mayoria' => ['required', 'integer', 'between:1,99'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'anio_cofrade_id' => 'año cofrade',
            'importe_mayor' => 'importe para mayores',
            'importe_menor' => 'importe para menores',
            'edad_mayoria' => 'edad de mayoría',
        ];
    }
}
