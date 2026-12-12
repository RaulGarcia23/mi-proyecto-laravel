<?php

namespace App\Services;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\CargoDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\MiembroJuntaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\Cargo;
use App\Models\MiembroJunta;
use App\Support\TipoImagen;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JuntaService
{
    public const CARPETA_FOTOS = 'junta';

    public function __construct(
        private readonly MiembroJuntaDaoInterface $miembros,
        private readonly HermanoDaoInterface $hermanos,
        private readonly CargoDaoInterface $cargos,
        private readonly AnioCofradeDaoInterface $anios,
        private readonly AlmacenamientoService $almacenamiento,
    ) {}

    /** @return Collection<int, MiembroJunta> */
    public function deAnio(AnioCofrade $anio): Collection
    {
        return $this->miembros->deAnio($anio);
    }

    /** @return list<array{cargo: Cargo, miembro: MiembroJunta|null}> */
    public function composicion(AnioCofrade $anio): array
    {
        $porCargo = $this->miembros->deAnio($anio)->keyBy('cargo_id');

        return $this->cargos->todos()
            ->map(fn (Cargo $cargo) => ['cargo' => $cargo, 'miembro' => $porCargo->get($cargo->id)])
            ->values()
            ->all();
    }

    public function anioAnterior(AnioCofrade $anio): ?AnioCofrade
    {
        $anterior = $this->anios->buscarPorAnioInicio($anio->anio_inicio - 1);

        return $anterior !== null && $this->miembros->deAnio($anterior)->isNotEmpty() ? $anterior : null;
    }

    public function copiarDeAnioAnterior(AnioCofrade $destino): int
    {
        $origen = $this->anioAnterior($destino) ?? throw new ReglaNegocioException('El año anterior no tiene junta registrada.');
        $ocupados = $this->miembros->deAnio($destino)->pluck('cargo_id')->all();
        $copiados = 0;

        DB::transaction(function () use ($origen, $destino, $ocupados, &$copiados) {
            foreach ($this->miembros->deAnio($origen) as $miembro) {
                if (in_array($miembro->cargo_id, $ocupados, true) || $miembro->nombre_mostrado === '') {
                    continue;
                }

                $this->miembros->crear([
                    'anio_cofrade_id' => $destino->id,
                    'cargo_id' => $miembro->cargo_id,
                    'hermano_id' => $miembro->hermano_id,
                    'nombre' => $miembro->nombre,
                    'foto' => $this->duplicarFoto($miembro->foto),
                ]);
                $copiados++;
            }
        });

        return $copiados;
    }

    public function obtener(int $id): MiembroJunta
    {
        return $this->miembros->obtenerPorId($id);
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos, ?UploadedFile $foto): MiembroJunta
    {
        $datos = $this->prepararDatos($datos);
        if ($foto !== null) {
            $datos['foto'] = $this->almacenamiento->guardar($foto, self::CARPETA_FOTOS, TipoImagen::Retrato);
        }

        try {
            return $this->miembros->crear($datos);
        } catch (UniqueConstraintViolationException) {
            $this->borrarFoto($datos['foto'] ?? null);
            throw new ReglaNegocioException('Ese cargo ya está asignado en el año cofrade seleccionado.');
        }
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(MiembroJunta $miembro, array $datos, ?UploadedFile $foto, bool $quitarFoto = false): MiembroJunta
    {
        $datos = $this->prepararDatos($datos);
        $fotoAnterior = $miembro->foto;

        if ($foto !== null) {
            $datos['foto'] = $this->almacenamiento->guardar($foto, self::CARPETA_FOTOS, TipoImagen::Retrato);
        } elseif ($quitarFoto) {
            $datos['foto'] = null;
        }

        try {
            $this->miembros->actualizar($miembro, $datos);
        } catch (UniqueConstraintViolationException) {
            throw new ReglaNegocioException('Ese cargo ya está asignado en el año cofrade seleccionado.');
        }

        if (array_key_exists('foto', $datos) && $fotoAnterior !== $datos['foto']) {
            $this->borrarFoto($fotoAnterior);
        }

        return $miembro;
    }

    public function eliminar(MiembroJunta $miembro): void
    {
        $foto = $miembro->foto;
        $this->miembros->eliminar($miembro);
        $this->borrarFoto($foto);
    }

    public function rutaFoto(MiembroJunta $miembro): ?string
    {
        return $this->almacenamiento->existe($miembro->foto) ? $miembro->foto : null;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function prepararDatos(array $datos): array
    {
        unset($datos['foto'], $datos['quitar_foto']);

        if (! empty($datos['hermano_id'])) {
            $hermano = $this->hermanos->obtenerPorId((int) $datos['hermano_id']);
            $datos['nombre'] = $hermano->nombre_completo;
        } else {
            $datos['hermano_id'] = null;
        }

        if (empty($datos['nombre'])) {
            throw new ReglaNegocioException('Indica un hermano o el nombre del miembro de la junta.');
        }

        return $datos;
    }

    private function borrarFoto(?string $ruta): void
    {
        $this->almacenamiento->borrar($ruta);
    }

    private function duplicarFoto(?string $ruta): ?string
    {
        if ($ruta === null || ! $this->almacenamiento->existe($ruta)) {
            return null;
        }

        $nueva = self::CARPETA_FOTOS.'/'.Str::random(40).'.'.pathinfo($ruta, PATHINFO_EXTENSION);

        return $this->almacenamiento->copiar($ruta, $nueva) ? $nueva : null;
    }
}
