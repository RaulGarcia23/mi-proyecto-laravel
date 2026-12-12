<?php

namespace App\Services\Importacion;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\CargoDaoInterface;
use App\DAO\Contracts\CatalogoDaoInterface;
use App\DAO\Contracts\CausaBajaDaoInterface;
use App\DAO\Contracts\EntidadPagoDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\ImporteCuotaDaoInterface;
use App\DAO\Contracts\MiembroJuntaDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\DAO\Contracts\TronoDaoInterface;
use App\DTO\ResultadoImportacion;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Models\Reunion;
use App\Services\AnioCofradeService;
use App\Support\Dni;
use App\Support\Iban;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Facades\Activity;
use Throwable;

class ImportadorAccess
{
    public const FICHEROS = [
        'anios' => 'anios.json',
        'tronos' => 'tronos.json',
        'causas_baja' => 'causas_baja.json',
        'cargos' => 'cargos.json',
        'domicilios_pago' => 'domicilios_pago.json',
        'importe_cuotas' => 'importe_cuotas.json',
        'hermanos' => 'hermanos.json',
        'junta' => 'junta.json',
        'reuniones' => 'reuniones.json',
        'asistentes' => 'asistentes.json',
    ];

    private const PROVINCIAS = [
        'jaen' => 'Jaén', 'cordoba' => 'Córdoba', 'granada' => 'Granada', 'malaga' => 'Málaga',
        'sevilla' => 'Sevilla', 'cadiz' => 'Cádiz', 'almeria' => 'Almería', 'huelva' => 'Huelva',
        'valencia' => 'Valencia', 'madrid' => 'Madrid', 'barcelona' => 'Barcelona',
    ];

    private const ANIO_FECHA_RELLENO = 1901;

    private ResultadoImportacion $resultado;

    /** @var array<int, AnioCofrade> */
    private array $aniosPorInicio = [];

    /** @var array<string, int> */
    private array $hermanosPorNombre = [];

    /** @var array<int, Hermano> */
    private array $hermanosPorNumero = [];

    public function __construct(
        private readonly AnioCofradeDaoInterface $anios,
        private readonly TronoDaoInterface $tronos,
        private readonly CausaBajaDaoInterface $causasBaja,
        private readonly CargoDaoInterface $cargos,
        private readonly EntidadPagoDaoInterface $entidadesPago,
        private readonly ImporteCuotaDaoInterface $importes,
        private readonly HermanoDaoInterface $hermanos,
        private readonly MiembroJuntaDaoInterface $junta,
        private readonly ReunionDaoInterface $reuniones,
        private readonly AnioCofradeService $anioCofradeService,
    ) {}

    public function importar(string $directorio): ResultadoImportacion
    {
        $tablas = $this->leer($directorio);

        if ($this->hermanos->siguienteNumero() > 1) {
            throw new ReglaNegocioException('La base de datos ya contiene hermanos. Usa una base de datos vacía (php artisan migrate:fresh --seed).');
        }

        $this->resultado = new ResultadoImportacion;
        $this->aniosPorInicio = [];
        $this->hermanosPorNombre = [];
        $this->hermanosPorNumero = [];

        Activity::withoutLogging(fn () => DB::transaction(function () use ($tablas) {
            $this->importarCatalogos($tablas);
            $this->importarAnios($tablas['anios']);
            $this->importarImporteCuotas($tablas['importe_cuotas']);
            $this->importarHermanos($tablas['hermanos']);
            $this->importarJunta($tablas['junta']);
            $this->importarReuniones($tablas['reuniones'], $tablas['asistentes']);
        }));

        return $this->resultado;
    }

