<?php

namespace App\Models;

use App\Support\Texto;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $titulo
 * @property string $slug
 * @property string|null $resumen
 * @property string $cuerpo
 * @property string|null $imagen
 * @property bool $publicada
 * @property bool $destacada
 * @property Carbon|null $publicada_en
 * @property Carbon|null $created_at
 * @property-read Collection<int, NoticiaImagen> $imagenes
 */
#[Table('noticias')]
#[Fillable(['titulo', 'slug', 'resumen', 'cuerpo', 'imagen', 'publicada', 'destacada', 'publicada_en'])]
class Noticia extends Model
{
    protected $attributes = [
        'publicada' => false,
        'destacada' => false,
    ];

    protected function casts(): array
    {
        return [
            'publicada' => 'boolean',
            'destacada' => 'boolean',
            'publicada_en' => 'datetime',
        ];
    }

    public function visible(): bool
    {
        return $this->publicada && $this->publicada_en !== null && $this->publicada_en->lte(now());
    }

    public function entradilla(int $largo = 220): string
    {
        if ($this->resumen) {
            return $this->resumen;
        }

        $texto = html_entity_decode(strip_tags((string) $this->cuerpoHtml()), ENT_QUOTES | ENT_HTML5);

        return Str::limit(trim(preg_replace('/\s+/', ' ', $texto) ?? ''), $largo);
    }

    public function cuerpoHtml(): HtmlString
    {
        return Texto::markdown($this->cuerpo);
    }

    /** @return HasMany<NoticiaImagen, $this> */
    public function imagenes(): HasMany
    {
        return $this->hasMany(NoticiaImagen::class)->orderBy('orden')->orderBy('id');
    }
}
