<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TitularRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'subtitulo' => ['nullable', 'string', 'max:150'],
            'autor' => ['nullable', 'string', 'max:150'],
            'fecha_hechura' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'orden' => ['required', 'integer', 'between:0,999'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'quitar_imagen' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'subtitulo' => 'advocación',
            'fecha_hechura' => 'fecha de hechura',
            'descripcion' => 'descripción',
        ];
    }
}
