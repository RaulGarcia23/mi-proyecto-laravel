<?php

namespace App\Http\Requests;

use App\Models\CuentaPortal;
use App\Models\User;
use App\Services\PortalService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => trim((string) $this->input('email'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    public function autenticar(): User|CuentaPortal
    {
        $this->comprobarLimite();

        $password = (string) $this->input('password');
        $recordar = $this->boolean('recordar');

        $web = Auth::guard('web');
        if ($web->attempt(['email' => (string) $this->input('email'), 'password' => $password], $recordar) && $web->user() instanceof User) {
            RateLimiter::clear($this->claveLimite());

            return $web->user();
        }

        $portal = Auth::guard('portal');
        if ($portal->attempt(['email' => PortalService::normalizarEmail((string) $this->input('email')), 'password' => $password], $recordar) && $portal->user() instanceof CuentaPortal) {
            RateLimiter::clear($this->claveLimite());

            return $portal->user();
        }

        RateLimiter::hit($this->claveLimite(), 60);

        throw ValidationException::withMessages(['email' => 'Las credenciales no son correctas.']);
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
        return Str::transliterate(Str::lower((string) $this->input('email')).'|'.$this->ip());
    }
}
