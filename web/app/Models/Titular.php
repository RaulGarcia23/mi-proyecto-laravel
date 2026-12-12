<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nombre
 * @property string|null $subtitulo
 * @property string|null $autor
 * @property string|null $fecha_hechura
 * @property string|null $descripcion
 * @property string|null $imagen
 * @property int $orden
 */
#[Table('titulares')]
#[Fillable(['nombre', 'subtitulo', 'autor', 'fecha_hechura', 'descripcion', 'imagen', 'orden'])]
class Titular extends Model
{
    protected $attributes = [
        'orden' => 0,
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }
}
