<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BajaHermanoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'fecha_baja' => ['required', 'date', 'before_or_equal:today'],
            'causa_baja_id' => ['required', 'integer', 'exists:causas_baja,id'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['fecha_baja' => 'fecha de baja', 'causa_baja_id' => 'motivo de baja'];
    }
}
