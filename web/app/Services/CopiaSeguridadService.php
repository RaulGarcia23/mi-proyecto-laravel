<?php

namespace App\Services;

use App\DAO\Contracts\ActividadDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use ZipArchive;

class CopiaSeguridadService
{
    public const CARPETA_AUTOMATICAS = 'copias';

    private const TABLAS_SIN_DATOS = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public function __construct(
        private readonly ActividadDaoInterface $actividad,
        private readonly AlmacenamientoService $almacenamiento,
    ) {}

    public function crearAutomatica(): string
    {
        $temporal = $this->generar(config('resucitado.copias.contrasena') ?: null);
        $nombre = 'copia-'.now()->format('Y-m-d-His').'.zip';
        $disco = Storage::disk('local');

        try {
            $origen = fopen($temporal, 'rb') ?: throw new ReglaNegocioException('No se ha podido leer la copia.');
            $disco->writeStream(self::CARPETA_AUTOMATICAS.'/'.$nombre, $origen);
            if (is_resource($origen)) {
                fclose($origen);
            }
        } finally {
            @unlink($temporal);
        }

        $conservar = max(1, (int) config('resucitado.copias.conservar', 8));
        foreach (array_slice($this->automaticas(), $conservar) as $antigua) {
            $disco->delete(self::CARPETA_AUTOMATICAS.'/'.$antigua['nombre']);
        }

        activity('copias')->withProperties(['automatica' => true, 'fichero' => $nombre])->log('Copia automática creada');
        AvisoService::invalidar();

        return $nombre;
    }

    /** @return list<array{nombre: string, tamano: int, fecha: Carbon}> */
    public function automaticas(): array
    {
        $disco = Storage::disk('local');
        $copias = [];
        foreach ($disco->files(self::CARPETA_AUTOMATICAS) as $fichero) {
            $nombre = basename($fichero);
            if (self::nombreValido($nombre)) {
                $copias[] = ['nombre' => $nombre, 'tamano' => $disco->size($fichero), 'fecha' => Carbon::createFromTimestamp($disco->lastModified($fichero))];
            }
        }
        usort($copias, fn (array $a, array $b) => strcmp($b['nombre'], $a['nombre']));

        return $copias;
    }

    public function rutaAutomatica(string $nombre): ?string
    {
        $relativa = self::CARPETA_AUTOMATICAS.'/'.$nombre;

        return self::nombreValido($nombre) && Storage::disk('local')->exists($relativa) ? Storage::disk('local')->path($relativa) : null;
    }

    public function eliminarAutomatica(string $nombre): void
    {
        if (self::nombreValido($nombre)) {
            Storage::disk('local')->delete(self::CARPETA_AUTOMATICAS.'/'.$nombre);
        }
    }

    public function ultimaCopia(): ?Carbon
    {
        $fechas = array_filter([
            $this->automaticas()[0]['fecha'] ?? null,
            $this->actividad->deRegistro('copias', 1)->first()?->created_at,
        ]);

        return $fechas === [] ? null : Carbon::parse(max(array_map(fn ($f) => $f->timestamp, $fechas)));
    }

    public function crearSiToca(): ?string
    {
        if (! config('resucitado.copias.automaticas')) {
            return null;
        }

        $ultima = $this->automaticas()[0]['fecha'] ?? null;
        if ($ultima !== null && $ultima->gt(now()->subDays((int) config('resucitado.copias.dias', 7)))) {
            return null;
        }

        return Cache::lock('copia-automatica', 900)->get(fn () => $this->crearAutomatica()) ?: null;
    }

    private static function nombreValido(string $nombre): bool
    {
        return preg_match('/^copia-\d{4}-\d{2}-\d{2}-\d{6}\.zip$/', $nombre) === 1;
    }

    /** @return Collection<int, Activity> */
    public function historial(): Collection
    {
        return $this->actividad->deRegistro('copias');
    }

    public function registrarDescarga(?User $usuario, bool $cifrada): void
    {
        activity('copias')->causedBy($usuario)->withProperties(['cifrada' => $cifrada])->log('Copia de seguridad descargada');
    }

