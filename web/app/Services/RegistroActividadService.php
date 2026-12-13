<?php

namespace App\Services;

use App\DAO\Contracts\ActividadDaoInterface;
use App\DAO\Contracts\UsuarioDaoInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class RegistroActividadService
{
    public const MODULOS = [
        'accesos' => 'Accesos a la gestión',
        'caridad' => 'Caridad',
        'copias' => 'Copias de seguridad',
        'cuotas' => 'Cuotas y remesas',
        'default' => 'General',
        'donativos' => 'Bienhechores',
        'enseres' => 'Enseres',
        'hermanos' => 'Hermanos',
        'loteria' => 'Lotería',
        'papeletas' => 'Papeletas de sitio',
        'portal' => 'Zona de hermanos',
        'tesoreria' => 'Tesorería',
        'tunicas' => 'Túnicas',
        'ventas' => 'Ventas',
    ];

    public const EVENTOS = ['created' => 'Alta', 'updated' => 'Modificación', 'deleted' => 'Eliminación'];

    public function __construct(
        private readonly ActividadDaoInterface $actividad,
        private readonly UsuarioDaoInterface $usuarios,
    ) {}

    /**
     * @param  array{modulo?: ?string, usuario?: ?int, desde?: ?string, hasta?: ?string, texto?: ?string}  $filtro
     * @return LengthAwarePaginator<int, Activity>
     */
    public function paginar(array $filtro): LengthAwarePaginator
    {
        return $this->actividad->paginar($filtro, 50);
    }

    /** @return array<string, string> */
    public function modulos(): array
    {
        $modulos = [];
        foreach ($this->actividad->modulos() as $clave) {
            $modulos[$clave] = self::nombreModulo($clave);
        }

        return $modulos;
    }

    /** @return Collection<int, User> */
    public function usuarios(): Collection
    {
        return $this->usuarios->todos()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public static function nombreModulo(?string $clave): string
    {
        return self::MODULOS[$clave ?? 'default'] ?? Str::ucfirst((string) $clave);
    }

    public static function quien(Activity $actividad): string
    {
        $autor = $actividad->causer;

        return match (true) {
            $autor instanceof User => $autor->name,
            $autor !== null && isset($autor->email) => 'Zona de hermanos ('.$autor->email.')',
            default => 'Sistema',
        };
    }

    public static function sobre(Activity $actividad): ?string
    {
        if ($actividad->subject_type === null) {
            return null;
        }

        return Str::headline(class_basename($actividad->subject_type)).' #'.$actividad->subject_id;
    }
}
