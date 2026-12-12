<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $clave
 * @property string|null $valor
 */
#[Table('ajustes')]
#[Fillable(['clave', 'valor'])]
class Ajuste extends Model
{
    protected $primaryKey = 'clave';

    protected $keyType = 'string';

    public $incrementing = false;
}
