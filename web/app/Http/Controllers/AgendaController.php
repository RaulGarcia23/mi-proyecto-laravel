<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Services\AgendaService;
use App\Services\UsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AgendaController extends Controller
{
    public function __construct(private readonly AgendaService $agenda) {}

    public function index(Request $request): View
    {
        $mes = Carbon::createFromFormat('Y-m', (string) $request->query('mes', now()->format('Y-m'))) ?: now();
        $usuario = $request->user();

        return view('agenda.index', $this->agenda->mes($mes->year, $mes->month) + [
            'proximos' => $this->agenda->proximos(60, 12),
            'enlaceCalendario' => $usuario ? route('agenda.ics', $this->agenda->tokenCalendario($usuario)) : null,
        ]);
    }

    public function create(Request $request): View
    {
        $fecha = $request->query('fecha');

        return view('agenda.formulario', ['evento' => new Evento([
            'tipo' => 'culto',
            'publico' => true,
            'inicio' => is_string($fecha) && strtotime($fecha) !== false ? Carbon::parse($fecha)->setTime(20, 0) : now()->addDay()->setTime(20, 0),
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $evento = $this->agenda->crear($this->validar($request));

        return redirect()->route('agenda.index', ['mes' => $evento->inicio->format('Y-m')])->with('ok', 'Acto añadido a la agenda.');
    }

    public function edit(int $id): View
    {
        return view('agenda.formulario', ['evento' => $this->agenda->obtener($id)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $evento = $this->agenda->actualizar($this->agenda->obtener($id), $this->validar($request));

        return redirect()->route('agenda.index', ['mes' => $evento->inicio->format('Y-m')])->with('ok', 'Acto actualizado.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->agenda->eliminar($this->agenda->obtener($id));

        return redirect()->route('agenda.index')->with('ok', 'Acto eliminado.');
    }

    public function renovarEnlace(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        abort_if($usuario === null, 403);
        $this->agenda->tokenCalendario($usuario, true);

        return back()->with('ok', 'Enlace del calendario renovado. El anterior ya no funciona.');
    }

    public function ics(string $token, UsuarioService $usuarios): Response
    {
        abort_unless($usuarios->porTokenCalendario($token) !== null, 404);

        return response($this->agenda->ics(), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="agenda-hermandad.ics"',
        ]);
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'tipo' => ['required', Rule::in(array_keys(Evento::TIPOS))],
            'fecha' => ['required', 'date'],
            'hora_inicio' => ['nullable', 'required_unless:todo_el_dia,1', 'date_format:H:i'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha'],
            'hora_fin' => ['nullable', 'date_format:H:i'],
            'todo_el_dia' => ['nullable', 'boolean'],
            'lugar' => ['nullable', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'publico' => ['nullable', 'boolean'],
        ], [], ['hora_inicio' => 'hora de inicio', 'fecha_fin' => 'fecha de fin', 'hora_fin' => 'hora de fin']);
    }
}
