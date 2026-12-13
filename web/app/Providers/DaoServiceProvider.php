<?php

namespace App\Providers;

use App\DAO\Contracts\ActividadDaoInterface;
use App\DAO\Contracts\AjusteDaoInterface;
use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\ArqueoDaoInterface;
use App\DAO\Contracts\AyudaDaoInterface;
use App\DAO\Contracts\CargoDaoInterface;
use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\CausaBajaDaoInterface;
use App\DAO\Contracts\ComunicadoDaoInterface;
use App\DAO\Contracts\CuentaDaoInterface;
use App\DAO\Contracts\CuentaPortalDaoInterface;
use App\DAO\Contracts\DonativoDaoInterface;
use App\DAO\Contracts\DuplicadoDaoInterface;
use App\DAO\Contracts\EnserDaoInterface;
use App\DAO\Contracts\EntidadPagoDaoInterface;
use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\EventoDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\ImporteCuotaDaoInterface;
use App\DAO\Contracts\MiembroJuntaDaoInterface;
use App\DAO\Contracts\MovimientoDaoInterface;
use App\DAO\Contracts\NoticiaDaoInterface;
use App\DAO\Contracts\PresupuestoDaoInterface;
use App\DAO\Contracts\ProveedorDaoInterface;
use App\DAO\Contracts\ReciboCuotaDaoInterface;
use App\DAO\Contracts\RemesaDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\DAO\Contracts\SitioCortejoDaoInterface;
use App\DAO\Contracts\SolicitudAltaDaoInterface;
use App\DAO\Contracts\SolicitudBajaDaoInterface;
use App\DAO\Contracts\SolicitudCertificadoDaoInterface;
use App\DAO\Contracts\SolicitudPapeletaDaoInterface;
use App\DAO\Contracts\SolicitudTunicaDaoInterface;
use App\DAO\Contracts\SorteoLoteriaDaoInterface;
use App\DAO\Contracts\TitularDaoInterface;
use App\DAO\Contracts\TronoDaoInterface;
use App\DAO\Contracts\TunicaDaoInterface;
use App\DAO\Contracts\UsuarioDaoInterface;
use App\DAO\Contracts\VentaDaoInterface;
use App\DAO\Eloquent\ActividadDao;
use App\DAO\Eloquent\AjusteDao;
use App\DAO\Eloquent\AnioCofradeDao;
use App\DAO\Eloquent\ArqueoDao;
use App\DAO\Eloquent\AyudaDao;
use App\DAO\Eloquent\CargoDao;
use App\DAO\Eloquent\CategoriaMovimientoDao;
use App\DAO\Eloquent\CausaBajaDao;
use App\DAO\Eloquent\ComunicadoDao;
use App\DAO\Eloquent\CuentaDao;
use App\DAO\Eloquent\CuentaPortalDao;
use App\DAO\Eloquent\DonativoDao;
use App\DAO\Eloquent\DuplicadoDao;
use App\DAO\Eloquent\EnserDao;
use App\DAO\Eloquent\EntidadPagoDao;
use App\DAO\Eloquent\EstacionDao;
use App\DAO\Eloquent\EventoDao;
use App\DAO\Eloquent\HermanoDao;
use App\DAO\Eloquent\ImporteCuotaDao;
use App\DAO\Eloquent\MiembroJuntaDao;
use App\DAO\Eloquent\MovimientoDao;
use App\DAO\Eloquent\NoticiaDao;
use App\DAO\Eloquent\PresupuestoDao;
use App\DAO\Eloquent\ProveedorDao;
use App\DAO\Eloquent\ReciboCuotaDao;
use App\DAO\Eloquent\RemesaDao;
use App\DAO\Eloquent\ReunionDao;
use App\DAO\Eloquent\SitioCortejoDao;
use App\DAO\Eloquent\SolicitudAltaDao;
use App\DAO\Eloquent\SolicitudBajaDao;
use App\DAO\Eloquent\SolicitudCertificadoDao;
use App\DAO\Eloquent\SolicitudPapeletaDao;
use App\DAO\Eloquent\SolicitudTunicaDao;
use App\DAO\Eloquent\SorteoLoteriaDao;
use App\DAO\Eloquent\TitularDao;
use App\DAO\Eloquent\TronoDao;
use App\DAO\Eloquent\TunicaDao;
use App\DAO\Eloquent\UsuarioDao;
use App\DAO\Eloquent\VentaDao;
use Illuminate\Support\ServiceProvider;

class DaoServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $singletons = [
        ActividadDaoInterface::class => ActividadDao::class,
        AjusteDaoInterface::class => AjusteDao::class,
        AnioCofradeDaoInterface::class => AnioCofradeDao::class,
        ArqueoDaoInterface::class => ArqueoDao::class,
        AyudaDaoInterface::class => AyudaDao::class,
        CargoDaoInterface::class => CargoDao::class,
        CategoriaMovimientoDaoInterface::class => CategoriaMovimientoDao::class,
        CausaBajaDaoInterface::class => CausaBajaDao::class,
        ComunicadoDaoInterface::class => ComunicadoDao::class,
        CuentaDaoInterface::class => CuentaDao::class,
        CuentaPortalDaoInterface::class => CuentaPortalDao::class,
        DuplicadoDaoInterface::class => DuplicadoDao::class,
        DonativoDaoInterface::class => DonativoDao::class,
        EnserDaoInterface::class => EnserDao::class,
        EntidadPagoDaoInterface::class => EntidadPagoDao::class,
        EstacionDaoInterface::class => EstacionDao::class,
        EventoDaoInterface::class => EventoDao::class,
        HermanoDaoInterface::class => HermanoDao::class,
        ImporteCuotaDaoInterface::class => ImporteCuotaDao::class,
        MiembroJuntaDaoInterface::class => MiembroJuntaDao::class,
        MovimientoDaoInterface::class => MovimientoDao::class,
        NoticiaDaoInterface::class => NoticiaDao::class,
        PresupuestoDaoInterface::class => PresupuestoDao::class,
        ProveedorDaoInterface::class => ProveedorDao::class,
        ReciboCuotaDaoInterface::class => ReciboCuotaDao::class,
        RemesaDaoInterface::class => RemesaDao::class,
        ReunionDaoInterface::class => ReunionDao::class,
        SitioCortejoDaoInterface::class => SitioCortejoDao::class,
        SolicitudAltaDaoInterface::class => SolicitudAltaDao::class,
        SolicitudBajaDaoInterface::class => SolicitudBajaDao::class,
        SolicitudCertificadoDaoInterface::class => SolicitudCertificadoDao::class,
        SolicitudPapeletaDaoInterface::class => SolicitudPapeletaDao::class,
        SolicitudTunicaDaoInterface::class => SolicitudTunicaDao::class,
        SorteoLoteriaDaoInterface::class => SorteoLoteriaDao::class,
        TitularDaoInterface::class => TitularDao::class,
        TronoDaoInterface::class => TronoDao::class,
        TunicaDaoInterface::class => TunicaDao::class,
        UsuarioDaoInterface::class => UsuarioDao::class,
        VentaDaoInterface::class => VentaDao::class,
    ];
}
