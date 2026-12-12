<?php

namespace App\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DTO\FiltroHermanos;
use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\HermanoRequest;
use App\Models\EntidadPago;
use App\Models\Hermano;
use App\Models\Trono;
use App\Support\Dni;
use App\Support\Iban;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options as WriterOptions;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

class HojaHermanosService
{
    public const CAMPOS = [
        'nombre' => ['Nombre', 'texto', 'Datos personales'],
        'apellido1' => ['Primer apellido', 'texto', 'Datos personales'],
        'apellido2' => ['Segundo apellido', 'texto', 'Datos personales'],
        'dni' => ['DNI', 'dni', 'Datos personales'],
        'sexo' => ['Sexo', 'sexo', 'Datos personales'],
        'fecha_nacimiento' => ['Fecha de nacimiento', 'fecha', 'Datos personales'],
        'email' => ['Email', 'texto', 'Contacto y domicilio'],
        'telefono' => ['Teléfono', 'texto', 'Contacto y domicilio'],
        'domicilio' => ['Domicilio', 'texto', 'Contacto y domicilio'],
        'codigo_postal' => ['Código postal', 'cp', 'Contacto y domicilio'],
        'localidad' => ['Localidad', 'texto', 'Contacto y domicilio'],
        'provincia' => ['Provincia', 'texto', 'Contacto y domicilio'],
        'cabeza_familia' => ['Cabeza de familia', 'texto', 'Contacto y domicilio'],
        'entidad_pago_id' => ['Domicilio de pago', 'entidad', 'Banco'],
        'iban' => ['IBAN', 'iban', 'Banco'],
        'bic' => ['BIC', 'mayusculas', 'Banco'],
        'titular_nombre' => ['Titular de la cuenta', 'texto', 'Banco'],
        'titular_dni' => ['DNI del titular', 'dni', 'Banco'],
        'fecha_mandato' => ['Fecha de la orden de domiciliación', 'fecha', 'Banco'],
        'costalero' => ['Costalero', 'sino', 'Costaleros'],
        'trono_id' => ['Paso', 'trono', 'Costaleros'],
        'altura_cm' => ['Altura (cm)', 'entero', 'Costaleros'],
        'trabajadera' => ['Trabajadera', 'entero', 'Costaleros'],
        'puesto_costalero' => ['Puesto', 'puesto', 'Costaleros'],
        'fecha_alta' => ['Fecha de alta', 'fecha', 'Hermandad'],
        'consentimiento_fecha' => ['Cláusula de datos firmada', 'fecha', 'Hermandad'],
        'consentimiento_imagen' => ['Autoriza fotos', 'sino', 'Hermandad'],
        'consentimiento_comunicaciones' => ['Autoriza comunicaciones', 'sino', 'Hermandad'],
        'observaciones' => ['Observaciones', 'texto', 'Hermandad'],
    ];

    public const POR_DEFECTO = ['nombre', 'apellido1', 'apellido2', 'dni', 'fecha_nacimiento', 'email', 'telefono', 'domicilio', 'codigo_postal', 'localidad'];

    public const PLANTILLA_ALTAS = [
        'nombre', 'apellido1', 'apellido2', 'dni', 'sexo', 'fecha_nacimiento', 'email', 'telefono',
        'domicilio', 'codigo_postal', 'localidad', 'provincia', 'iban', 'fecha_alta', 'consentimiento_fecha',
    ];

    public const COLUMNA_NUMERO = 'Nº';

    public const COLUMNA_HERMANO = 'Hermano (no se importa)';

    private const MAX_FILAS = 10000;

    /** @var array<int, string>|null */
    private ?array $tronos = null;

