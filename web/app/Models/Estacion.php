<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $anio_cofrade_id
 * @property Carbon|null $fecha
 * @property string|null $hora_salida
 * @property string|null $hora_entrada
 * @property string|null $observaciones
 * @property int|null $movimiento_id
 * @property Carbon|null $solicitudes_desde
 * @property Carbon|null $solicitudes_hasta
 * @property string|null $itinerario
 * @property-read AnioCofrade $anioCofrade
 * @property-read Movimiento|null $movimiento
 */
#[Table('estaciones')]
#[Fillable(['anio_cofrade_id', 'fecha', 'hora_salida', 'hora_entrada', 'observaciones', 'movimiento_id', 'solicitudes_desde', 'solicitudes_hasta', 'itinerario'])]
class Estacion extends Model
{
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'solicitudes_desde' => 'date',
            'solicitudes_hasta' => 'date',
        ];
    }

    public function solicitudesAbiertas(?Carbon $hoy = null): bool
    {
        $hoy ??= Carbon::today();

        return $this->solicitudes_desde !== null
            && $hoy->gte($this->solicitudes_desde)
            && ($this->solicitudes_hasta === null || $hoy->lte($this->solicitudes_hasta));
    }

    public function hora(string $campo): ?string
    {
        $valor = $this->getAttribute($campo);

        return is_string($valor) && $valor !== '' ? substr($valor, 0, 5) : null;
    }

    /** @return list<array{hora: ?string, lugar: string}> */
    public function puntosItinerario(): array
    {
        $puntos = [];
        foreach (preg_split('/\R/u', (string) $this->itinerario) ?: [] as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }
            if (preg_match('/^(\d{1,2})[:.h](\d{2})\s*[-–·]?\s*(.+)$/u', $linea, $partes) === 1) {
                $puntos[] = ['hora' => sprintf('%02d:%s', (int) $partes[1], $partes[2]), 'lugar' => trim($partes[3])];
            } else {
                $puntos[] = ['hora' => null, 'lugar' => $linea];
            }
        }

        return $puntos;
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioCofrade(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class);
    }

    /** @return BelongsTo<Movimiento, $this> */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }

    /** @return HasMany<Papeleta, $this> */
    public function papeletas(): HasMany
    {
        return $this->hasMany(Papeleta::class);
    }
}
