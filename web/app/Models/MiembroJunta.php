<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $anio_cofrade_id
 * @property int $cargo_id
 * @property int|null $hermano_id
 * @property string|null $nombre
 * @property string|null $foto
 * @property-read string $nombre_mostrado
 * @property-read string $iniciales
 * @property-read Hermano|null $hermano
 * @property-read Cargo $cargo
 * @property-read AnioCofrade $anioCofrade
 */
#[Table('junta_directiva')]
#[Fillable(['anio_cofrade_id', 'cargo_id', 'hermano_id', 'nombre', 'foto'])]
class MiembroJunta extends Model
{
    /** @return Attribute<string, never> */
    protected function nombreMostrado(): Attribute
    {
        return Attribute::get(fn (): string => $this->hermano->nombre_completo ?? (string) $this->nombre);
    }

    /** @return Attribute<string, never> */
    protected function iniciales(): Attribute
    {
        return Attribute::get(fn (): string => $this->calcularIniciales());
    }

    private function calcularIniciales(): string
    {
        $palabras = preg_split('/\s+/u', trim($this->nombre_mostrado), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($palabras) < 2) {
            return mb_strtoupper(mb_substr($palabras[0] ?? '', 0, 1));
        }

        return mb_strtoupper(mb_substr($palabras[0], 0, 1).mb_substr($palabras[max(1, count($palabras) - 2)], 0, 1));
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioCofrade(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class);
    }

    /** @return BelongsTo<Cargo, $this> */
    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class);
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }
}
