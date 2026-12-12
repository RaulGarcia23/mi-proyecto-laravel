<?php

namespace App\Services;

use App\DAO\Contracts\ActividadDaoInterface;
use App\DAO\Contracts\CuentaPortalDaoInterface;
use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\ReciboCuotaDaoInterface;
use App\DAO\Contracts\SitioCortejoDaoInterface;
use App\DAO\Contracts\SolicitudPapeletaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\CuentaPortal;
use App\Models\Estacion;
use App\Models\Hermano;
use App\Models\Papeleta;
use App\Models\ReciboCuota;
use App\Models\SitioCortejo;
use App\Models\SolicitudPapeleta;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PortalService
{
    public const BROKER = 'cuentas_portal';

    public const SESION_HERMANO = 'portal.hermano_id';

    public const ERROR_CORREO = 'Ahora mismo no podemos enviar correos. Inténtalo dentro de un rato o ponte en contacto con secretaría.';

    public const CAMPOS_EDITABLES = [
        'nombre', 'apellido1', 'apellido2', 'dni', 'sexo', 'fecha_nacimiento',
        'telefono', 'domicilio', 'codigo_postal', 'localidad', 'provincia',
        'iban', 'titular_nombre', 'titular_dni',
        'consentimiento_imagen', 'consentimiento_comunicaciones',
    ];

    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly CuentaPortalDaoInterface $cuentas,
        private readonly EstacionDaoInterface $estaciones,
        private readonly SolicitudPapeletaDaoInterface $solicitudes,
        private readonly SitioCortejoDaoInterface $sitios,
        private readonly ReciboCuotaDaoInterface $recibos,
        private readonly AnioCofradeService $anios,
        private readonly ActividadDaoInterface $actividad,
    ) {}

    public static function normalizarEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** @return Collection<int, Hermano> */
    public function hermanosDe(string $email): Collection
    {
        return $this->hermanos->activosPorEmail(self::normalizarEmail($email));
    }

    public function cuentaParaEmail(string $email): ?CuentaPortal
    {
        $email = self::normalizarEmail($email);

        return $this->hermanosDe($email)->isEmpty() ? null : $this->cuentas->obtenerOCrear($email);
    }

    public function registrarAcceso(CuentaPortal $cuenta, string $metodo, ?string $ip): void
    {
        $this->cuentas->registrarAcceso($cuenta);
        activity('portal')->performedOn($cuenta)->causedBy($cuenta)->withProperties(['ip' => $ip, 'metodo' => $metodo])->log("Acceso a la zona de hermanos ({$metodo})");
    }

    public function cambiarContrasena(CuentaPortal $cuenta, #[\SensitiveParameter] string $password, ?string $ip): void
    {
        $this->cuentas->actualizar($cuenta, ['password' => $password]);
        activity('portal')->performedOn($cuenta)->causedBy($cuenta)->withProperties(['ip' => $ip])->log('Cambio de contraseña de la zona de hermanos');
    }

    public function cuentaDe(Hermano $hermano): ?CuentaPortal
    {
        return $hermano->email ? $this->cuentas->buscarPorEmail(self::normalizarEmail($hermano->email)) : null;
    }

    /** @return Collection<int, Activity> */
    public function actividad(CuentaPortal $cuenta, int $limite = 5): Collection
    {
        return $this->actividad->deSujeto($cuenta, $limite);
    }

    public function enviarEnlace(string $email): void
    {
        $cuenta = $this->cuentaParaEmail($email);
        if ($cuenta === null) {
            return;
        }

        try {
            Password::broker(self::BROKER)->sendResetLink(['email' => $cuenta->email]);
        } catch (TransportExceptionInterface $e) {
            report($e);

            throw new ReglaNegocioException(self::ERROR_CORREO);
        }
    }

    public function restablecerContrasena(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): ?CuentaPortal
    {
        $restablecida = null;
        $estado = Password::broker(self::BROKER)->reset(
            ['email' => self::normalizarEmail($email), 'token' => $token, 'password' => $password],
            function (CuentaPortal $cuenta, string $password) use (&$restablecida) {
                $cuenta->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $restablecida = $cuenta;
            },
        );

        return $estado === Password::PASSWORD_RESET ? $restablecida : null;
    }

    /** @param array<string, mixed> $datos */
    public function actualizarDatos(Hermano $hermano, array $datos): Hermano
    {
        $datos = array_intersect_key($datos, array_flip(self::CAMPOS_EDITABLES));

        if (array_key_exists('iban', $datos)) {
            if (empty($datos['iban'])) {
                unset($datos['iban']);
            } elseif ($datos['iban'] !== $hermano->iban) {
                $datos['bic'] = null;
                $datos['fecha_mandato'] = Carbon::today();
            }
        }

        return $this->hermanos->actualizar($hermano, $datos);
    }

    public function cambiarEmail(CuentaPortal $cuenta, Hermano $hermano, string $email, ?string $ip): bool
    {
        $email = self::normalizarEmail($email);
        if ($email === self::normalizarEmail((string) $hermano->email)) {
            throw new ReglaNegocioException('Ese ya es tu correo.');
        }

        return DB::transaction(function () use ($cuenta, $hermano, $email, $ip) {
            $anterior = $cuenta->email;
            $this->hermanos->actualizar($hermano, ['email' => $email]);

            $destino = $this->cuentas->buscarPorEmail($email);
            $sigueEnEstaCuenta = $destino === null && $this->hermanosDe($anterior)->isEmpty();
            if ($sigueEnEstaCuenta) {
                $this->cuentas->actualizar($cuenta, ['email' => $email]);
            } elseif ($destino === null) {
                $this->cuentas->crear(['email' => $email, 'password' => $cuenta->password]);
            }

            activity('portal')->performedOn($cuenta)->causedBy($cuenta)
                ->withProperties(['ip' => $ip, 'hermano' => $hermano->numero, 'anterior' => $anterior, 'nuevo' => $email])
                ->log('Cambio de correo electrónico desde la zona de hermanos');

            return $sigueEnEstaCuenta;
        });
    }

    public function estacionActual(): Estacion
    {
        return $this->estaciones->obtenerOCrear($this->anios->actual());
    }

    /** @return Collection<int, SitioCortejo> */
    public function sitiosSolicitables(Estacion $estacion): Collection
    {
        return $this->sitios->todos()
            ->filter(fn (SitioCortejo $s) => $s->solicitable)
            ->each(fn (SitioCortejo $s) => $s->setAttribute('libres', $s->plazas === null ? null : max(0, $s->plazas - $this->estaciones->ocupadas($estacion, $s->id))))
            ->values();
    }

    public function solicitud(Estacion $estacion, Hermano $hermano): ?SolicitudPapeleta
    {
        return $this->solicitudes->deHermano($estacion, $hermano->id);
    }

    public function papeleta(Estacion $estacion, Hermano $hermano): ?Papeleta
    {
        return $this->estaciones->papeletaDeHermano($estacion, $hermano->id)?->load(['sitio', 'trono']);
    }

    public function papeletaPropia(int $id, Hermano $hermano): Papeleta
    {
        $papeleta = $this->estaciones->papeleta($id);
        abort_unless($papeleta->hermano_id === $hermano->id, 404);

        return $papeleta;
    }

    /** @param array{sitio_cortejo_id: int|string, trono_id?: int|string|null, observaciones?: ?string} $datos */
    public function solicitar(Estacion $estacion, Hermano $hermano, array $datos): SolicitudPapeleta
    {
        if (! $estacion->solicitudesAbiertas()) {
            throw new ReglaNegocioException('El plazo para solicitar la papeleta de sitio no está abierto.');
        }

        if ($this->estaciones->papeletaDeHermano($estacion, $hermano->id) !== null) {
            throw new ReglaNegocioException('Ya tienes la papeleta de sitio de este año.');
        }

        $existente = $this->solicitudes->deHermano($estacion, $hermano->id);
        if ($existente !== null && $existente->estado === 'pendiente') {
            throw new ReglaNegocioException('Ya has enviado tu solicitud. Si quieres cambiarla, anúlala primero.');
        }

        $sitio = $this->sitios->buscarPorId((int) $datos['sitio_cortejo_id']);
        if (! $sitio instanceof SitioCortejo || ! $sitio->solicitable) {
            throw new ReglaNegocioException('Ese sitio del cortejo no se puede solicitar desde la web.');
        }

        $tronoId = empty($datos['trono_id']) ? null : (int) $datos['trono_id'];
        if ($sitio->requiere_paso && $tronoId === null) {
            throw new ReglaNegocioException("Para «{$sitio->nombre}» tienes que elegir el paso.");
        }

        if ($sitio->plazas !== null && $this->estaciones->ocupadas($estacion, $sitio->id) >= $sitio->plazas) {
            throw new ReglaNegocioException("Ya no quedan plazas de «{$sitio->nombre}».");
        }

        $datosSolicitud = [
            'estacion_id' => $estacion->id,
            'hermano_id' => $hermano->id,
            'sitio_cortejo_id' => $sitio->id,
            'trono_id' => $sitio->requiere_paso ? $tronoId : null,
            'observaciones' => $datos['observaciones'] ?? null,
            'estado' => 'pendiente',
            'motivo' => null,
            'papeleta_id' => null,
        ];

        return $existente === null ? $this->solicitudes->crear($datosSolicitud) : $this->solicitudes->actualizar($existente, $datosSolicitud);
    }

    public function anularSolicitud(Estacion $estacion, Hermano $hermano): void
    {
        $solicitud = $this->solicitudes->deHermano($estacion, $hermano->id);
        if ($solicitud === null || $solicitud->estado !== 'pendiente') {
            throw new ReglaNegocioException('No tienes ninguna solicitud pendiente que anular.');
        }

        $this->solicitudes->eliminar($solicitud);
    }

    /** @return Collection<int, ReciboCuota> */
    public function recibos(Hermano $hermano): Collection
    {
        return $this->recibos->deHermano($hermano->id)->reverse()->values();
    }
}
