<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $hermano_a_id
 * @property int $hermano_b_id
 * @property-read Hermano|null $hermanoA
 * @property-read Hermano|null $hermanoB
 */
#[Table('duplicados_descartados')]
#[Fillable(['hermano_a_id', 'hermano_b_id'])]
class DuplicadoDescartado extends Model
{
    /** @return BelongsTo<Hermano, $this> */
    public function hermanoA(): BelongsTo
    {
        return $this->belongsTo(Hermano::class, 'hermano_a_id');
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermanoB(): BelongsTo
    {
        return $this->belongsTo(Hermano::class, 'hermano_b_id');
    }
}
