<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class OAuthService
{
    public const PROVEEDORES = ['google' => 'Google', 'microsoft' => 'Microsoft'];

    private const SESION = 'portal.oauth';

    private const TENANTS_SIN_CORREO_VERIFICADO = ['common', 'organizations'];

    /** @return array<string, string> */
    public function disponibles(): array
    {
        return array_filter(self::PROVEEDORES, fn (string $nombre, string $clave) => $this->configurado($clave), ARRAY_FILTER_USE_BOTH);
    }

    public function configurado(string $proveedor): bool
    {
        if (! isset(self::PROVEEDORES[$proveedor]) || ! filled(config("services.{$proveedor}.client_id")) || ! filled(config("services.{$proveedor}.client_secret"))) {
            return false;
        }

        return $proveedor !== 'microsoft' || ! in_array($this->tenantMicrosoft(), self::TENANTS_SIN_CORREO_VERIFICADO, true);
    }

    public function urlAutorizacion(string $proveedor, Request $request): string
    {
        $this->comprobarConfigurado($proveedor);

        $estado = Str::random(40);
        $verificador = Str::random(64);
        $request->session()->put(self::SESION, ['proveedor' => $proveedor, 'state' => $estado, 'verifier' => $verificador]);

        return $this->endpoints($proveedor)['autorizar'].'?'.http_build_query([
            'client_id' => config("services.{$proveedor}.client_id"),
            'redirect_uri' => $this->urlVuelta($proveedor),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $estado,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verificador, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function emailVerificado(string $proveedor, Request $request): string
    {
        $this->comprobarConfigurado($proveedor);
        $nombre = self::PROVEEDORES[$proveedor];

        $guardado = $request->session()->pull(self::SESION);
        $estado = $request->query('state');
        if (! is_array($guardado) || ($guardado['proveedor'] ?? null) !== $proveedor || ! is_string($estado) || ! hash_equals((string) ($guardado['state'] ?? ''), $estado)) {
            throw new ReglaNegocioException('La petición de acceso ha caducado. Vuelve a intentarlo.');
        }

        $codigo = $request->query('code');
        if ($request->query('error') !== null || ! is_string($codigo) || $codigo === '') {
            throw new ReglaNegocioException("Se ha cancelado el acceso con {$nombre}.");
        }

        $endpoints = $this->endpoints($proveedor);

        try {
            $token = Http::asForm()->acceptJson()->timeout(15)->post($endpoints['token'], [
                'grant_type' => 'authorization_code',
                'code' => $codigo,
                'redirect_uri' => $this->urlVuelta($proveedor),
                'client_id' => config("services.{$proveedor}.client_id"),
                'client_secret' => config("services.{$proveedor}.client_secret"),
                'code_verifier' => (string) ($guardado['verifier'] ?? ''),
            ]);
            $acceso = $token->json('access_token');
            if (! $token->successful() || ! is_string($acceso) || $acceso === '') {
                throw new ReglaNegocioException("No se ha podido comprobar tu cuenta de {$nombre}. Inténtalo de nuevo.");
            }

            $perfil = Http::withToken($acceso)->acceptJson()->timeout(15)->get($endpoints['perfil']);
        } catch (ConnectionException) {
            throw new ReglaNegocioException("No se ha podido conectar con {$nombre}. Inténtalo de nuevo en unos minutos.");
        }

        $email = $perfil->json('email');
        if (! $perfil->successful() || ! is_string($email) || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
            throw new ReglaNegocioException("Tu cuenta de {$nombre} no tiene ningún correo electrónico asociado.");
        }

        if ($proveedor === 'google' && $perfil->json('email_verified') !== true) {
            throw new ReglaNegocioException('Tu correo de Google todavía no está verificado.');
        }

        return mb_strtolower(trim($email));
    }

    private function comprobarConfigurado(string $proveedor): void
    {
        abort_unless($this->configurado($proveedor), 404);
    }

    private function urlVuelta(string $proveedor): string
    {
        return route('portal.oauth.vuelta', $proveedor);
    }

    private function tenantMicrosoft(): string
    {
        return mb_strtolower(trim((string) (config('services.microsoft.tenant') ?: 'consumers')));
    }

    /** @return array{autorizar: string, token: string, perfil: string} */
    private function endpoints(string $proveedor): array
    {
        if ($proveedor === 'google') {
            return [
                'autorizar' => 'https://accounts.google.com/o/oauth2/v2/auth',
                'token' => 'https://oauth2.googleapis.com/token',
                'perfil' => 'https://openidconnect.googleapis.com/v1/userinfo',
            ];
        }

        $tenant = rawurlencode($this->tenantMicrosoft());

        return [
            'autorizar' => "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/authorize",
            'token' => "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token",
            'perfil' => 'https://graph.microsoft.com/oidc/userinfo',
        ];
    }
}