    /** @return array<string, list<array<string, mixed>>> */
    private function leer(string $directorio): array
    {
        if (! is_dir($directorio)) {
            throw new ReglaNegocioException("No existe el directorio {$directorio}.");
        }

        $tablas = [];
        foreach (self::FICHEROS as $clave => $fichero) {
            $ruta = rtrim($directorio, '\\/').DIRECTORY_SEPARATOR.$fichero;
            if (! is_file($ruta)) {
                if ($clave === 'hermanos') {
                    throw new ReglaNegocioException("Falta el fichero obligatorio {$fichero}.");
                }
                $tablas[$clave] = [];

                continue;
            }

            $contenido = (string) file_get_contents($ruta);
            $contenido = str_starts_with($contenido, "\xEF\xBB\xBF") ? substr($contenido, 3) : $contenido;
            $json = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
            $tablas[$clave] = array_is_list($json) ? $json : [$json];
        }

        return $tablas;
    }

    /** @param array<string, list<array<string, mixed>>> $tablas */
    private function importarCatalogos(array $tablas): void
    {
        foreach ($tablas['tronos'] as $fila) {
            $this->catalogo($this->tronos, $this->texto($fila['Trono'] ?? null), 'tronos');
        }

        foreach ($tablas['causas_baja'] as $fila) {
            $this->catalogo($this->causasBaja, $this->texto($fila['Campo1'] ?? null), 'causas_baja');
        }

        foreach ($tablas['cargos'] as $fila) {
            $nombre = $this->texto($fila['Cargo'] ?? null);
            if ($nombre === null || $this->buscarNormalizado($this->cargos, $nombre) !== null) {
                continue;
            }
            $this->cargos->crear(['nombre' => $nombre, 'orden' => (float) str_replace(',', '.', (string) ($fila['Orden'] ?? 0))]);
            $this->resultado->sumar('cargos');
        }

        foreach ($tablas['domicilios_pago'] as $fila) {
            $nombre = $this->texto($fila['Domicilio de Pago'] ?? null);
            if ($nombre === null) {
                continue;
            }
            $datos = [
                'nombre' => $nombre,
                'localidad' => $this->texto($fila['Localidad Entidad'] ?? null),
                'entidad' => $this->digitos($fila['Entidad'] ?? null, 4),
                'sucursal' => $this->digitos($fila['Sucursal'] ?? null, 4),
            ];
            $existe = $this->entidadesPago->todos()->contains(fn ($e) => $this->claveCatalogo($e->nombre) === $this->claveCatalogo($nombre)
                && $e->localidad === $datos['localidad'] && $e->entidad === $datos['entidad'] && $e->sucursal === $datos['sucursal']);
            if ($existe) {
                continue;
            }
            $this->entidadesPago->crear($datos);
            $this->resultado->sumar('domicilios_pago');
        }
    }

    /** @param list<array<string, mixed>> $filas */
    private function importarAnios(array $filas): void
    {
        foreach ($filas as $fila) {
            $codigo = $this->texto($fila['AÑO COFRADE'] ?? null);
            $inicio = $codigo === null ? null : $this->anioDesdeCodigo($codigo);
            if ($inicio === null) {
                $this->resultado->avisar("Año cofrade con formato desconocido en el catálogo: '{$codigo}'.");

                continue;
            }
            $this->anio($inicio, false);
        }

        $mayor = max(array_keys($this->aniosPorInicio) ?: [0]);
        if ($mayor > 0) {
            $this->anios->marcarComoActual($this->aniosPorInicio[$mayor]);
        }
    }

    /** @param list<array<string, mixed>> $filas */
    private function importarImporteCuotas(array $filas): void
    {
        $fila = $filas[0] ?? null;
        $actual = $this->anios->actual();
        if ($fila === null || $actual === null) {
            return;
        }

        $this->importes->guardarPara($actual, [
            'importe_mayor' => (float) ($fila['Mayor'] ?? 0),
            'importe_menor' => (float) ($fila['Menor'] ?? 0),
            'edad_mayoria' => (int) config('resucitado.edad_mayoria', 18),
        ]);
        $this->resultado->sumar('importes_cuota');
    }

