<?php

namespace App\Services;

use App\DAO\Contracts\MovimientoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\CategoriaMovimiento;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\Proveedor;
use App\Models\User;
use App\Support\CeldaExcel;
use App\Support\Moneda;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options as WriterOptions;
use OpenSpout\Writer\XLSX\Writer;

class HojaMovimientosService
{
    public const COLUMNAS = [
        'fecha' => 'Fecha',
        'tipo' => 'Tipo',
        'concepto' => 'Concepto',
        'categoria' => 'Categoría',
        'cuenta' => 'Cuenta',
        'importe' => 'Importe',
        'estado' => 'Estado',
        'proveedor' => 'Proveedor',
        'numero_factura' => 'Nº factura',
        'observaciones' => 'Observaciones',
    ];

    private const SINONIMOS = [
        'fecha' => ['fecha', 'dia', 'fecha operacion', 'fecha valor'],
        'tipo' => ['tipo', 'ingreso o gasto', 'ingresogasto'],
        'concepto' => ['concepto', 'descripcion', 'detalle'],
        'categoria' => ['categoria'],
        'cuenta' => ['cuenta', 'banco o caja', 'caja'],
        'importe' => ['importe', 'cantidad', 'total', 'euros'],
        'estado' => ['estado'],
        'proveedor' => ['proveedor'],
        'numero_factura' => ['n factura', 'no factura', 'numero factura', 'numero de factura', 'factura'],
        'observaciones' => ['observaciones', 'notas'],
    ];

    private const MAX_FILAS = 5000;

    public function __construct(
        private readonly MovimientoDaoInterface $movimientos,
        private readonly SelectoresService $selectores,
        private readonly TesoreriaService $tesoreria,
    ) {}

    public function plantilla(): string
    {
        $datos = $this->selectores->paraTesoreria();
        $ruta = (string) tempnam(sys_get_temp_dir(), 'xlsx');
        $negrita = (new Style)->withFontBold(true)->withBackgroundColor('EDE7F6');

        $writer = new Writer(new WriterOptions(compressionLevel: 9));
        $writer->openToFile($ruta);
        $hoja = $writer->getCurrentSheet();
        $hoja->setName('Movimientos');
        $hoja->setSheetView(new SheetView(freezeRow: 2));
        $hoja->setColumnWidth(12, 1);
        $hoja->setColumnWidth(10, 2);
        $hoja->setColumnWidth(40, 3);
        $hoja->setColumnWidthForRange(22, 4, 5);
        $hoja->setColumnWidthForRange(12, 6, 7);
        $hoja->setColumnWidthForRange(22, 8, 10);
        $writer->addRow(Row::fromValuesWithStyle(array_values(self::COLUMNAS), $negrita));

        $writer->addNewSheetAndMakeItCurrent()->setName('Instrucciones');
        $writer->getCurrentSheet()->setColumnWidth(70, 1);
        $lineas = [
            '#Cómo rellenar la hoja «Movimientos»',
            'Una fila por cada ingreso o gasto. No cambies los títulos de la primera fila.',
            'Obligatorios: Fecha (dd/mm/aaaa), Concepto, Categoría e Importe.',
            'Tipo: Ingreso o Gasto. Si lo dejas vacío se toma el de la categoría.',
            'Importe: en euros, sin IVA aparte (por ejemplo 125,50). Si es negativo se entiende que es un gasto.',
            'Cuenta: '.($datos['cuentas']->count() === 1 ? 'si la dejas vacía se usa «'.$datos['cuentas']->first()?->nombre.'».' : 'obligatoria, tal y como aparece abajo.'),
            'Estado: Pagado o Pendiente. Si lo dejas vacío se entiende que está pagado.',
            'Proveedor: opcional; tiene que existir ya en Catálogos › Proveedores.',
            'Antes de guardar verás todo lo que se va a importar. Las filas iguales a un movimiento que ya existe (misma fecha, tipo, cuenta, importe y concepto) no se importan.',
            '',
            '#Categorías de ingreso',
            ...$datos['categorias']->where('tipo', 'ingreso')->pluck('nombre')->all(),
            '',
            '#Categorías de gasto',
            ...$datos['categorias']->where('tipo', 'gasto')->pluck('nombre')->all(),
            '',
            '#Cuentas',
            ...$datos['cuentas']->pluck('nombre')->all(),
        ];
        foreach ($lineas as $linea) {
            $writer->addRow(str_starts_with((string) $linea, '#') ? Row::fromValuesWithStyle([substr((string) $linea, 1)], $negrita) : Row::fromValues([(string) $linea]));
        }
        $writer->close();

        return $ruta;
    }

