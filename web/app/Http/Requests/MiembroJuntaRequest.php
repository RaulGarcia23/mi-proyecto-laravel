<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MiembroJuntaRequest extends FormRequest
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
            'cargo_id' => ['required', 'integer', 'exists:cargos,id'],
            'hermano_id' => ['nullable', 'integer', 'exists:hermanos,id'],
            'nombre' => ['nullable', 'required_without:hermano_id', 'string', 'max:255'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'quitar_foto' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['anio_cofrade_id' => 'año cofrade', 'cargo_id' => 'cargo', 'hermano_id' => 'hermano'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['nombre.required_without' => 'Selecciona un hermano o escribe el nombre.'];
    }
}
