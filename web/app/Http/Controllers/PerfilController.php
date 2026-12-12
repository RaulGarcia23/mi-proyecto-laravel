<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PerfilController extends Controller
{
    public function editar(): View
    {
        return view('perfil.editar');
    }

    public function cambiarPassword(CambiarPasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill(['password' => $request->validated('password')])->save();
        $request->session()->regenerate();

        return back()->with('ok', 'Contraseña actualizada.');
    }
}
