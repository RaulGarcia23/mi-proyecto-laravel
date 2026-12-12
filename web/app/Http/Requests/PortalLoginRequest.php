<?php

namespace App\Http\Requests;

use App\Models\CuentaPortal;
use App\Services\PortalService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PortalLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => PortalService::normalizarEmail((string) $this->input('email'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    public function autenticar(): CuentaPortal
    {
        $this->comprobarLimite();

        $guard = Auth::guard('portal');
        if (! $guard->attempt($this->only('email', 'password'), $this->boolean('recordar'))) {
            RateLimiter::hit($this->claveLimite(), 60);

            throw ValidationException::withMessages(['email' => 'El correo o la contraseña no son correctos.']);
        }

        RateLimiter::clear($this->claveLimite());
        $cuenta = $guard->user();

        return $cuenta instanceof CuentaPortal ? $cuenta : throw ValidationException::withMessages(['email' => 'No se ha podido iniciar sesión.']);
    }

    private function comprobarLimite(): void
    {
        if (! RateLimiter::tooManyAttempts($this->claveLimite(), 5)) {
            return;
        }

        event(new Lockout($this));
        $segundos = RateLimiter::availableIn($this->claveLimite());

        throw ValidationException::withMessages([
            'email' => "Demasiados intentos. Vuelve a intentarlo en {$segundos} segundos.",
        ]);
    }

    private function claveLimite(): string
    {
        return 'portal|'.Str::transliterate(Str::lower((string) $this->input('email')).'|'.$this->ip());
    }
}
