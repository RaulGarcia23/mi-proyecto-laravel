<?php

namespace App\Services;

use App\DAO\Contracts\MiembroJuntaDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\DTO\Etiqueta;
use App\DTO\FiltroHermanos;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\MiembroJunta;
use App\Models\Reunion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection as ColeccionBase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ActaService
{
    public function __construct(
        private readonly ReunionDaoInterface $reuniones,
        private readonly MiembroJuntaDaoInterface $junta,
        private readonly ReunionService $reunionService,
        private readonly EtiquetaService $etiquetas,
    ) {}

    /** @return array{preside: ?string, secretario: ?string, cargo_preside: string, cargo_secretario: string} */
    public function firmantesSugeridos(Reunion $reunion): array
    {
        $miembros = $this->junta->deAnio($reunion->anioCofrade);
        $preside = $reunion->preside ?? $this->miembroConCargo($miembros, 'president');
        $secretario = $reunion->secretario ?? $this->miembroConCargo($miembros, 'secretar');

        return [
            'preside' => $preside,
            'secretario' => $secretario,
            'cargo_preside' => $this->cargoFirmante($miembros, $preside, 'president', 'Presidente/a'),
            'cargo_secretario' => $this->cargoFirmante($miembros, $secretario, 'secretar', 'Secretario/a'),
        ];
    }

    /** @return array{preside: ?string, secretario: ?string, cargo_preside: string, cargo_secretario: string} */
    public function firmantesDeAnio(AnioCofrade $anio): array
    {
        $miembros = $this->junta->deAnio($anio);
        $preside = $this->miembroConCargo($miembros, 'president');
        $secretario = $this->miembroConCargo($miembros, 'secretar');

        return [
            'preside' => $preside,
            'secretario' => $secretario,
            'cargo_preside' => $this->cargoFirmante($miembros, $preside, 'president', 'Presidente/a'),
            'cargo_secretario' => $this->cargoFirmante($miembros, $secretario, 'secretar', 'Secretario/a'),
        ];
    }

    /** @return array{nombre: ?string, cargo: string} */
    public function tesoreroDeAnio(AnioCofrade $anio): array
    {
        $miembros = $this->junta->deAnio($anio);
        $nombre = $this->miembroConCargo($miembros, 'tesor');

        return ['nombre' => $nombre, 'cargo' => $this->cargoFirmante($miembros, $nombre, 'tesor', 'Tesorero/a')];
    }

    /** @return list<array{nombre: string, cargo: string}> */
    public function miembrosJunta(AnioCofrade $anio): array
    {
        return $this->junta->deAnio($anio)
            ->map(fn (MiembroJunta $m) => ['nombre' => $m->nombre_mostrado, 'cargo' => $m->cargo->nombre])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int|string, array<string, mixed>>  $puntos
     */
    public function guardar(Reunion $reunion, array $datos, array $puntos): Reunion
    {
        $this->reunionService->comprobarEditable($reunion);

        if (($datos['estado_acta'] ?? null) !== 'aprobada') {
            $datos['fecha_aprobacion'] = null;
        }

        $contenido = [];
        foreach ($puntos as $id => $punto) {
            $contenido[(int) $id] = [
                'desarrollo' => self::textoONulo($punto['desarrollo'] ?? null),
                'acuerdo' => self::textoONulo($punto['acuerdo'] ?? null),
            ];
        }

        return DB::transaction(function () use ($reunion, $datos, $contenido) {
            $reunion = $this->reuniones->actualizar($reunion, Arr::only($datos, [
                'numero_acta', 'convocatoria_celebrada', 'hora_inicio', 'hora_fin', 'preside', 'secretario', 'estado_acta', 'fecha_aprobacion',
            ]));
            $this->reuniones->guardarContenidoPuntos($reunion, $contenido);

            return $reunion;
        });
    }

    public function reabrir(Reunion $reunion): Reunion
    {
        if (! $reunion->actaAprobada()) {
            throw new ReglaNegocioException('El acta no está aprobada.');
        }

        return $this->reuniones->actualizar($reunion, ['estado_acta' => 'pendiente', 'fecha_aprobacion' => null]);
    }

    /** @return Collection<int, Reunion> */
    public function libro(int $anioCofradeId, string $libro): Collection
    {
        return $this->reuniones->actasDeLibro($anioCofradeId, Reunion::tiposDeLibro($libro));
    }

    /** @return ColeccionBase<int, Etiqueta> */
    public function destinatariosConvocatoria(): ColeccionBase
    {
        return $this->etiquetas->generar(new FiltroHermanos, 'familia');
    }

    /** @param Collection<int, MiembroJunta> $miembros */
    private function miembroConCargo(Collection $miembros, string $raiz): ?string
    {
        $miembro = $miembros->first(fn (MiembroJunta $m) => Str::startsWith(self::normalizar($m->cargo->nombre), $raiz));

        return $miembro?->nombre_mostrado;
    }

    /** @param Collection<int, MiembroJunta> $miembros */
    private function cargoFirmante(Collection $miembros, ?string $nombre, string $raiz, string $titulo): string
    {
        $miembro = $nombre === null ? null : $miembros->first(fn (MiembroJunta $m) => self::normalizar($m->nombre_mostrado) === self::normalizar($nombre));
        if ($miembro === null) {
            return $titulo;
        }

        $cargo = self::normalizar($miembro->cargo->nombre);

        return match (true) {
            Str::startsWith($cargo, $raiz) => $titulo,
            Str::startsWith($cargo, 'vice'.$raiz) => 'Vice'.Str::lcfirst($titulo),
            default => $titulo.' en funciones',
        };
    }

    private static function normalizar(string $texto): string
    {
        return Str::lower(Str::ascii(trim($texto)));
    }

    private static function textoONulo(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }
}
