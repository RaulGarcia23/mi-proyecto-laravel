<?php

namespace App\Http\Requests;

use App\Models\Reunion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'numero_acta' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'convocatoria_celebrada' => ['nullable', Rule::in(array_keys(Reunion::CONVOCATORIAS))],
            'hora_inicio' => ['nullable', 'date_format:H:i'],
            'hora_fin' => ['nullable', 'date_format:H:i'],
            'preside' => ['nullable', 'string', 'max:150'],
            'secretario' => ['nullable', 'string', 'max:150'],
            'estado_acta' => ['required', Rule::in(array_keys(Reunion::ESTADOS_ACTA))],
            'fecha_aprobacion' => ['nullable', 'required_if:estado_acta,aprobada', 'date'],
            'puntos' => ['nullable', 'array'],
            'puntos.*.desarrollo' => ['nullable', 'string', 'max:20000'],
            'puntos.*.acuerdo' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'numero_acta' => 'número de acta',
            'convocatoria_celebrada' => 'convocatoria',
            'hora_inicio' => 'hora de inicio',
            'hora_fin' => 'hora de finalización',
            'preside' => 'presidente/a',
            'secretario' => 'secretario/a',
            'estado_acta' => 'estado del acta',
            'fecha_aprobacion' => 'fecha de aprobación',
            'puntos.*.desarrollo' => 'desarrollo',
            'puntos.*.acuerdo' => 'acuerdo',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['fecha_aprobacion.required_if' => 'Indica la fecha en que se aprobó el acta.'];
    }
}
