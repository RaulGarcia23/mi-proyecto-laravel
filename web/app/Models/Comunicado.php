<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $titulo
 * @property string $texto
 * @property bool $importante
 * @property Carbon $visible_desde
 * @property Carbon|null $visible_hasta
 * @property int|null $user_id
 * @property-read User|null $autor
 */
#[Table('comunicados')]
#[Fillable(['titulo', 'texto', 'importante', 'visible_desde', 'visible_hasta', 'user_id'])]
class Comunicado extends Model
{
    protected function casts(): array
    {
        return [
            'importante' => 'boolean',
            'visible_desde' => 'date',
            'visible_hasta' => 'date',
        ];
    }

    public function vigente(?Carbon $hoy = null): bool
    {
        $hoy ??= Carbon::today();

        return $this->visible_desde->lte($hoy) && ($this->visible_hasta === null || $this->visible_hasta->gte($hoy));
    }

    /** @return BelongsTo<User, $this> */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
