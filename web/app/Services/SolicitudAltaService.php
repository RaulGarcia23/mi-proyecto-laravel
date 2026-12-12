<?php

namespace App\Services;

use App\DAO\Contracts\CuentaPortalDaoInterface;
use App\DAO\Contracts\SolicitudAltaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\Hermano;
use App\Models\SolicitudAlta;
use Illuminate\Database\Eloquent\Collection;

class SolicitudAltaService
{
    public function __construct(
        private readonly SolicitudAltaDaoInterface $altas,
        private readonly CuentaPortalDaoInterface $cuentas,
    ) {}

    /** @param array<string, mixed> $datos */
    public function registrar(array $datos, ?string $ip): SolicitudAlta
    {
        if (isset($datos['email']) && is_string($datos['email'])) {
            $datos['email'] = mb_strtolower(trim($datos['email']));
        }

        return $this->altas->crear($datos + ['ip' => $ip, 'estado' => 'pendiente']);
    }

    /** @return Collection<int, SolicitudAlta> */
    public function pendientes(): Collection
    {
        return $this->altas->pendientes();
    }

    /** @return Collection<int, SolicitudAlta> */
    public function tramitadasRecientes(): Collection
    {
        return $this->altas->tramitadasRecientes(20);
    }

    public function contarPendientes(): int
    {
        return $this->altas->contarPendientes();
    }

    public function obtener(int $id): SolicitudAlta
    {
        return $this->altas->obtenerPorId($id);
    }

    public function pendiente(int $id): SolicitudAlta
    {
        $solicitud = $this->obtener($id);
        if ($solicitud->estado !== 'pendiente') {
            throw new ReglaNegocioException('Esta solicitud de alta ya estaba tramitada.');
        }

        return $solicitud;
    }

    /** @return array<string, mixed> */
    public function datosParaHermano(SolicitudAlta $solicitud): array
    {
        $observaciones = array_filter([
            'Solicitud recibida por la web el '.$solicitud->created_at?->format('d/m/Y').'.',
            $solicitud->tutor ? "Autoriza: {$solicitud->tutor}." : null,
            $solicitud->observaciones,
        ]);

        return [
            'nombre' => $solicitud->nombre,
            'apellido1' => $solicitud->apellido1,
            'apellido2' => $solicitud->apellido2,
            'dni' => $solicitud->dni,
            'sexo' => $solicitud->sexo,
            'fecha_nacimiento' => $solicitud->fecha_nacimiento,
            'email' => $solicitud->email,
            'telefono' => $solicitud->telefono,
            'telefono_fijo' => $solicitud->telefono_fijo,
            'domicilio' => $solicitud->domicilio,
            'codigo_postal' => $solicitud->codigo_postal,
            'localidad' => $solicitud->localidad,
            'provincia' => $solicitud->provincia,
            'bautismo_parroquia' => $solicitud->bautismo_parroquia,
            'bautismo_fecha' => $solicitud->bautismo_fecha,
            'bautismo_libro' => $solicitud->bautismo_libro,
            'bautismo_folio' => $solicitud->bautismo_folio,
            'bautismo_numero' => $solicitud->bautismo_numero,
            'iban' => $solicitud->iban,
            'titular_nombre' => $solicitud->titular_nombre,
            'fecha_mandato' => $solicitud->iban ? $solicitud->created_at : null,
            'consentimiento_fecha' => $solicitud->created_at,
            'consentimiento_imagen' => $solicitud->consentimiento_imagen,
            'consentimiento_comunicaciones' => $solicitud->consentimiento_comunicaciones,
            'observaciones' => implode("\n", $observaciones),
        ];
    }

    public function marcarAlta(int $id, Hermano $hermano): void
    {
        $solicitud = $this->altas->buscarPorId($id);
        if ($solicitud instanceof SolicitudAlta && $solicitud->estado === 'pendiente') {
            $this->crearCuentaPortal($solicitud, $hermano);
            $this->altas->actualizar($solicitud, ['estado' => 'alta', 'hermano_id' => $hermano->id, 'password' => null]);
        }
    }

    private function crearCuentaPortal(SolicitudAlta $solicitud, Hermano $hermano): void
    {
        $password = $solicitud->getAttributes()['password'] ?? null;
        if (! is_string($password) || $password === '' || ! $hermano->email) {
            return;
        }

        $email = PortalService::normalizarEmail($hermano->email);
        $cuenta = $this->cuentas->buscarPorEmail($email);
        if ($cuenta === null) {
            $this->cuentas->crear(['email' => $email, 'password' => $password]);
        } elseif ($cuenta->password === null) {
            $this->cuentas->actualizar($cuenta, ['password' => $password]);
        }
    }

    public function descartar(int $id): SolicitudAlta
    {
        return $this->altas->actualizar($this->pendiente($id), ['estado' => 'descartada']);
    }

    public function recuperar(int $id): SolicitudAlta
    {
        $solicitud = $this->obtener($id);
        if ($solicitud->estado !== 'descartada') {
            throw new ReglaNegocioException('Solo se pueden recuperar las solicitudes descartadas.');
        }

        return $this->altas->actualizar($solicitud, ['estado' => 'pendiente']);
    }
}
