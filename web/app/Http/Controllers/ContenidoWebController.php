<?php

namespace App\Http\Controllers;

use App\Services\AjusteService;
use App\Support\Iban;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContenidoWebController extends Controller
{
    public function __construct(private readonly AjusteService $ajustes) {}

    public function textos(): View
    {
        return view('contenido.textos', ['textos' => $this->ajustes->textosWeb()]);
    }

    public function guardarTextos(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'web_bienvenida' => ['nullable', 'string', 'max:2000'],
            'web_historia' => ['nullable', 'string', 'max:30000'],
            'web_sede' => ['nullable', 'string', 'max:500'],
            'web_horario' => ['nullable', 'string', 'max:500'],
            'web_email' => ['nullable', 'email:rfc', 'max:255'],
            'web_telefono' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s().-]{6,20}$/'],
            'web_instagram' => ['nullable', 'url:https', 'max:255'],
            'web_facebook' => ['nullable', 'url:https', 'max:255'],
            'web_colaborar' => ['nullable', 'string', 'max:10000'],
            'web_bizum' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s().-]{5,20}$/'],
            'web_iban_donativos' => ['nullable', 'string', 'max:40', function (string $campo, mixed $valor, \Closure $falla) {
                if (! Iban::esValido(Iban::normalizar((string) $valor))) {
                    $falla('El IBAN para donativos no es válido.');
                }
            }],
            'web_privacidad' => ['nullable', 'string', 'max:60000'],
            'web_aviso_legal' => ['nullable', 'string', 'max:60000'],
        ], ['web_telefono.regex' => 'El teléfono no tiene un formato válido.', 'web_bizum.regex' => 'El Bizum tiene que ser un número de teléfono o de Bizum.'], array_map('mb_strtolower', AjusteService::TEXTOS_WEB));

        $this->ajustes->guardarTextosWeb($datos);

        return back()->with('ok', 'Textos de la web guardados.');
    }
}
