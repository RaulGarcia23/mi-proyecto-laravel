<?php

namespace App\Models;

use Database\Factories\AnioCofradeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $anio_inicio
 * @property bool $actual
 * @property-read string $nombre
 */
#[Table('anios_cofrades')]
#[Fillable(['anio_inicio', 'actual'])]
class AnioCofrade extends Model
{
    /** @use HasFactory<AnioCofradeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'anio_inicio' => 'integer',
            'actual' => 'boolean',
        ];
    }

    /** @return Attribute<string, never> */
    protected function nombre(): Attribute
    {
        return Attribute::get(fn (): string => $this->formatearNombre());
    }

    private function formatearNombre(): string
    {
        return $this->anio_inicio.'/'.str_pad((string) (($this->anio_inicio + 1) % 100), 2, '0', STR_PAD_LEFT);
    }

    public function fechaInicio(): Carbon
    {
        return Carbon::create($this->anio_inicio, (int) config('resucitado.mes_inicio_anio_cofrade', 9), 1)->startOfDay();
    }

    public function fechaFin(): Carbon
    {
        return $this->fechaInicio()->addYear()->subDay();
    }

    /** @return HasMany<Hermano, $this> */
    public function hermanosAlta(): HasMany
    {
        return $this->hasMany(Hermano::class, 'anio_alta_id');
    }

    /** @return HasOne<ImporteCuota, $this> */
    public function importeCuota(): HasOne
    {
        return $this->hasOne(ImporteCuota::class);
    }

    /** @return HasMany<MiembroJunta, $this> */
    public function miembrosJunta(): HasMany
    {
        return $this->hasMany(MiembroJunta::class);
    }

    /** @return HasMany<Reunion, $this> */
    public function reuniones(): HasMany
    {
        return $this->hasMany(Reunion::class);
    }
}