    /**
     * @return array{movimientos: list<array{fila: int, datos: array<string, mixed>, categoria: string, cuenta: string, proveedor: string|null}>, errores: list<array{fila: int, mensaje: string}>, repetidos: list<array{fila: int, mensaje: string}>, avisos: list<string>, filas: int}
     */
    public function analizar(string $ruta): array
    {
        $filas = CeldaExcel::leer($ruta, self::MAX_FILAS);
        [$columnas, $avisos] = $this->mapearCabecera(array_shift($filas) ?? []);

        $datos = $this->selectores->paraTesoreria();
        $categorias = $this->indice($datos['categorias']);
        $cuentas = $this->indice($datos['cuentas']);
        $proveedores = $this->indice($datos['proveedores']);
        $cuentaUnica = $datos['cuentas']->count() === 1 ? $datos['cuentas']->first() : null;

        $movimientos = [];
        $errores = [];
        $leidas = 0;
        foreach ($filas as $indice => $celdas) {
            $fila = $indice + 2;
            if (array_filter($celdas, fn ($v) => ! CeldaExcel::vacia($v)) === []) {
                continue;
            }
            $leidas++;

            $valor = fn (string $campo) => isset($columnas[$campo]) ? ($celdas[$columnas[$campo]] ?? null) : null;
            $fallos = [];
            $movimiento = $this->prepararFila($valor, $categorias, $cuentas, $proveedores, $cuentaUnica, $fallos);
            foreach ($fallos as $mensaje) {
                $errores[] = ['fila' => $fila, 'mensaje' => $mensaje];
            }
            if ($movimiento !== null) {
                $movimientos[] = ['fila' => $fila] + $movimiento;
            }
        }

        [$movimientos, $repetidos] = $this->apartarRepetidos($movimientos);

        return ['movimientos' => $movimientos, 'errores' => $errores, 'repetidos' => $repetidos, 'avisos' => $avisos, 'filas' => $leidas];
    }

    /** @param list<array{datos: array<string, mixed>}> $movimientos */
    public function aplicar(array $movimientos, ?User $autor): int
    {
        return DB::transaction(function () use ($movimientos, $autor) {
            foreach ($movimientos as $movimiento) {
                $this->tesoreria->crear($movimiento['datos'], null, $autor);
            }

            return count($movimientos);
        });
    }

