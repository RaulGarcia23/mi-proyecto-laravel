<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AccesoLocalAutomatico;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function mostrar(): View
    {
        return view('auth.login');
    }

    public function entrar(LoginRequest $request): RedirectResponse
    {
        $request->autenticar();
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->withoutCookie(AccesoLocalAutomatico::COOKIE_PAUSA);
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withCookie(cookie(AccesoLocalAutomatico::COOKIE_PAUSA, '1'));
    }
}
