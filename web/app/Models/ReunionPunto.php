<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $reunion_id
 * @property int $orden
 * @property string $titulo
 * @property string|null $desarrollo
 * @property string|null $acuerdo
 */
#[Table('reunion_puntos')]
#[Fillable(['reunion_id', 'orden', 'titulo', 'desarrollo', 'acuerdo'])]
class ReunionPunto extends Model
{
    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    /** @return BelongsTo<Reunion, $this> */
    public function reunion(): BelongsTo
    {
        return $this->belongsTo(Reunion::class);
    }
}