    /**
     * @param  callable(string): mixed  $valor
     * @param  array<string, CategoriaMovimiento>  $categorias
     * @param  array<string, Cuenta>  $cuentas
     * @param  array<string, Proveedor>  $proveedores
     * @param  list<string>  $fallos
     * @return array{datos: array<string, mixed>, categoria: string, cuenta: string, proveedor: string|null}|null
     */
    private function prepararFila(callable $valor, array $categorias, array $cuentas, array $proveedores, ?Cuenta $cuentaUnica, array &$fallos): ?array
    {
        $fecha = null;
        try {
            $fecha = CeldaExcel::vacia($valor('fecha')) ? null : CeldaExcel::fecha($valor('fecha'));
            if ($fecha === null) {
                $fallos[] = 'Falta la fecha.';
            } elseif ($fecha < '2000-01-02' || $fecha > now()->addYear()->toDateString()) {
                $fallos[] = 'La fecha '.Carbon::parse($fecha)->format('d/m/Y').' está fuera de rango.';
            }
        } catch (ReglaNegocioException $e) {
            $fallos[] = 'Fecha: '.$e->getMessage();
        }

        $concepto = CeldaExcel::texto($valor('concepto'));
        if ($concepto === '') {
            $fallos[] = 'Falta el concepto.';
        } elseif (mb_strlen($concepto) > 255) {
            $fallos[] = 'El concepto es demasiado largo (máximo 255 caracteres).';
        }

        $importe = null;
        try {
            $importe = CeldaExcel::vacia($valor('importe')) ? null : CeldaExcel::importe($valor('importe'));
            if ($importe === null) {
                $fallos[] = 'Falta el importe.';
            } elseif ($importe == 0) {
                $fallos[] = 'El importe no puede ser cero.';
            } elseif (abs($importe) > 9999999) {
                $fallos[] = 'El importe es demasiado grande.';
            }
        } catch (ReglaNegocioException $e) {
            $fallos[] = 'Importe: '.$e->getMessage();
        }

        $textoTipo = CeldaExcel::clave(CeldaExcel::texto($valor('tipo')));
        $tipo = match (true) {
            $textoTipo === '' => null,
            str_starts_with($textoTipo, 'ingreso'), $textoTipo === 'i' => 'ingreso',
            str_starts_with($textoTipo, 'gasto'), $textoTipo === 'g', str_starts_with($textoTipo, 'pago') => 'gasto',
            default => false,
        };
        if ($tipo === false) {
            $fallos[] = '«'.CeldaExcel::texto($valor('tipo')).'» no es un tipo válido (Ingreso o Gasto).';
            $tipo = null;
        }
        if ($tipo === null && $importe !== null && $importe < 0) {
            $tipo = 'gasto';
        }
        if ($tipo === 'ingreso' && $importe !== null && $importe < 0) {
            $fallos[] = 'Un ingreso no puede tener el importe en negativo.';
        }

        $nombreCategoria = CeldaExcel::texto($valor('categoria'));
        $categoria = $categorias[CeldaExcel::clave($nombreCategoria)] ?? null;
        if ($nombreCategoria === '') {
            $fallos[] = 'Falta la categoría.';
        } elseif ($categoria === null) {
            $fallos[] = "No existe la categoría «{$nombreCategoria}». Créala en Catálogos o usa una de la hoja «Instrucciones».";
        } elseif ($tipo !== null && $categoria->tipo !== $tipo) {
            $fallos[] = "La categoría «{$categoria->nombre}» es de ".mb_strtolower(Movimiento::TIPOS[$categoria->tipo] ?? $categoria->tipo).' y la fila es de '.mb_strtolower(Movimiento::TIPOS[$tipo]).'.';
        }

        $nombreCuenta = CeldaExcel::texto($valor('cuenta'));
        $cuenta = $nombreCuenta === '' ? $cuentaUnica : ($cuentas[CeldaExcel::clave($nombreCuenta)] ?? null);
        if ($cuenta === null) {
            $fallos[] = $nombreCuenta === '' ? 'Falta la cuenta (banco o caja).' : "No existe la cuenta «{$nombreCuenta}».";
        }

        $textoEstado = CeldaExcel::clave(CeldaExcel::texto($valor('estado')));
        $estado = match (true) {
            $textoEstado === '', str_starts_with($textoEstado, 'pagad'), str_starts_with($textoEstado, 'cobrad'), in_array($textoEstado, ['si', 'pagado cobrado'], true) => 'pagado',
            str_starts_with($textoEstado, 'pendiente'), $textoEstado === 'no' => 'pendiente',
            default => null,
        };
        if ($estado === null) {
            $fallos[] = '«'.CeldaExcel::texto($valor('estado')).'» no es un estado válido (Pagado o Pendiente).';
        }

        $nombreProveedor = CeldaExcel::texto($valor('proveedor'));
        $proveedor = $nombreProveedor === '' ? null : ($proveedores[CeldaExcel::clave($nombreProveedor)] ?? null);
        if ($nombreProveedor !== '' && $proveedor === null) {
            $fallos[] = "No existe el proveedor «{$nombreProveedor}». Créalo en Catálogos o deja la celda vacía.";
        }

        $factura = CeldaExcel::texto($valor('numero_factura'));
        if (mb_strlen($factura) > 50) {
            $fallos[] = 'El nº de factura es demasiado largo (máximo 50 caracteres).';
        }
        $observaciones = CeldaExcel::texto($valor('observaciones'));

        if ($fallos !== [] || $categoria === null || $cuenta === null || $fecha === null || $importe === null) {
            return null;
        }

        return [
            'datos' => [
                'tipo' => $categoria->tipo,
                'fecha' => $fecha,
                'concepto' => $concepto,
                'categoria_id' => $categoria->id,
                'cuenta_id' => $cuenta->id,
                'proveedor_id' => $proveedor?->id,
                'con_iva' => false,
                'importe' => abs($importe),
                'estado' => $estado,
                'numero_factura' => $factura === '' ? null : $factura,
                'observaciones' => $observaciones === '' ? null : $observaciones,
            ],
            'categoria' => $categoria->nombre,
            'cuenta' => $cuenta->nombre,
            'proveedor' => $proveedor?->nombre,
        ];
    }

