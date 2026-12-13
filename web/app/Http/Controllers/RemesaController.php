<?php

namespace App\Http\Controllers;

use App\Services\AjusteService;
use App\Services\AnioCofradeService;
use App\Services\RemesaService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RemesaController extends Controller
{
    public function __construct(
        private readonly RemesaService $remesas,
        private readonly AnioCofradeService $anios,
        private readonly SelectoresService $selectores,
    ) {}

    public function index(Request $request): View
    {
        $anioId = $request->integer('anio_cofrade_id') ?: null;

        return view('cuotas.remesas.index', [
            'remesas' => $this->remesas->listar($anioId),
            'anios' => $this->selectores->anios(),
            'anioId' => $anioId,
        ]);
    }

    public function create(Request $request, AjusteService $ajustes): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $incluirDevueltos = $request->boolean('incluir_devueltos');

        return view('cuotas.remesas.crear', [
            'anio' => $anio,
            'anios' => $this->selectores->anios(),
            'incluirDevueltos' => $incluirDevueltos,
            'candidatos' => $this->remesas->candidatos($anio, $incluirDevueltos),
            'cuentas' => $this->remesas->cuentasConIban(),
            'idAcreedor' => $ajustes->idAcreedorSepa(),
            'fechaPropuesta' => Carbon::today()->addWeekdays(5),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'cuenta_id' => ['required', 'integer', 'exists:cuentas,id'],
            'fecha_cobro' => ['required', 'date', 'after:today'],
            'concepto' => ['required', 'string', 'max:100'],
            'incluir_devueltos' => ['nullable', 'boolean'],
            'seleccion' => ['nullable', 'boolean'],
            'recibos' => ['nullable', 'array'],
            'recibos.*' => ['integer'],
        ], [], ['cuenta_id' => 'cuenta de abono', 'fecha_cobro' => 'fecha de cobro']);

        $remesa = $this->remesas->crear(
            $this->anios->obtener((int) $datos['anio_cofrade_id']),
            (int) $datos['cuenta_id'],
            Carbon::parse($datos['fecha_cobro']),
            $datos['concepto'],
            (bool) ($datos['incluir_devueltos'] ?? false),
            $request->boolean('seleccion') ? array_values(array_map('intval', $datos['recibos'] ?? [])) : null,
        );

        return redirect()->route('cuotas.remesas.show', $remesa->id)->with('ok', "Remesa {$remesa->referencia} creada. Descarga el fichero y súbelo a la banca online.");
    }

    public function show(int $id): View
    {
        $remesa = $this->remesas->obtener($id);

        return view('cuotas.remesas.show', ['remesa' => $remesa, 'recibos' => $this->remesas->recibosDe($remesa)]);
    }

    public function xml(int $id): Response
    {
        $remesa = $this->remesas->obtener($id);

        return response($this->remesas->xml($remesa), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.Str::slug($remesa->referencia).'.xml"',
        ]);
    }

    public function cobrada(Request $request, int $id): RedirectResponse
    {
        $remesa = $this->remesas->marcarCobrada($this->remesas->obtener($id), $request->boolean('registrar_ingreso'), $request->user());

        return redirect()->route('cuotas.remesas.show', $remesa->id)->with('ok', 'Remesa marcada como cobrada.'.($remesa->movimiento_id ? ' Se ha registrado el ingreso en tesorería.' : ''));
    }

    public function deshacer(int $id): RedirectResponse
    {
        $total = $this->remesas->deshacerCobro($this->remesas->obtener($id));

        return back()->with('ok', "Cobro deshecho: {$total} recibos vuelven a estar pendientes.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->remesas->eliminar($this->remesas->obtener($id));

        return redirect()->route('cuotas.remesas.index')->with('ok', 'Remesa eliminada. Sus recibos vuelven a estar disponibles.');
    }
}