    /** @param list<array<string, mixed>> $filas */
    private function importarHermanos(array $filas): void
    {
        usort($filas, fn (array $a, array $b) => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
        $dnisInvalidos = 0;
        $dnisCompletados = 0;
        $dnisRelleno = 0;
        $fechasDesconocidas = [];

        foreach ($filas as $fila) {
            $idAccess = (int) ($fila['id'] ?? 0);
            $numero = (int) ($fila['Hermano'] ?? 0);

            if ($numero <= 0) {
                $this->resultado->avisar("Ficha Access id {$idAccess} sin número de hermano: omitida.");
                $this->resultado->sumar('hermanos_omitidos');

                continue;
            }

            if (isset($this->hermanosPorNumero[$numero])) {
                $this->resultado->avisar("Ficha duplicada del hermano nº {$numero} (id Access {$idAccess}): omitida.");
                $this->resultado->sumar('hermanos_omitidos');

                continue;
            }

            $nacimiento = $this->fecha($fila['Fecha Nacimiento'] ?? null);
            if ($nacimiento !== null && $nacimiento->year <= self::ANIO_FECHA_RELLENO) {
                $fechasDesconocidas[] = $numero;
                $nacimiento = null;
            }

            [$anioAlta, $fechaAlta] = $this->altaDesde($this->texto($fila['Año Cofrade  Alta'] ?? null), $numero);
            $observaciones = $this->texto($fila['Observaciones'] ?? null);

            $dniOriginal = Dni::normalizar($this->texto($fila['DNIH'] ?? null));
            if ($dniOriginal !== null && preg_match('/^0+[A-Z]?$/', $dniOriginal) === 1) {
                $dnisRelleno++;
                $dniOriginal = null;
            }
            $dni = Dni::completarLetra($dniOriginal);
            if ($dni !== $dniOriginal) {
                $dnisCompletados++;
            }
            if ($dni !== null && ! Dni::esValido($dni)) {
                $dnisInvalidos++;
            }

            $email = $this->email($this->texto($fila['Correo Electronico'] ?? null));
            if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $observaciones = trim($observaciones."\nEmail original no válido: {$email}");
                $email = null;
            }

            $entidadPago = null;
            $nombreEntidad = $this->texto($fila['Domicilio de Pago'] ?? null);
            if ($nombreEntidad !== null) {
                $entidadPago = $this->entidadesPago->buscarCoincidente(
                    $nombreEntidad,
                    $this->digitos($fila['Entidad'] ?? null, 4),
                    $this->digitos($fila['Sucursal'] ?? null, 4),
                ) ?? $this->entidadesPago->crear(['nombre' => $nombreEntidad]);
            }

            $trono = ($nombreTrono = $this->texto($fila['Trono'] ?? null)) !== null
                ? $this->catalogo($this->tronos, $nombreTrono, 'tronos')
                : null;

            $hermano = $this->hermanos->crear([
                'numero' => $numero,
                'nombre' => (string) $this->texto($fila['Nombre de Pila'] ?? null),
                'apellido1' => (string) $this->texto($fila['Primer Apellido'] ?? null),
                'apellido2' => $this->texto($fila['Segundo Apellido'] ?? null),
                'dni' => $dni === null ? null : substr($dni, 0, 9),
                'sexo' => Str::startsWith(Str::lower((string) ($fila['Sexo'] ?? '')), 'm') ? 'M' : 'H',
                'fecha_nacimiento' => $nacimiento,
                'email' => $email,
                'telefono' => $this->texto($fila['Telefono'] ?? null) === null ? null : Str::limit((string) $this->texto($fila['Telefono']), 20, ''),
                'domicilio' => (string) $this->texto($fila['Domicilio'] ?? null),
                'codigo_postal' => $this->digitos($fila['Codigo Postal'] ?? null, 5),
                'localidad' => (string) $this->texto($fila['Localidad'] ?? null),
                'provincia' => $this->provincia($this->texto($fila['Provincia'] ?? null)),
                'cabeza_familia' => $this->texto($fila['Cabeza de Familia'] ?? null),
                'entidad_pago_id' => $entidadPago?->id,
                'iban' => $this->iban($fila),
                'bic' => ($bic = $this->texto($fila['BIC'] ?? null)) !== null && strlen($bic) >= 8 ? strtoupper(substr($bic, 0, 11)) : null,
                'titular_dni' => ($titular = Dni::completarLetra($this->texto($fila['DNI - TITULAR'] ?? null))) === null ? null : substr($titular, 0, 9),
                'costalero' => (bool) ($fila['Costalero'] ?? false),
                'trono_id' => $trono?->id,
                'anio_alta_id' => $anioAlta->id,
                'fecha_alta' => $fechaAlta,
                'observaciones' => $observaciones,
            ]);

            if ((bool) ($fila['Baja'] ?? false)) {
                [$causaId, $nota] = $this->causaBaja($this->texto($fila['Motivo Baja'] ?? null));
                if ($nota !== null) {
                    $this->hermanos->actualizar($hermano, ['observaciones' => trim(($hermano->observaciones ?? '')."\n".$nota)]);
                }
                $this->hermanos->cambiarEstadoBaja($hermano, true, $this->fecha($fila['Fecha Baja'] ?? null), $causaId);
            }

            $this->hermanosPorNumero[$numero] = $hermano;
            $this->hermanosPorNombre[$this->claveNombre($hermano->nombre_completo)] = $hermano->id;
            $this->resultado->sumar('hermanos');
        }

        if ($dnisRelleno > 0) {
            $this->resultado->avisar("{$dnisRelleno} DNIs de relleno (00000000) importados como vacíos.");
        }

        if ($fechasDesconocidas !== []) {
            $this->resultado->avisar('Fecha de nacimiento de relleno (01/01/1901) importada como desconocida en los hermanos nº '.implode(', ', $fechasDesconocidas).'. Revisa sus fichas.');
        }

        if ($dnisCompletados > 0) {
            $this->resultado->avisar("{$dnisCompletados} DNIs sin letra: se ha calculado y añadido la letra.");
        }

        if ($dnisInvalidos > 0) {
            $this->resultado->avisar("{$dnisInvalidos} hermanos tienen un DNI con letra o formato no válido (se ha importado tal cual).");
        }
    }

