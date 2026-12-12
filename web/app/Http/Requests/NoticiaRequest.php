<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NoticiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'publicada' => $this->boolean('publicada'),
            'destacada' => $this->boolean('destacada'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'resumen' => ['nullable', 'string', 'max:300'],
            'cuerpo' => ['required', 'string', 'max:30000'],
            'publicada' => ['boolean'],
            'destacada' => ['boolean'],
            'publicada_en' => ['nullable', 'date'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'quitar_imagen' => ['boolean'],
            'galeria' => ['nullable', 'array', 'max:12'],
            'galeria.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'quitar_galeria' => ['nullable', 'array'],
            'quitar_galeria.*' => ['integer'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'titulo' => 'título',
            'cuerpo' => 'texto de la noticia',
            'publicada_en' => 'fecha de publicación',
            'galeria' => 'galería',
            'galeria.*' => 'foto de la galería',
        ];
    }
}
