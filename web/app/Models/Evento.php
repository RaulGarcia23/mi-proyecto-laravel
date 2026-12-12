<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $titulo
 * @property string $tipo
 * @property Carbon $inicio
 * @property Carbon|null $fin
 * @property bool $todo_el_dia
 * @property string|null $lugar
 * @property string|null $descripcion
 * @property bool $publico
 */
#[Table('eventos')]
#[Fillable(['titulo', 'tipo', 'inicio', 'fin', 'todo_el_dia', 'lugar', 'descripcion', 'publico'])]
class Evento extends Model
{
    public const TIPOS = [
        'culto' => 'Culto',
        'procesion' => 'Procesión / salida',
        'ensayo' => 'Ensayo',
        'reunion' => 'Reunión',
        'convivencia' => 'Convivencia',
        'caridad' => 'Caridad',
        'otro' => 'Otro',
    ];

    public const COLORES = [
        'culto' => 'primary',
        'procesion' => 'danger',
        'ensayo' => 'warning',
        'reunion' => 'info',
        'convivencia' => 'success',
        'caridad' => 'success',
        'otro' => 'secondary',
    ];

    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fin' => 'datetime',
            'todo_el_dia' => 'boolean',
            'publico' => 'boolean',
        ];
    }
}
