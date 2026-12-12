<?php

namespace App\Http\Requests;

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

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function autenticar(): void
    {
        $this->comprobarLimite();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('recordar'))) {
            RateLimiter::hit($this->claveLimite(), 60);

            throw ValidationException::withMessages(['email' => 'Las credenciales no son correctas.']);
        }

        RateLimiter::clear($this->claveLimite());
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
