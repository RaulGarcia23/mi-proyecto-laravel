<?php

namespace App\Services;

use App\DAO\Contracts\EnserDaoInterface;
use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\ReciboCuotaDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\DAO\Contracts\SolicitudPapeletaDaoInterface;
use App\DAO\Contracts\SorteoLoteriaDaoInterface;
use App\Models\Talonario;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class AvisoService
{
    public function __construct(
        private readonly AnioCofradeService $anios,
        private readonly ReciboCuotaDaoInterface $recibos,
        private readonly CobroCuotasService $cobros,
        private readonly CuotaService $cuotas,
        private readonly EnserDaoInterface $enseres,
        private readonly JuntaService $junta,
        private readonly ReunionDaoInterface $reuniones,
        private readonly CopiaSeguridadService $copias,
        private readonly EstacionDaoInterface $estaciones,
        private readonly SorteoLoteriaDaoInterface $loteria,
        private readonly ProteccionDatosService $proteccion,
        private readonly TunicaService $tunicas,
        private readonly PresupuestoService $presupuestos,
        private readonly DuplicadoService $duplicados,
        private readonly PrimerosPasosService $primerosPasos,
        private readonly SolicitudPapeletaDaoInterface $solicitudes,
        private readonly SolicitudAltaService $altas,
        private readonly SolicitudBajaService $bajas,
        private readonly SolicitudCertificadoService $certificados,
        private readonly SolicitudTunicaService $peticionesTunica,
    ) {}

    private const CLAVE_VERSION = 'avisos-version';

    private const SEGUNDOS = 300;

    public static function invalidar(): void
    {
        Cache::forever(self::CLAVE_VERSION, (string) hrtime(true));
    }

    /** @return list<array{nivel: string, icono: string, texto: string, url: ?string}> */
    public function paraUsuario(User $usuario): array
    {
        return $this->recordar("avisos:{$usuario->id}", fn () => $this->calcular($usuario));
    }

    /** @return array{hechos: int, total: int, omitidos: int, pendientes: list<array{clave: string, titulo: string, descripcion: string, icono: string, url: string, hecho: bool}>}|null */
    public function primerosPasos(User $usuario): ?array
    {
        if (! $usuario->can('usuarios.gestionar')) {
            return null;
        }

        $resumen = $this->recordar('primeros-pasos', fn () => $this->primerosPasos->resumen());

        return $resumen['pendientes'] === [] ? null : $resumen;
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $calcular
     * @return T
     */
    private function recordar(string $clave, \Closure $calcular): mixed
    {
        $version = (string) Cache::get(self::CLAVE_VERSION, '0');

        return Cache::remember("{$clave}:{$version}", self::SEGUNDOS, $calcular);
    }

    /** @return list<array{nivel: string, icono: string, texto: string, url: ?string}> */
    private function calcular(User $usuario): array
    {
        $actual = $this->anios->actual();
        $avisos = [];

        if ($usuario->can('cuotas.ver')) {
            $devueltos = $this->recibos->contarDevueltos();
            if ($devueltos > 0) {
                $avisos[] = $this->aviso('danger', 'arrow-return-left', $this->plural($devueltos, 'recibo devuelto', 'recibos devueltos').' por el banco sin volver a cobrar.', route('cuotas.morosos'));
            }

            $morosos = $this->cobros->morosos($actual)->count();
            if ($morosos > 0) {
                $avisos[] = $this->aviso('warning', 'exclamation-diamond', $this->plural($morosos, 'hermano tiene', 'hermanos tienen').' cuotas de años anteriores sin pagar.', route('cuotas.morosos'));
            }

            $mayoria = $this->cuotas->cumplenMayoria($actual)->count();
            if ($mayoria > 0) {
                $avisos[] = $this->aviso('info', 'cake2', $this->plural($mayoria, 'hermano cumple', 'hermanos cumplen').' la mayoría de edad este año y pasa'.($mayoria === 1 ? '' : 'n').' a la cuota de mayor.', route('cuotas.index').'#mayoria');
            }
        }

        if ($usuario->can('hermanos.editar')) {
            $altas = $this->altas->contarPendientes();
            if ($altas > 0) {
                $avisos[] = $this->aviso('info', 'person-plus', $this->plural($altas, 'solicitud de alta', 'solicitudes de alta').' recibida'.($altas === 1 ? '' : 's').' por la web.', route('hermanos.solicitudes-alta'));
            }

            $bajas = $this->bajas->contarPendientes();
            if ($bajas > 0) {
                $avisos[] = $this->aviso('warning', 'door-open', $this->plural($bajas, 'hermano ha', 'hermanos han').' pedido la baja desde la zona de hermanos.', route('hermanos.solicitudes-alta'));
            }

            $certificados = $this->certificados->contarPendientes();
            if ($certificados > 0) {
                $avisos[] = $this->aviso('info', 'patch-check', $this->plural($certificados, 'certificado de hermano pedido', 'certificados de hermano pedidos').' desde la zona de hermanos.', route('hermanos.solicitudes-alta'));
            }
        }

        if ($usuario->can('papeletas.ver')) {
            $estacion = $this->estaciones->deAnio($actual);
            $sinPagar = $estacion === null ? 0 : $this->estaciones->sinPagar($estacion);
            if ($sinPagar > 0) {
                $avisos[] = $this->aviso('warning', 'ticket-perforated', $this->plural($sinPagar, 'papeleta de sitio', 'papeletas de sitio').' sin pagar.', route('papeletas.index', ['pagada' => '0']));
            }

            $solicitudes = $estacion === null ? 0 : $this->solicitudes->pendientes($estacion)->count();
            if ($solicitudes > 0) {
                $avisos[] = $this->aviso('info', 'inbox', $this->plural($solicitudes, 'solicitud de papeleta', 'solicitudes de papeleta').' de la zona de hermanos por revisar.', route('papeletas.index'));
            }
        }

        if ($usuario->can('loteria.ver')) {
            $pendientes = $this->loteria->talonariosSinLiquidar()
                ->filter(fn (Talonario $t) => $t->sorteo->fecha_sorteo === null || $t->sorteo->fecha_sorteo->lte(Carbon::today()->addDays(15)));
            if ($pendientes->isNotEmpty()) {
                $avisos[] = $this->aviso('warning', 'ticket', $this->plural($pendientes->count(), 'serie de lotería', 'series de lotería').' sin liquidar.', route('loteria.show', $pendientes->first()->sorteo_loteria_id));
            }
        }

        if ($usuario->can('enseres.ver')) {
            $retrasados = $this->enseres->prestamosRetrasados();
            if ($retrasados > 0) {
                $avisos[] = $this->aviso('danger', 'box-arrow-up-right', $this->plural($retrasados, 'enser prestado', 'enseres prestados').' con la devolución retrasada.', route('enseres.index', ['prestados' => 1]));
            }
        }

        if ($usuario->can('enseres.ver')) {
            $tunicas = $this->tunicas->sinDevolverDeAniosAnteriores();
            if ($tunicas > 0) {
                $avisos[] = $this->aviso('warning', 'person-standing-dress', $this->plural($tunicas, 'túnica', 'túnicas').' de años anteriores sin devolver.', route('tunicas.index', ['prestadas' => 1]));
            }

            $peticiones = $this->peticionesTunica->contarPendientes();
            if ($peticiones > 0) {
                $avisos[] = $this->aviso('info', 'person-standing-dress', $this->plural($peticiones, 'petición de túnica', 'peticiones de túnica').' desde la zona de hermanos.', route('tunicas.index'));
            }
        }

        if ($usuario->can('tesoreria.ver')) {
            $superadas = $this->presupuestos->informe($actual)['superadas'];
            if ($superadas > 0) {
                $avisos[] = $this->aviso('warning', 'clipboard-data', $this->plural($superadas, 'partida de gasto supera', 'partidas de gasto superan').' lo previsto en el presupuesto.', route('tesoreria.presupuesto'));
            }
        }

        if ($usuario->can('hermanos.editar')) {
            $duplicados = $this->duplicados->contarSeguros();
            if ($duplicados > 0) {
                $avisos[] = $this->aviso('info', 'intersect', $this->plural($duplicados, 'posible ficha duplicada', 'posibles fichas duplicadas').' (mismo DNI o mismo nombre y fecha de nacimiento).', route('hermanos.duplicados'));
            }
        }

        if ($usuario->can('junta.editar')) {
            $vacantes = count(array_filter($this->junta->composicion($actual), fn (array $f) => $f['miembro'] === null || $f['miembro']->nombre_mostrado === ''));
            if ($vacantes > 0) {
                $avisos[] = $this->aviso('info', 'person-dash', $this->plural($vacantes, 'cargo vacante', 'cargos vacantes')." en la junta de {$actual->nombre}.", route('junta.index'));
            }
        }

        if ($usuario->can('reuniones.editar')) {
            $actas = $this->reuniones->actasSinAprobar(Carbon::today()->subDays(30));
            if ($actas > 0) {
                $avisos[] = $this->aviso('info', 'journal-text', $this->plural($actas, 'acta', 'actas').' de hace más de un mes sin aprobar.', route('reuniones.index'));
            }
        }

        if ($usuario->can('copias.gestionar')) {
            $ultima = $this->copias->ultimaCopia();
            if ($ultima === null || $ultima->lt(now()->subDays(30))) {
                $avisos[] = $this->aviso('danger', 'cloud-download', $ultima === null ? 'Todavía no se ha hecho ninguna copia de seguridad.' : 'La última copia de seguridad es del '.$ultima->format('d/m/Y').'.', route('copias.index'));
            }

            $sinConsentimiento = $this->proteccion->contadores()['sin_consentimiento'];
            if ($sinConsentimiento > 0) {
                $avisos[] = $this->aviso('secondary', 'shield-exclamation', $this->plural($sinConsentimiento, 'hermano activo', 'hermanos activos').' sin la cláusula de protección de datos firmada.', route('proteccion-datos.index'));
            }
        }

        return $avisos;
    }

    /** @return array{nivel: string, icono: string, texto: string, url: ?string} */
    private function aviso(string $nivel, string $icono, string $texto, ?string $url): array
    {
        return ['nivel' => $nivel, 'icono' => $icono, 'texto' => $texto, 'url' => $url];
    }

    private function plural(int $n, string $singular, string $plural): string
    {
        return $n === 1 ? "1 {$singular}" : "{$n} {$plural}";
    }
}
