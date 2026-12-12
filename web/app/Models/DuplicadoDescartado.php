<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $hermano_a_id
 * @property int $hermano_b_id
 */
#[Table('duplicados_descartados')]
#[Fillable(['hermano_a_id', 'hermano_b_id'])]
class DuplicadoDescartado extends Model {}