    public function generar(?string $contrasena = null): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new ReglaNegocioException('El servidor no tiene activada la extensión zip de PHP (extension=zip en php.ini).');
        }

        $sql = (string) tempnam(sys_get_temp_dir(), 'sql');
        $zip = sys_get_temp_dir().DIRECTORY_SEPARATOR.'copia-'.Str::random(20).'.zip';
        $temporales = [];

        try {
            $this->volcarBaseDeDatos($sql);

            $archivo = new ZipArchive;
            if ($archivo->open($zip, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new ReglaNegocioException('No se ha podido crear el fichero de la copia.');
            }

            $archivo->addFile($sql, 'base-de-datos.sql');
            $archivo->addFromString('LEEME.txt', $this->leeme());

            $disco = Storage::disk('local');
            foreach ($disco->allFiles() as $fichero) {
                if (! str_starts_with(basename($fichero), '.') && ! str_starts_with($fichero, self::CARPETA_AUTOMATICAS.'/')) {
                    $archivo->addFile($disco->path($fichero), 'ficheros/'.$fichero);
                }
            }

            if (! $this->almacenamiento->esLocal()) {
                $remoto = $this->almacenamiento->disco();
                foreach ($remoto->allFiles() as $fichero) {
                    $origen = $remoto->readStream($fichero) ?? throw new ReglaNegocioException("No se ha podido descargar {$fichero} del almacenamiento.");
                    $temporal = (string) tempnam(sys_get_temp_dir(), 'fic');
                    $temporales[] = $temporal;
                    file_put_contents($temporal, $origen);
                    fclose($origen);
                    $archivo->addFile($temporal, 'ficheros/'.$fichero);
                }
            }

            $cifrar = $contrasena !== null && $contrasena !== '';
            for ($i = 0; $i < $archivo->numFiles; $i++) {
                $archivo->setCompressionIndex($i, ZipArchive::CM_DEFLATE, 9);
                if ($cifrar) {
                    $archivo->setEncryptionIndex($i, ZipArchive::EM_AES_256, (string) $contrasena);
                }
            }

            $archivo->close();
        } finally {
            @unlink($sql);
            foreach ($temporales as $temporal) {
                @unlink($temporal);
            }
        }

        return $zip;
    }

    public function volcarBaseDeDatos(string $destino): void
    {
        $conexion = DB::connection();
        $pdo = $conexion->getPdo();
        $mysql = in_array($conexion->getDriverName(), ['mysql', 'mariadb'], true);
        $salida = fopen($destino, 'wb') ?: throw new ReglaNegocioException('No se ha podido escribir la copia.');

        fwrite($salida, '-- Copia de seguridad de '.config('resucitado.nombre').' · '.now()->format('d/m/Y H:i')."\n");
        fwrite($salida, $mysql ? "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n" : "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n\n");

        foreach ($this->tablas($mysql) as $tabla => $creacion) {
            fwrite($salida, "DROP TABLE IF EXISTS `{$tabla}`;\n{$creacion};\n");

            if (in_array($tabla, self::TABLAS_SIN_DATOS, true)) {
                fwrite($salida, "\n");

                continue;
            }

            $bloque = [];
            $columnas = null;
            foreach ($conexion->table($tabla)->cursor() as $fila) {
                $fila = (array) $fila;
                $columnas ??= '(`'.implode('`, `', array_keys($fila)).'`)';
                $bloque[] = '('.implode(', ', array_map(fn ($v) => $this->valor($pdo, $v), array_values($fila))).')';

                if (count($bloque) === 200) {
                    fwrite($salida, "INSERT INTO `{$tabla}` {$columnas} VALUES\n".implode(",\n", $bloque).";\n");
                    $bloque = [];
                }
            }
            if ($bloque !== []) {
                fwrite($salida, "INSERT INTO `{$tabla}` {$columnas} VALUES\n".implode(",\n", $bloque).";\n");
            }
            fwrite($salida, "\n");
        }

        fwrite($salida, $mysql ? "SET FOREIGN_KEY_CHECKS=1;\n" : "COMMIT;\n");
        fclose($salida);
    }

    /** @return array<string, string> */
    private function tablas(bool $mysql): array
    {
        $conexion = DB::connection();
        $tablas = [];

        if ($mysql) {
            foreach ($conexion->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $fila) {
                $nombre = (string) array_values((array) $fila)[0];
                $creacion = (array) $conexion->selectOne("SHOW CREATE TABLE `{$nombre}`");
                $tablas[$nombre] = (string) ($creacion['Create Table'] ?? array_values($creacion)[1]);
            }
        } else {
            foreach ($conexion->select("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name") as $fila) {
                $tablas[(string) $fila->name] = (string) $fila->sql;
            }
        }

        return $tablas;
    }

    private function valor(\PDO $pdo, mixed $valor): string
    {
        return match (true) {
            $valor === null => 'NULL',
            is_bool($valor) => $valor ? '1' : '0',
            is_int($valor), is_float($valor) => (string) $valor,
            default => $pdo->quote((string) $valor),
        };
    }

    private function leeme(): string
    {
        $fecha = now()->format('d/m/Y H:i');
        $motor = DB::connection()->getDriverName();

        return <<<TXT
        Copia de seguridad · {$fecha}
        Motor de base de datos: {$motor}

        Contenido
        - base-de-datos.sql: todos los datos (hermanos, cuotas, tesorería, actas, inventario, usuarios...).
        - ficheros/: fotos de la junta y de los enseres, y facturas de tesorería.

        Cómo restaurarla (XAMPP / MySQL)
        1. Abre phpMyAdmin, selecciona la base de datos de la aplicación y usa «Importar» con base-de-datos.sql.
           Sustituye todas las tablas por las de la copia.
        2. Copia el contenido de la carpeta ficheros/ dentro de storage/app/private/ de la aplicación
           (o súbelo al bucket de Cloudflare R2 si la aplicación guarda allí los ficheros).
        3. Entra en la aplicación y comprueba que todo está bien.

        Guarda esta copia en un sitio seguro (contiene datos personales y bancarios).
        TXT;
    }
}