    /**
     * @param  list<array{fila: int, datos: array<string, mixed>, categoria: string, cuenta: string, proveedor: string|null}>  $movimientos
     * @return array{0: list<array{fila: int, datos: array<string, mixed>, categoria: string, cuenta: string, proveedor: string|null}>, 1: list<array{fila: int, mensaje: string}>}
     */
    private function apartarRepetidos(array $movimientos): array
    {
        if ($movimientos === []) {
            return [[], []];
        }

        $fechas = array_map(fn (array $m) => (string) $m['datos']['fecha'], $movimientos);
        $existentes = [];
        foreach ($this->movimientos->entreFechas(Carbon::parse(min($fechas)), Carbon::parse(max($fechas))) as $existente) {
            $existentes[$this->huella($existente->fecha->toDateString(), $existente->tipo, $existente->cuenta_id, (float) $existente->importe, $existente->concepto)] = true;
        }

        $nuevos = [];
        $repetidos = [];
        foreach ($movimientos as $movimiento) {
            $d = $movimiento['datos'];
            if (isset($existentes[$this->huella((string) $d['fecha'], (string) $d['tipo'], (int) $d['cuenta_id'], (float) $d['importe'], (string) $d['concepto'])])) {
                $repetidos[] = ['fila' => $movimiento['fila'], 'mensaje' => Carbon::parse((string) $d['fecha'])->format('d/m/Y')." · {$d['concepto']} · ".Moneda::formatear((float) $d['importe']).' ya está apuntado.'];
            } else {
                $nuevos[] = $movimiento;
            }
        }

        return [$nuevos, $repetidos];
    }

    private function huella(string $fecha, string $tipo, int $cuentaId, float $importe, string $concepto): string
    {
        return implode('|', [$fecha, $tipo, $cuentaId, number_format($importe, 2, '.', ''), CeldaExcel::clave($concepto)]);
    }

    /**
     * @template T of CategoriaMovimiento|Cuenta|Proveedor
     *
     * @param  Collection<int, T>  $modelos
     * @return array<string, T>
     */
    private function indice(Collection $modelos): array
    {
        $indice = [];
        foreach ($modelos as $modelo) {
            $indice[CeldaExcel::clave((string) $modelo->nombre)] = $modelo;
        }

        return $indice;
    }

    /**
     * @param  array<int, mixed>  $cabecera
     * @return array{0: array<string, int>, 1: list<string>}
     */
    private function mapearCabecera(array $cabecera): array
    {
        $porClave = [];
        foreach (self::SINONIMOS as $campo => $claves) {
            foreach ($claves as $clave) {
                $porClave[$clave] = $campo;
            }
        }

        $columnas = [];
        $avisos = [];
        foreach ($cabecera as $indice => $titulo) {
            $texto = CeldaExcel::texto($titulo);
            if ($texto === '') {
                continue;
            }
            $campo = $porClave[CeldaExcel::clave($texto)] ?? null;
            if ($campo === null) {
                $avisos[] = "La columna «{$texto}» no se reconoce y no se importa.";
            } elseif (isset($columnas[$campo])) {
                throw new ReglaNegocioException("La columna «{$texto}» está repetida.");
            } else {
                $columnas[$campo] = $indice;
            }
        }

        $faltan = array_diff(['fecha', 'concepto', 'categoria', 'importe'], array_keys($columnas));
        if ($faltan !== []) {
            $nombres = implode(', ', array_map(fn (string $c) => '«'.self::COLUMNAS[$c].'»', $faltan));
            throw new ReglaNegocioException("Faltan columnas en la primera fila: {$nombres}. Descarga la plantilla desde esta página.");
        }

        return [$columnas, $avisos];
    }
}
