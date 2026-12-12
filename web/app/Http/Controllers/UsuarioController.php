<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Models\User;
use App\Services\HermanoService;
use App\Services\UsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function __construct(private readonly UsuarioService $usuarios) {}

    public function index(): View
    {
        return view('usuarios.index', ['usuarios' => $this->usuarios->paginar(), 'roles' => UsuarioService::ROLES]);
    }

    public function create(): View
    {
        return view('usuarios.formulario', ['usuario' => new User, 'roles' => UsuarioService::ROLES]);
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        $this->usuarios->crear($request->validated());

        return redirect()->route('usuarios.index')->with('ok', 'Usuario creado.');
    }

    public function edit(int $id): View
    {
        return view('usuarios.formulario', ['usuario' => $this->usuarios->obtener($id), 'roles' => UsuarioService::ROLES]);
    }

    public function update(UsuarioRequest $request, int $id): RedirectResponse
    {
        $this->usuarios->actualizar($this->usuarios->obtener($id), $request->validated(), $request->user());

        return redirect()->route('usuarios.index')->with('ok', 'Usuario actualizado.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->usuarios->eliminar($this->usuarios->obtener($id), $request->user());

        return redirect()->route('usuarios.index')->with('ok', 'Usuario eliminado.');
    }

    public function asignarHermano(Request $request, HermanoService $hermanos): RedirectResponse
    {
        $datos = $request->validate([
            'hermano_id' => ['required', 'integer', 'exists:hermanos,id'],
            'rol' => ['nullable', Rule::in(array_keys(UsuarioService::ROLES))],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ], ['hermano_id.required' => 'Elige un hermano de la lista.'], ['hermano_id' => 'hermano', 'email' => 'correo', 'password' => 'contraseña']);

        $hermano = $hermanos->obtener((int) $datos['hermano_id']);
        $rol = $datos['rol'] ?? null;
        $this->usuarios->asignarRolAHermano($hermano, $rol, $request->user(), $datos['email'] ?? null, $datos['password'] ?? null);

        return back()->with('ok', $rol === null
            ? "{$hermano->nombre_completo} ya no tiene acceso a la gestión."
            : "{$hermano->nombre_completo} tiene ahora el rol «".UsuarioService::ROLES[$rol].'».');
    }
}