    /** @var array<int, string>|null */
    private ?array $entidades = null;

    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly HermanoService $servicio,
        private readonly SelectoresService $selectores,
        private readonly AnioCofradeService $anios,
    ) {}

    /** @param list<string> $campos */
    public function generar(FiltroHermanos $filtro, array $campos): string
    {
        $campos = array_values(array_intersect(array_keys(self::CAMPOS), $campos));
        if ($campos === []) {
            throw new ReglaNegocioException('Elige al menos un dato para descargar.');
        }

        return $this->escribir($campos, $this->hermanos->listar($filtro->con(['orden' => 'numerico'])));
    }

    public function plantillaAltas(): string
    {
        return $this->escribir(self::PLANTILLA_ALTAS, []);
    }

    /**
     * @param  list<string>  $campos
     * @param  iterable<Hermano>  $hermanos
     */
    private function escribir(array $campos, iterable $hermanos): string
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'xlsx');
        $negrita = (new Style)->withFontBold(true)->withBackgroundColor('EDE7F6');

        $writer = new Writer(new WriterOptions(compressionLevel: 9));
        $writer->openToFile($ruta);
        $hoja = $writer->getCurrentSheet();
        $hoja->setName('Hermanos');
        $hoja->setSheetView(new SheetView(freezeRow: 2, freezeColumn: 'C'));
        $hoja->setColumnWidth(8, 1);
        $hoja->setColumnWidth(34, 2);
        $hoja->setColumnWidthForRange(20, 3, count($campos) + 2);

        $writer->addRow(Row::fromValuesWithStyle([self::COLUMNA_NUMERO, self::COLUMNA_HERMANO, ...array_map(fn (string $c) => self::CAMPOS[$c][0], $campos)], $negrita));
        foreach ($hermanos as $hermano) {
            if ($hermano->anonimizado_en !== null) {
                continue;
            }
            $fila = [$hermano->numero, $hermano->nombre_listado];
            foreach ($campos as $campo) {
                $fila[] = $this->aTexto($hermano, $campo) ?? '';
            }
            $writer->addRow(Row::fromValues($fila));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Instrucciones');
        $writer->getCurrentSheet()->setColumnWidth(60, 1);
        foreach ($this->instrucciones() as $linea) {
            $writer->addRow($linea === '' || ! str_starts_with($linea, '#') ? Row::fromValues([$linea]) : Row::fromValuesWithStyle([substr($linea, 1)], $negrita));
        }
        $writer->close();

        return $ruta;
    }

    /**
     * @return array{hermanos: list<array{id: int, numero: int, nombre: string, cambios: array<string, array{antes: ?string, despues: ?string, valor: mixed}>}>, altas: list<array{fila: int, numero: ?int, nombre: string, datos: array<string, mixed>, resumen: array<string, string>}>, errores: list<array{fila: int, numero: ?int, mensaje: string}>, avisos: list<string>, filas: int}
     */
    public function analizar(string $ruta, bool $permitirAltas = false): array
    {
        $filas = $this->leer($ruta);
        $cabecera = array_shift($filas) ?? [];
        [$columnaNumero, $columnas, $avisos] = $this->mapearCabecera($cabecera);

        $existentes = $this->hermanos->listar(new FiltroHermanos(estado: 'todos', orden: 'numerico'));
        $porNumero = $existentes->keyBy('numero');
        $resultado = [];
        $altas = [];
        $errores = [];
        $vistos = [];
        $leidas = 0;

        foreach ($filas as $indice => $celdas) {
            $fila = $indice + 2;
            if (array_filter($celdas, fn ($v) => ! $this->vacia($v)) === []) {
                continue;
            }
            $leidas++;

            $valorNumero = $celdas[$columnaNumero] ?? null;
            $sinNumero = $this->vacia($valorNumero);
            if (! $sinNumero && (! is_numeric($valorNumero) || (int) $valorNumero < 1)) {
                $texto = is_scalar($valorNumero) ? (string) $valorNumero : '?';
                $errores[] = ['fila' => $fila, 'numero' => null, 'mensaje' => "«{$texto}» no es un nº de hermano válido."];

                continue;
            }
            $numero = $sinNumero ? null : (int) $valorNumero;
            if ($numero !== null && isset($vistos[$numero])) {
                $errores[] = ['fila' => $fila, 'numero' => $numero, 'mensaje' => "El nº {$numero} está repetido (ya aparece en la fila {$vistos[$numero]})."];

                continue;
            }
            if ($numero !== null) {
                $vistos[$numero] = $fila;
            }

            $hermano = $numero === null ? null : $porNumero->get($numero);
            if (! $hermano instanceof Hermano) {
                if (! $permitirAltas) {
                    $errores[] = ['fila' => $fila, 'numero' => $numero, 'mensaje' => $numero === null
                        ? 'Falta el nº de hermano. Para dar altas nuevas marca «Dar de alta las filas nuevas» al subir el fichero.'
                        : "No existe ningún hermano con el nº {$numero}. Para darlo de alta marca «Dar de alta las filas nuevas» al subir el fichero."];

                    continue;
                }
                [$alta, $fallos] = $this->prepararAlta($celdas, $columnas, $numero, $existentes, $altas);
                foreach ($fallos as $mensaje) {
                    $errores[] = ['fila' => $fila, 'numero' => $numero, 'mensaje' => $mensaje];
                }
                if ($alta !== null) {
                    $altas[] = ['fila' => $fila] + $alta;
                }

                continue;
            }
            if ($hermano->anonimizado_en !== null) {
                $errores[] = ['fila' => $fila, 'numero' => $numero, 'mensaje' => 'El hermano está anonimizado y no se puede modificar.'];

                continue;
            }

            [$cambios, $fallos] = $this->compararFila($hermano, $celdas, $columnas);
            foreach ($fallos as $mensaje) {
                $errores[] = ['fila' => $fila, 'numero' => $numero, 'mensaje' => $mensaje];
            }
            if ($fallos === [] && $cambios !== []) {
                $resultado[] = ['id' => $hermano->id, 'numero' => $hermano->numero, 'nombre' => $hermano->nombre_listado, 'cambios' => $cambios];
            }
        }

        return ['hermanos' => $resultado, 'altas' => $altas, 'errores' => $errores, 'avisos' => $avisos, 'filas' => $leidas];
    }

    /**
     * @param  list<array{id: int, cambios: array<string, array{valor: mixed}>}>  $hermanos
     * @param  list<array{datos: array<string, mixed>}>  $altas
     * @return array{actualizados: int, altas: int}
     */
    public function aplicar(array $hermanos, array $altas = []): array
    {
        return DB::transaction(function () use ($hermanos, $altas) {
            $total = 0;
            foreach ($hermanos as $fila) {
                $datos = array_map(fn (array $c) => $c['valor'], array_intersect_key($fila['cambios'], self::CAMPOS));
                if ($datos === []) {
                    continue;
                }
                $this->servicio->actualizar($this->hermanos->obtenerPorId($fila['id']), $datos);
                $total++;
            }

            foreach ($altas as $alta) {
                $datos = array_intersect_key($alta['datos'], self::CAMPOS + ['numero' => true]);
                $datos['anio_alta_id'] = $this->anios->paraFecha(Carbon::parse((string) $datos['fecha_alta']))->id;
                $this->servicio->crear($datos);
            }

            return ['actualizados' => $total, 'altas' => count($altas)];
        });
    }

    /**
     * @param  array<int, mixed>  $celdas
     * @param  array<int, string>  $columnas
     * @param  iterable<Hermano>  $existentes
     * @param  list<array{datos: array<string, mixed>}>  $anteriores
     * @return array{0: array{numero: ?int, nombre: string, datos: array<string, mixed>, resumen: array<string, string>}|null, 1: list<string>}
     */
    private function prepararAlta(array $celdas, array $columnas, ?int $numero, iterable $existentes, array $anteriores): array
    {
        $datos = [];
        $fallos = [];
        foreach ($columnas as $indice => $campo) {
            try {
                $datos[$campo] = $this->desdeCelda($campo, $celdas[$indice] ?? null);
            } catch (ReglaNegocioException $e) {
                $fallos[] = self::CAMPOS[$campo][0].': '.$e->getMessage();
            }
        }
        if ($fallos !== []) {
            return [null, $fallos];
        }

        $datos['numero'] = $numero;
        $datos['fecha_alta'] ??= Carbon::today()->toDateString();
        foreach (['costalero', 'consentimiento_imagen', 'consentimiento_comunicaciones'] as $casilla) {
            $datos[$casilla] ??= false;
        }

        $reglas = HermanoRequest::reglas();
        unset($reglas['anio_alta_id']);
        $atributos = array_map(fn (array $d) => mb_strtolower($d[0]), self::CAMPOS) + ['numero' => 'nº de hermano'];
        $validador = Validator::make($datos, $reglas, HermanoRequest::mensajes(), $atributos);
        if ($validador->fails()) {
            return [null, array_values($validador->errors()->all())];
        }

        $apellido2 = is_string($datos['apellido2'] ?? null) ? $datos['apellido2'] : '';
        $nombre = trim("{$datos['apellido1']} {$apellido2}").", {$datos['nombre']}";
        $clave = $this->clave("{$datos['nombre']} {$datos['apellido1']} {$apellido2}");
        foreach ($existentes as $hermano) {
            if (! empty($datos['dni']) && $hermano->dni === $datos['dni']) {
                return [null, ["Ya existe un hermano con el DNI {$datos['dni']}: nº {$hermano->numero}, {$hermano->nombre_listado}."]];
            }
            if ($hermano->fecha_nacimiento?->toDateString() === $datos['fecha_nacimiento']
                && $this->clave("{$hermano->nombre} {$hermano->apellido1} {$hermano->apellido2}") === $clave) {
                return [null, ["Parece que ya está dado de alta: nº {$hermano->numero}, {$hermano->nombre_listado}."]];
            }
        }
        foreach ($anteriores as $anterior) {
            if (! empty($datos['dni']) && ($anterior['datos']['dni'] ?? null) === $datos['dni']) {
                return [null, ["El DNI {$datos['dni']} está repetido en el fichero."]];
            }
        }

        $resumen = [];
        foreach ($datos as $campo => $valor) {
            if (isset(self::CAMPOS[$campo]) && ! in_array($campo, ['nombre', 'apellido1', 'apellido2'], true)) {
                $texto = $this->valorATexto($campo, $valor);
                if ($texto !== null && ! ($texto === 'No' && self::CAMPOS[$campo][1] === 'sino')) {
                    $resumen[self::CAMPOS[$campo][0]] = $texto;
                }
            }
        }

        return [['numero' => $numero, 'nombre' => $nombre, 'datos' => $datos, 'resumen' => $resumen], []];
    }

    /** @return list<array<int, mixed>> */
    private function leer(string $ruta): array
    {
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        $filas = [];
        try {
            $reader->open($ruta);
            foreach ($reader->getSheetIterator() as $hoja) {
                foreach ($hoja->getRowIterator() as $row) {
                    $filas[] = $row->toArray();
                    if (count($filas) > self::MAX_FILAS) {
                        throw new ReglaNegocioException('El fichero tiene demasiadas filas (máximo '.self::MAX_FILAS.').');
                    }
                }
                break;
            }
        } catch (ReglaNegocioException $e) {
            throw $e;
        } catch (Throwable) {
            throw new ReglaNegocioException('No se ha podido leer el fichero. Debe ser un Excel (.xlsx).');
        } finally {
            $reader->close();
        }

        if ($filas === []) {
            throw new ReglaNegocioException('El fichero está vacío.');
        }

        return $filas;
    }

    /**
     * @param  array<int, mixed>  $cabecera
     * @return array{0: int, 1: array<int, string>, 2: list<string>}
     */
    private function mapearCabecera(array $cabecera): array
    {
        $porEtiqueta = [];
        foreach (self::CAMPOS as $campo => [$etiqueta]) {
            $porEtiqueta[$this->clave($etiqueta)] = $campo;
        }

        $columnaNumero = null;
        $columnas = [];
        $avisos = [];
        foreach ($cabecera as $indice => $titulo) {
            $texto = trim(is_scalar($titulo) ? (string) $titulo : '');
            $clave = $this->clave($texto);
            if ($texto === '' || $clave === $this->clave(self::COLUMNA_HERMANO)) {
                continue;
            }
            if (in_array($clave, ['n', 'no', 'numero', 'n de hermano', 'numero de hermano'], true)) {
                $columnaNumero = $indice;
            } elseif (isset($porEtiqueta[$clave])) {
                if (in_array($porEtiqueta[$clave], $columnas, true)) {
                    throw new ReglaNegocioException("La columna «{$texto}» está repetida.");
                }
                $columnas[$indice] = $porEtiqueta[$clave];
            } else {
                $avisos[] = "La columna «{$texto}» no se reconoce y no se importa.";
            }
        }

        if ($columnaNumero === null) {
            throw new ReglaNegocioException('Falta la columna «'.self::COLUMNA_NUMERO.'» en la primera fila. Descarga la plantilla desde esta página y no cambies los títulos.');
        }
        if ($columnas === []) {
            throw new ReglaNegocioException('No hay ninguna columna de datos que se pueda importar.');
        }

        return [$columnaNumero, $columnas, $avisos];
    }

    /**
     * @param  array<int, mixed>  $celdas
     * @param  array<int, string>  $columnas
     * @return array{0: array<string, array{antes: ?string, despues: ?string, valor: mixed}>, 1: list<string>}
     */
    private function compararFila(Hermano $hermano, array $celdas, array $columnas): array
    {
        $nuevos = [];
        $fallos = [];
        foreach ($columnas as $indice => $campo) {
            try {
                $valor = $this->desdeCelda($campo, $celdas[$indice] ?? null);
            } catch (ReglaNegocioException $e) {
                $fallos[] = self::CAMPOS[$campo][0].': '.$e->getMessage();

                continue;
            }
            if (! $this->iguales($this->valorActual($hermano, $campo), $valor)) {
                $nuevos[$campo] = $valor;
            }
        }

        if ($fallos !== [] || $nuevos === []) {
            return [[], $fallos];
        }

        $reglas = array_intersect_key(HermanoRequest::reglas($hermano->id), $nuevos + (array_key_exists('costalero', $nuevos) ? ['trono_id' => true] : []));
        $datos = $nuevos + array_map(fn (string $c) => $this->valorActual($hermano, $c), array_combine(array_keys(self::CAMPOS), array_keys(self::CAMPOS)));
        $validador = Validator::make($datos, $reglas, HermanoRequest::mensajes(), array_map(fn (array $d) => mb_strtolower($d[0]), self::CAMPOS));
        if ($validador->fails()) {
            return [[], array_values($validador->errors()->all())];
        }

        $cambios = [];
        foreach ($nuevos as $campo => $valor) {
            $cambios[$campo] = [
                'antes' => $this->aTexto($hermano, $campo),
                'despues' => $this->valorATexto($campo, $valor),
                'valor' => $valor,
            ];
        }

        return [$cambios, []];
    }

    private function desdeCelda(string $campo, mixed $celda): mixed
    {
        $tipo = self::CAMPOS[$campo][1];
        if (is_bool($celda) && $tipo === 'sino') {
            return $celda;
        }

        if ($celda instanceof DateTimeInterface) {
            if ($tipo !== 'fecha') {
                throw new ReglaNegocioException('se esperaba un texto y hay una fecha.');
            }

            return Carbon::instance($celda)->toDateString();
        }

        $texto = match (true) {
            $celda === null => '',
            is_float($celda) && floor($celda) === $celda && abs($celda) < 1e15 => (string) (int) $celda,
            is_scalar($celda) => trim((string) $celda),
            default => '',
        };

        if ($texto === '') {
            return $tipo === 'sino' ? false : null;
        }

        return match ($tipo) {
            'fecha' => $this->fecha($celda, $texto),
            'sino' => $this->sino($texto),
            'entero' => is_numeric($texto) && (int) $texto == $texto ? (int) $texto : throw new ReglaNegocioException("«{$texto}» no es un número entero."),
            'cp' => ctype_digit($texto) && strlen($texto) <= 5 ? str_pad($texto, 5, '0', STR_PAD_LEFT) : $texto,
            'dni' => Dni::normalizar($texto),
            'iban' => Iban::normalizar($texto),
            'mayusculas' => strtoupper($texto),
            'sexo' => $this->buscar(['H' => 'Hombre', 'M' => 'Mujer'], $texto, true) ?? throw new ReglaNegocioException("«{$texto}» no es válido (Hombre o Mujer)."),
            'puesto' => $this->buscar(Hermano::PUESTOS_COSTALERO, $texto, true) ?? throw new ReglaNegocioException("«{$texto}» no es un puesto válido."),
            'trono' => $this->buscar($this->tronos(), $texto) ?? throw new ReglaNegocioException("no existe el paso «{$texto}»."),
            'entidad' => $this->buscar($this->entidades(), $texto) ?? throw new ReglaNegocioException("no existe el domicilio de pago «{$texto}»."),
            default => $texto,
        };
    }

    private function fecha(mixed $celda, string $texto): string
    {
        if (is_int($celda) || is_float($celda)) {
            if ($celda < 1 || $celda > 2958465) {
                throw new ReglaNegocioException("«{$texto}» no es una fecha válida.");
            }

            return Carbon::create(1899, 12, 30)?->addDays((int) $celda)->toDateString() ?? '';
        }

        if (preg_match('/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4}|\d{2})$/', $texto, $p) === 1) {
            [$dia, $mes, $anio] = [(int) $p[1], (int) $p[2], (int) $p[3]];
            if ($anio < 100) {
                $anio += $anio <= (int) now()->format('y') ? 2000 : 1900;
            }
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $texto, $p) === 1) {
            [$anio, $mes, $dia] = [(int) $p[1], (int) $p[2], (int) $p[3]];
        } else {
            throw new ReglaNegocioException("«{$texto}» no es una fecha válida (usa dd/mm/aaaa).");
        }

        if (! checkdate($mes, $dia, $anio)) {
            throw new ReglaNegocioException("«{$texto}» no es una fecha válida.");
        }

        return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
    }

    private function vacia(mixed $valor): bool
    {
        return $valor === null || (is_string($valor) && trim($valor) === '');
    }

    private function sino(string $texto): bool
    {
        return match ($this->clave($texto)) {
            'si', 's', 'x', '1', 'true', 'verdadero' => true,
            'no', 'n', '0', 'false', 'falso' => false,
            default => throw new ReglaNegocioException("«{$texto}» no es válido (Sí o No)."),
        };
    }

    /** @param array<int|string, string> $opciones */
    private function buscar(array $opciones, string $texto, bool $tambienClave = false): int|string|null
    {
        $clave = $this->clave($texto);
        foreach ($opciones as $valor => $etiqueta) {
            if ($this->clave($etiqueta) === $clave || ($tambienClave && $this->clave((string) $valor) === $clave)) {
                return $valor;
            }
        }

        return null;
    }

    private function valorActual(Hermano $hermano, string $campo): mixed
    {
        $valor = $hermano->getAttribute($campo);

        return match (true) {
            $valor instanceof DateTimeInterface => Carbon::instance($valor)->toDateString(),
            is_string($valor) => trim($valor) === '' ? null : trim($valor),
            default => $valor,
        };
    }

    private function iguales(mixed $actual, mixed $nuevo): bool
    {
        if (is_bool($nuevo) || is_bool($actual)) {
            return (bool) $actual === (bool) $nuevo;
        }
        if (is_int($nuevo) || is_int($actual)) {
            return $actual !== null && $nuevo !== null ? (int) $actual === (int) $nuevo : $actual === $nuevo;
        }

        return $actual === $nuevo;
    }

    private function aTexto(Hermano $hermano, string $campo): ?string
    {
        return $this->valorATexto($campo, $this->valorActual($hermano, $campo));
    }

    private function valorATexto(string $campo, mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return self::CAMPOS[$campo][1] === 'sino' ? 'No' : null;
        }

        return match (self::CAMPOS[$campo][1]) {
            'fecha' => Carbon::parse((string) $valor)->format('d/m/Y'),
            'sino' => $valor ? 'Sí' : 'No',
            'sexo' => Hermano::SEXOS[$valor] ?? (string) $valor,
            'puesto' => Hermano::PUESTOS_COSTALERO[$valor] ?? (string) $valor,
            'trono' => $this->tronos()[(int) $valor] ?? (string) $valor,
            'entidad' => $this->entidades()[(int) $valor] ?? (string) $valor,
            'iban' => Iban::formatear((string) $valor),
            default => is_scalar($valor) ? (string) $valor : null,
        };
    }

    /** @return array<int, string> */
    private function tronos(): array
    {
        return $this->tronos ??= $this->selectores->tronos()->mapWithKeys(fn (Trono $t) => [$t->id => $t->nombre])->all();
    }

    /** @return array<int, string> */
    private function entidades(): array
    {
        return $this->entidades ??= $this->selectores->entidadesPago()->mapWithKeys(fn (EntidadPago $e) => [$e->id => $e->descripcion])->all();
    }

    private function clave(string $texto): string
    {
        return trim((string) preg_replace('/[^a-z0-9 ]+/', '', Str::lower(Str::ascii(str_replace('º', '', $texto)))));
    }

    /** @return list<string> */
    private function instrucciones(): array
    {
        return [
            '#Cómo usar esta hoja',
            'Cambia los datos en la hoja «Hermanos», guarda el fichero y súbelo en Hermanos › Editar en Excel.',
            'Antes de guardar nada verás una lista con todos los cambios para revisarlos.',
            'No cambies la columna «'.self::COLUMNA_NUMERO.'» ni los títulos de la primera fila.',
            'Puedes borrar columnas o filas enteras: lo que no esté en el fichero no se toca.',
            'Si vacías una celda, ese dato se borra en la ficha.',
            'Para dar de alta hermanos nuevos añade filas con el «'.self::COLUMNA_NUMERO.'» vacío (se numeran solos) y marca «Dar de alta las filas nuevas» al subir.',
            'Para un alta son obligatorios: nombre, primer apellido, sexo, fecha de nacimiento, domicilio, localidad y provincia.',
            'Las fechas, como dd/mm/aaaa. Sí/No para las casillas.',
            '',
            '#Sexo',
            ...array_values(Hermano::SEXOS),
            '',
            '#Puesto de costalero',
            ...array_values(Hermano::PUESTOS_COSTALERO),
            '',
            '#Pasos',
            ...array_values($this->tronos()),
            '',
            '#Domicilios de pago',
            ...array_values($this->entidades()),
        ];
    }
}
