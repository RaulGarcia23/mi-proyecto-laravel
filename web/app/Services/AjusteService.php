<?php

namespace App\Services;

use App\DAO\Contracts\AjusteDaoInterface;
use App\Support\Sepa;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AjusteService
{
    private const CACHE = 'ajustes';

    public const CAMPOS = [
        'nombre_oficial' => 'resucitado.nombre_oficial',
        'localidad' => 'resucitado.localidad',
        'cif' => 'resucitado.cif',
        'sepa_sufijo' => 'resucitado.sepa.sufijo',
        'sepa_acreedor_nombre' => 'resucitado.sepa.acreedor_nombre',
    ];

    public const PRIMEROS_PASOS_OMITIDOS = 'primeros_pasos_omitidos';

    public const TEXTOS_WEB = [
        'web_bienvenida' => 'Bienvenida de la portada',
        'web_historia' => 'Historia de la hermandad',
        'web_sede' => 'Sede canónica y dirección',
        'web_horario' => 'Horario de secretaría',
        'web_email' => 'Correo de contacto',
        'web_telefono' => 'Teléfono de contacto',
        'web_instagram' => 'Enlace de Instagram',
        'web_facebook' => 'Enlace de Facebook',
        'web_colaborar' => 'Cómo colaborar (texto de la página «Colabora»)',
        'web_bizum' => 'Bizum para donativos',
        'web_iban_donativos' => 'IBAN para donativos',
        'web_privacidad' => 'Política de privacidad',
        'web_aviso_legal' => 'Aviso legal',
    ];

    public function __construct(private readonly AjusteDaoInterface $ajustes) {}

    /** @return list<string> */
    public function primerosPasosOmitidos(): array
    {
        $valor = (string) (Cache::rememberForever(self::CACHE, fn () => $this->ajustes->valores())[self::PRIMEROS_PASOS_OMITIDOS] ?? '');

        return array_values(array_filter(explode(',', $valor)));
    }

    /** @param list<string> $claves */
    public function guardarPrimerosPasosOmitidos(array $claves): void
    {
        $claves = array_values(array_unique(array_filter($claves)));
        $this->ajustes->guardar([self::PRIMEROS_PASOS_OMITIDOS => $claves === [] ? null : implode(',', $claves)]);
        Cache::forget(self::CACHE);
    }

    /** @return array<string, string|null> */
    public function textosWeb(): array
    {
        try {
            $guardados = Cache::rememberForever(self::CACHE, fn () => $this->ajustes->valores());
        } catch (\Throwable) {
            $guardados = [];
        }

        $textos = [];
        foreach (array_keys(self::TEXTOS_WEB) as $clave) {
            $valor = $guardados[$clave] ?? null;
            $textos[$clave] = is_string($valor) && $valor !== '' ? $valor : null;
        }

        return $textos;
    }

    /** @param array<string, mixed> $datos */
    public function guardarTextosWeb(array $datos): void
    {
        $valores = [];
        foreach (array_keys(self::TEXTOS_WEB) as $clave) {
            $valor = $datos[$clave] ?? null;
            $valores[$clave] = is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
        }

        $this->ajustes->guardar($valores);
        Cache::forget(self::CACHE);
    }

    /** @return array<string, string|null> */
    public function valores(): array
    {
        $valores = [];
        foreach (self::CAMPOS as $clave => $config) {
            $valor = config($config);
            $valores[$clave] = is_scalar($valor) && $valor !== '' ? (string) $valor : null;
        }

        return $valores;
    }

    /** @param array<string, mixed> $datos */
    public function guardar(array $datos): void
    {
        $valores = [];
        foreach (array_keys(self::CAMPOS) as $clave) {
            $valor = $datos[$clave] ?? null;
            $valores[$clave] = is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
        }
        if ($valores['cif'] !== null) {
            $valores['cif'] = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $valores['cif']));
        }
        if ($valores['sepa_sufijo'] !== null) {
            $valores['sepa_sufijo'] = strtoupper($valores['sepa_sufijo']);
        }

        $this->ajustes->guardar($valores);
        Cache::forget(self::CACHE);
        $this->aplicar($valores);
    }

    public function aplicarAConfig(): void
    {
        try {
            $valores = Cache::rememberForever(self::CACHE, fn () => $this->ajustes->valores());
        } catch (\Throwable) {
            return;
        }

        $this->aplicar($valores);
    }

    public function idAcreedorSepa(): ?string
    {
        $cif = config('resucitado.cif');

        return is_string($cif) && $cif !== '' ? Sepa::idAcreedor($cif, (string) (config('resucitado.sepa.sufijo') ?: '000')) : null;
    }

    public function nombreAcreedorSepa(): string
    {
        $nombre = config('resucitado.sepa.acreedor_nombre') ?: config('resucitado.nombre_oficial');

        return Sepa::texto(Str::upper((string) $nombre), 70);
    }

    /** @param array<string, string|null> $valores */
    private function aplicar(array $valores): void
    {
        foreach (self::CAMPOS as $clave => $config) {
            if (array_key_exists($clave, $valores) && $valores[$clave] !== null) {
                config([$config => $valores[$clave]]);
            }
        }
    }
}
