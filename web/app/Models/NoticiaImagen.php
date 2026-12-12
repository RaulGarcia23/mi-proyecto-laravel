<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $noticia_id
 * @property string $ruta
 * @property int $orden
 * @property-read Noticia $noticia
 */
#[Table('noticia_imagenes')]
#[Fillable(['noticia_id', 'ruta', 'orden'])]
class NoticiaImagen extends Model
{
    protected function casts(): array
    {
        return ['orden' => 'integer'];
    }

    /** @return BelongsTo<Noticia, $this> */
    public function noticia(): BelongsTo
    {
        return $this->belongsTo(Noticia::class);
    }
}
