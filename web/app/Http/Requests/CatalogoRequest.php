<?php

namespace App\Http\Requests;

use App\Services\Catalogos\CatalogoRegistro;
use App\Support\Iban;
use Illuminate\Foundation\Http\FormRequest;

class CatalogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $definicion = app(CatalogoRegistro::class)->obtener((string) $this->route('catalogo'));

        return (bool) $this->user()?->can($definicion->permiso);
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('catalogo') === 'anios') {
            $this->merge(['actual' => $this->boolean('actual')]);
        }

        if ($this->has('iban')) {
            $this->merge(['iban' => Iban::normalizar($this->input('iban'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $definicion = app(CatalogoRegistro::class)->obtener((string) $this->route('catalogo'));
        $id = $this->route('id');

        return ($definicion->reglas)($id === null ? null : (int) $id);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $definicion = app(CatalogoRegistro::class)->obtener((string) $this->route('catalogo'));

        return array_map(fn (array $campo) => mb_strtolower($campo['etiqueta']), $definicion->campos);
    }
}
