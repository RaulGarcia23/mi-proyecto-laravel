<?php

namespace App\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\CuentaPortal;
use App\Models\Hermano;
use App\Notifications\ConfirmarRegistroHermano;
use App\Support\Dni;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegistroHermanoService
{
    public const HORAS_ENLACE = 24;

    private const NO_ENCONTRADO = 'No encontramos ningún hermano con esos datos. Revisa que el nombre, los apellidos y la fecha de nacimiento sean los mismos que diste al inscribirte o ponte en contacto con secretaría.';

    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly PortalService $portal,
    ) {}

    /** @param array{nombre: string, apellido1: string, apellido2?: ?string, fecha_nacimiento: string, dni?: ?string, email: string} $datos */
    public function solicitar(array $datos): Hermano
    {
        $hermano = $this->buscar($datos);
        $email = PortalService::normalizarEmail($datos['email']);

        if ($hermano->email !== null && trim($hermano->email) !== '') {
            if (PortalService::normalizarEmail($hermano->email) === $email) {
                throw new ReglaNegocioException('Ya estás registrado con ese correo. Entra en la zona de hermanos o pide un enlace si no recuerdas la contraseña.');
            }

            throw new ReglaNegocioException('Tu ficha ya tiene otro correo registrado ('.$this->ocultar($hermano->email).'). Entra con ese correo o pide a secretaría que lo cambie.');
        }

        $url = URL::temporarySignedRoute('portal.registro.confirmar', now()->addHours(self::HORAS_ENLACE), ['hermano' => $hermano->id, 'email' => $email]);
        try {
            Notification::route('mail', $email)->notify(new ConfirmarRegistroHermano($hermano->nombre, $url));
        } catch (TransportExceptionInterface $e) {
            report($e);

            throw new ReglaNegocioException(PortalService::ERROR_CORREO);
        }

        return $hermano;
    }

    public function confirmar(int $hermanoId, string $email): CuentaPortal
    {
        $email = PortalService::normalizarEmail($email);
        $hermano = $this->hermanos->buscarPorId($hermanoId);
        if (! $hermano instanceof Hermano || $hermano->baja || $hermano->anonimizado_en !== null) {
            throw new ReglaNegocioException('Este enlace ya no es válido. Ponte en contacto con secretaría.');
        }

        $actual = $hermano->email !== null && trim($hermano->email) !== '' ? PortalService::normalizarEmail($hermano->email) : null;
        if ($actual !== null && $actual !== $email) {
            throw new ReglaNegocioException('Tu ficha ya tiene otro correo registrado. Ponte en contacto con secretaría.');
        }

        if ($actual === null) {
            $this->hermanos->actualizar($hermano, ['email' => $email]);
        }

        return $this->portal->cuentaParaEmail($email)
            ?? throw new ReglaNegocioException('No se ha podido completar el registro. Ponte en contacto con secretaría.');
    }

    /** @param array{nombre: string, apellido1: string, apellido2?: ?string, fecha_nacimiento: string, dni?: ?string} $datos */
    private function buscar(array $datos): Hermano
    {
        $fecha = Carbon::parse($datos['fecha_nacimiento'])->startOfDay();
        $nombre = $this->normalizar($datos['nombre']);
        $apellido1 = $this->normalizar($datos['apellido1']);
        $apellido2 = $this->normalizar($datos['apellido2'] ?? '');

        $candidatos = $this->hermanos->activosNacidosEntre($fecha, $fecha->copy()->endOfDay())
            ->filter(fn (Hermano $h) => $h->anonimizado_en === null
                && $this->normalizar($h->nombre) === $nombre
                && $this->normalizar($h->apellido1) === $apellido1
                && ($apellido2 === '' || $this->normalizar((string) $h->apellido2) === '' || $this->normalizar((string) $h->apellido2) === $apellido2))
            ->values();

        $dni = Dni::normalizar($datos['dni'] ?? null);
        if ($candidatos->count() > 1 && $dni !== null) {
            $candidatos = $candidatos->filter(fn (Hermano $h) => $h->dni === $dni)->values();
        }

        if ($candidatos->count() > 1) {
            throw new ReglaNegocioException('Hay más de un hermano con esos datos. Indica también tu DNI o ponte en contacto con secretaría.');
        }

        $hermano = $candidatos->first() ?? throw new ReglaNegocioException(self::NO_ENCONTRADO);

        if ($hermano->dni !== null && $hermano->dni !== '' && $hermano->dni !== $dni) {
            throw new ReglaNegocioException($dni === null
                ? 'Para confirmar que eres tú, indica también tu DNI.'
                : self::NO_ENCONTRADO);
        }

        return $hermano;
    }

    private function normalizar(string $texto): string
    {
        return Str::lower(Str::ascii(trim((string) preg_replace('/\s+/', ' ', $texto))));
    }

    private function ocultar(string $email): string
    {
        [$usuario, $dominio] = array_pad(explode('@', trim($email), 2), 2, '');

        return mb_substr($usuario, 0, 1).str_repeat('•', max(2, mb_strlen($usuario) - 1)).'@'.$dominio;
    }
}
