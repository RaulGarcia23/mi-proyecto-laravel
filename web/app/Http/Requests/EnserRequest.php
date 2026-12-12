<?php

namespace App\Http\Requests;

use App\Models\Enser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['visible_web' => $this->boolean('visible_web')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'codigo' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'nombre' => ['required', 'string', 'max:150'],
            'categoria' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'ubicacion' => ['nullable', 'string', 'max:150'],
            'estado' => ['required', Rule::in(array_keys(Enser::ESTADOS))],
            'cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
            'fecha_adquisicion' => ['nullable', 'date', 'before_or_equal:today'],
            'valor' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'procedencia' => ['nullable', 'string', 'max:150'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'quitar_foto' => ['boolean'],
            'visible_web' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'codigo' => 'código',
            'categoria' => 'categoría',
            'descripcion' => 'descripción',
            'ubicacion' => 'ubicación',
            'fecha_adquisicion' => 'fecha de adquisición',
            'valor' => 'valor estimado',
        ];
    }
}