    /** @param list<array<string, mixed>> $filas */
    private function importarJunta(array $filas): void
    {
        foreach ($filas as $fila) {
            $codigo = $this->texto($fila['Año Cofrade'] ?? null);
            $inicio = $codigo === null ? null : $this->anioDesdeCodigo($codigo);
            $nombreCargo = $this->texto($fila['Cargo'] ?? null);
            if ($inicio === null || $nombreCargo === null) {
                $this->resultado->avisar('Miembro de junta sin año o cargo válido: omitido.');

                continue;
            }

            $anio = $this->anio($inicio);
            $cargo = $this->buscarNormalizado($this->cargos, $nombreCargo) ?? $this->cargos->crear(['nombre' => $nombreCargo, 'orden' => 99]);
            $nombre = $this->texto($fila['Nombre_y_Apellidos'] ?? null);
            $numero = (int) ($fila['Hermano'] ?? 0);
            $hermanoId = $numero > 0 && isset($this->hermanosPorNumero[$numero])
                ? $this->hermanosPorNumero[$numero]->id
                : ($nombre !== null ? ($this->hermanosPorNombre[$this->claveNombre($nombre)] ?? null) : null);

            if ($hermanoId === null && $nombre !== null) {
                $this->resultado->avisar("Junta {$anio->nombre} - {$nombreCargo}: '{$nombre}' no coincide con ningún hermano; se guarda solo el nombre.");
            }

            try {
                $this->junta->crear([
                    'anio_cofrade_id' => $anio->id,
                    'cargo_id' => $cargo->id,
                    'hermano_id' => $hermanoId,
                    'nombre' => $nombre,
                ]);
                $this->resultado->sumar('junta_directiva');
            } catch (Throwable) {
                $this->resultado->avisar("Cargo '{$nombreCargo}' repetido en {$anio->nombre}: omitido.");
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $reuniones
     * @param  list<array<string, mixed>>  $asistentes
     */
    private function importarReuniones(array $reuniones, array $asistentes): void
    {
        /** @var array<string, Reunion> $porFecha */
        $porFecha = [];

        $obtenerReunion = function (Carbon $fecha, ?string $codigoAnio) use (&$porFecha): Reunion {
            $clave = $fecha->toDateString();
            if (! isset($porFecha[$clave])) {
                $inicio = $codigoAnio !== null ? $this->anioDesdeCodigo($codigoAnio) : null;
                $anio = $this->anio($inicio ?? $this->anioCofradeService->anioInicioParaFecha($fecha));
                $porFecha[$clave] = $this->reuniones->crear([
                    'anio_cofrade_id' => $anio->id,
                    'fecha' => $fecha,
                    'titulo' => 'Reunión '.$fecha->format('d/m/Y'),
                ]);
                $this->resultado->sumar('reuniones');
            }

            return $porFecha[$clave];
        };

        foreach ($reuniones as $fila) {
            $fecha = $this->fecha($fila['Fecha Reunión'] ?? null);
            if ($fecha !== null) {
                $obtenerReunion($fecha, $this->texto($fila['Año Cofrade'] ?? null));
            }
        }

        foreach ($asistentes as $fila) {
            $fecha = $this->fecha($fila['Fecha Reunión'] ?? null);
            $hermano = $this->hermanosPorNumero[(int) ($fila['Hermano'] ?? 0)] ?? null;
            if ($fecha === null || $hermano === null) {
                $this->resultado->avisar('Asistente a reunión sin fecha o hermano válido: omitido.');

                continue;
            }

            $reunion = $obtenerReunion($fecha, null);
            $this->reuniones->registrarAsistente(
                $reunion,
                $hermano,
                isset($fila['Edad']) ? (int) $fila['Edad'] : $hermano->edadEn($fecha),
                (bool) ($fila['Sorteo'] ?? false),
            );
            $this->resultado->sumar('asistentes');
        }
    }

    /** @return array{0: AnioCofrade, 1: Carbon|null} */
    private function altaDesde(?string $valor, int $numero): array
    {
        if ($valor !== null && ($inicio = $this->anioDesdeCodigo($valor)) !== null) {
            return [$this->anio($inicio), null];
        }

        if ($valor !== null && preg_match('/^(\d{2})(\d{2})(\d{2})$/', $valor, $m) === 1 && checkdate((int) $m[2], (int) $m[1], 2000 + (int) $m[3])) {
            $fecha = Carbon::create(2000 + (int) $m[3], (int) $m[2], (int) $m[1]);
            $anio = $this->anio($this->anioCofradeService->anioInicioParaFecha($fecha));
            $this->resultado->avisar("Hermano nº {$numero}: año de alta '{$valor}' interpretado como fecha {$fecha->format('d/m/Y')} (año cofrade {$anio->nombre}).");

            return [$anio, $fecha];
        }

        $anio = $this->anios->actual() ?? $this->anio($this->anioCofradeService->anioInicioParaFecha(Carbon::today()));
        $this->resultado->avisar("Hermano nº {$numero}: año de alta '{$valor}' no reconocido; asignado {$anio->nombre}.");

        return [$anio, null];
    }

    private function anio(int $inicio, bool $avisarSiNuevo = true): AnioCofrade
    {
        if (isset($this->aniosPorInicio[$inicio])) {
            return $this->aniosPorInicio[$inicio];
        }

        $anio = $this->anios->buscarPorAnioInicio($inicio);
        if ($anio === null) {
            $anio = $this->anios->obtenerOCrearPorAnioInicio($inicio);
            $this->resultado->sumar('anios_cofrades');
            if ($avisarSiNuevo) {
                $this->resultado->avisar("El año cofrade {$anio->nombre} no existía en el catálogo de Access: creado.");
            }
        }

        return $this->aniosPorInicio[$inicio] = $anio;
    }

    private function anioDesdeCodigo(string $codigo): ?int
    {
        if (preg_match('/^(\d{4})\D?(\d{2})$/', trim($codigo), $m) !== 1) {
            return null;
        }

        $inicio = (int) $m[1];

        return $inicio >= 1900 && ($inicio + 1) % 100 === (int) $m[2] ? $inicio : null;
    }

    /** @return array{0: int, 1: string|null} */
    private function causaBaja(?string $motivo): array
    {
        if ($motivo !== null && ($causa = $this->buscarNormalizado($this->causasBaja, $motivo)) !== null) {
            return [$causa->id, null];
        }

        $otros = $this->catalogo($this->causasBaja, 'Otros', 'causas_baja');

        return [$otros->id, $motivo === null ? null : "Motivo de baja original: {$motivo}"];
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  CatalogoDaoInterface<TModel>  $dao
     * @return TModel|null
     */
    private function catalogo($dao, ?string $nombre, string $contador)
    {
        if ($nombre === null) {
            return null;
        }

        $existente = $this->buscarNormalizado($dao, $nombre);
        if ($existente !== null) {
            return $existente;
        }

        $this->resultado->sumar($contador);

        return $dao->crear(['nombre' => $nombre]);
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  CatalogoDaoInterface<TModel>  $dao
     * @return TModel|null
     */
    private function buscarNormalizado($dao, string $nombre)
    {
        $clave = $this->claveCatalogo($nombre);

        return $dao->buscarPorNombre($nombre)
            ?? $dao->todos()->first(fn ($modelo) => $this->claveCatalogo((string) $modelo->getAttribute('nombre')) === $clave);
    }

    private function claveCatalogo(string $nombre): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($nombre)));
    }

    /** @param array<string, mixed> $fila */
    private function iban(array $fila): ?string
    {
        $prefijo = $this->texto($fila['Iban'] ?? null);
        if ($prefijo === null) {
            return null;
        }

        $iban = Iban::normalizar($prefijo.($fila['Entidad'] ?? '').($fila['Sucursal'] ?? '').($fila['DC'] ?? '').($fila['Cuenta'] ?? ''));
        if ($iban !== null && ! Iban::esValido($iban)) {
            $this->resultado->avisar('IBAN no válido en el hermano nº '.($fila['Hermano'] ?? '?').' (se ha importado tal cual).');
        }

        return $iban === null ? null : substr($iban, 0, 34);
    }

    private function provincia(?string $valor): string
    {
        if ($valor === null) {
            return '';
        }

        $clave = Str::lower(Str::ascii($valor));

        return self::PROVINCIAS[$clave] ?? Str::title(Str::lower($valor));
    }

    private function fecha(mixed $valor): ?Carbon
    {
        $texto = $this->texto($valor);
        if ($texto === null) {
            return null;
        }

        foreach (['!d/m/Y', '!Y-m-d', '!d/m/y'] as $formato) {
            try {
                $fecha = Carbon::createFromFormat($formato, $texto);
            } catch (Throwable) {
                continue;
            }
            if ($fecha !== null && $fecha->year > 1850 && $fecha->year < 2200) {
                return $fecha->startOfDay();
            }
        }

        try {
            return Carbon::parse($texto)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    private function texto(mixed $valor): ?string
    {
        if ($valor === null || ! is_scalar($valor)) {
            return null;
        }

        $texto = Str::squish((string) $valor);

        return $texto === '' ? null : $texto;
    }

    private function digitos(mixed $valor, int $longitud): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $this->texto($valor));

        return $digitos === '' || $digitos === null ? null : substr($digitos, 0, $longitud);
    }

    private function email(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        // Los hipervínculos de Access se guardan como "texto#mailto:dirección#".
        if (preg_match('/mailto:([^#\s]+)/i', $valor, $m) === 1) {
            return $m[1];
        }

        return trim(explode('#', $valor)[0]);
    }

    private function claveNombre(string $nombre): string
    {
        return Str::lower(Str::ascii(Str::squish($nombre)));
    }
}
