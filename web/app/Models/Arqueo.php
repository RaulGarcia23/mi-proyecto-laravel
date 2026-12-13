<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $cuenta_id
 * @property Carbon $fecha
 * @property string $contado
 * @property string $saldo
 * @property string|null $observaciones
 * @property int|null $user_id
 * @property Carbon|null $created_at
 * @property-read Cuenta $cuenta
 * @property-read User|null $autor
 */
#[Table('arqueos')]
#[Fillable(['cuenta_id', 'fecha', 'contado', 'saldo', 'observaciones', 'user_id'])]
class Arqueo extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'contado' => 'decimal:2',
            'saldo' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('tesoreria')
            ->logOnly(['cuenta_id', 'fecha', 'contado', 'saldo', 'observaciones'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function diferencia(): float
    {
        return round((float) $this->contado - (float) $this->saldo, 2);
    }

    /** @return BelongsTo<Cuenta, $this> */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }

    /** @return BelongsTo<User, $this> */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
