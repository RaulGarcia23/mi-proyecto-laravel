<?php

use App\Http\Controllers\ActaController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AjusteController;
use App\Http\Controllers\ArqueoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BusquedaController;
use App\Http\Controllers\CambioAnioController;
use App\Http\Controllers\CaridadController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CobroController;
use App\Http\Controllers\ComunicadoController;
use App\Http\Controllers\ContenidoWebController;
use App\Http\Controllers\CopiaSeguridadController;
use App\Http\Controllers\CostaleroController;
use App\Http\Controllers\CuotaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonativoController;
use App\Http\Controllers\DuplicadoController;
use App\Http\Controllers\EnserController;
use App\Http\Controllers\EstadisticaController;
use App\Http\Controllers\EtiquetaController;
use App\Http\Controllers\HermanoController;
use App\Http\Controllers\HojaHermanosController;
use App\Http\Controllers\HojaMovimientosController;
use App\Http\Controllers\JuntaController;
use App\Http\Controllers\ListadoController;
use App\Http\Controllers\LoteriaController;
use App\Http\Controllers\MemoriaController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\NoticiaController;
use App\Http\Controllers\PapeletaController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\Portal\PortalAccesoController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\PresupuestoController;
use App\Http\Controllers\PrimerosPasosController;
use App\Http\Controllers\ProteccionDatosController;
use App\Http\Controllers\RegistroActividadController;
use App\Http\Controllers\RemesaController;
use App\Http\Controllers\ReunionController;
use App\Http\Controllers\SolicitudAltaController;
use App\Http\Controllers\TesoreriaController;
use App\Http\Controllers\TitularController;
use App\Http\Controllers\TunicaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VentaController;
use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');
Route::pattern('hermanoId', '[0-9]+');

Route::controller(WebController::class)->name('web.')->group(function () {
    Route::get('/', 'inicio')->name('inicio');
    Route::get('sitemap.xml', 'mapaWeb')->name('sitemap');
    Route::get('robots.txt', 'robots')->name('robots');
    Route::get('la-hermandad', 'hermandad')->name('hermandad');
    Route::get('titulares', 'titulares')->name('titulares');
    Route::get('patrimonio', 'patrimonio')->name('patrimonio');
    Route::get('actos', 'actos')->name('actos');
    Route::get('actos.ics', 'calendario')->middleware('throttle:30,1')->name('actos.ics');
    Route::get('semana-santa', 'semanaSanta')->name('semana-santa');
    Route::get('galeria', 'galeria')->name('galeria');
    Route::get('colabora', 'colabora')->name('colabora');
    Route::get('noticias', 'noticias')->name('noticias');
    Route::get('noticias/{slug}', 'noticia')->where('slug', '[a-z0-9-]+')->name('noticia');
    Route::get('privacidad', 'privacidad')->name('privacidad');
    Route::get('aviso-legal', 'avisoLegal')->name('aviso-legal');
    Route::get('hazte-hermano', 'alta')->name('alta');
    Route::post('hazte-hermano', 'enviarAlta')->middleware('throttle:10,10')->name('alta.enviar');
    Route::get('hazte-hermano/enviada', 'altaEnviada')->name('alta.enviada');
    Route::get('imagenes/noticias/{id}/galeria/{imagenId}', 'imagenGaleria')->whereNumber('imagenId')->name('imagen.galeria');
    Route::get('imagenes/noticias/{id}', 'imagenNoticia')->name('imagen.noticia');
    Route::get('imagenes/titulares/{id}', 'imagenTitular')->name('imagen.titular');
    Route::get('imagenes/patrimonio/{id}', 'imagenPatrimonio')->name('imagen.patrimonio');
});

Route::prefix('portal')->name('portal.')->group(function () {
    Route::redirect('acceso', '/login')->middleware('guest:portal')->name('login');

    Route::middleware('guest:portal')->controller(PortalAccesoController::class)->group(function () {
        Route::get('acceso/enlace', 'pedirEnlace')->name('enlace');
        Route::post('acceso/enlace', 'enviarEnlace')->middleware('throttle:6,1')->name('enlace.enviar');
        Route::get('registro', 'registro')->name('registro');
        Route::post('registro', 'enviarRegistro')->middleware('throttle:10,10')->name('registro.enviar');
        Route::get('registro/confirmar', 'confirmarRegistro')->middleware(['signed', 'throttle:20,1'])->name('registro.confirmar');
        Route::get('acceso/contrasena/{token}', 'formularioContrasena')->where('token', '[A-Za-z0-9]+')->name('contrasena.formulario');
        Route::post('acceso/contrasena', 'guardarContrasena')->middleware('throttle:10,1')->name('contrasena.guardar');
        Route::get('acceso/{proveedor}', 'redirigir')->whereIn('proveedor', ['google', 'microsoft'])->middleware('throttle:20,1')->name('oauth');
        Route::get('acceso/{proveedor}/vuelta', 'vuelta')->whereIn('proveedor', ['google', 'microsoft'])->middleware('throttle:20,1')->name('oauth.vuelta');
    });

    Route::post('salir', [PortalAccesoController::class, 'salir'])->middleware('auth:portal')->name('salir');

    Route::middleware(['auth:portal', 'portal.hermano'])->controller(PortalController::class)->group(function () {
        Route::get('/', 'inicio')->name('inicio');
        Route::post('hermano', 'cambiarHermano')->name('hermano');
        Route::get('datos', 'datos')->name('datos');
        Route::put('datos', 'guardarDatos')->name('datos.guardar');
        Route::put('datos/correo', 'guardarEmail')->middleware('throttle:10,1')->name('datos.correo');
        Route::get('datos/descargar', 'descargarDatos')->middleware('throttle:10,1')->name('datos.descargar');
        Route::post('baja', 'solicitarBaja')->middleware('throttle:5,1')->name('baja');
        Route::delete('baja', 'anularBaja')->name('baja.anular');
        Route::get('papeleta', 'papeleta')->name('papeleta');
        Route::post('papeleta', 'solicitar')->middleware('throttle:20,1')->name('papeleta.solicitar');
        Route::delete('papeleta', 'anular')->name('papeleta.anular');
        Route::get('papeleta/{id}/pdf', 'pdf')->name('papeleta.pdf');
        Route::get('cuotas', 'cuotas')->name('cuotas');
        Route::get('cuotas/{id}/justificante', 'justificante')->name('cuotas.justificante');
        Route::get('loteria', 'loteria')->name('loteria');
        Route::get('avisos', 'avisos')->name('avisos');
        Route::post('tunica', 'pedirTunica')->middleware('throttle:5,1')->name('tunica');
        Route::get('documentos', 'documentos')->name('documentos');
        Route::get('carnet', 'carnet')->name('carnet');
        Route::post('certificado', 'pedirCertificado')->middleware('throttle:5,1')->name('certificado');
        Route::get('contrasena', 'contrasena')->name('contrasena');
        Route::put('contrasena', 'guardarContrasena')->middleware('throttle:10,1')->name('contrasena.cambiar');
        Route::post('gestion', 'gestion')->name('gestion');
    });
});

Route::get('login', [LoginController::class, 'mostrar'])->name('login');
Route::post('login', [LoginController::class, 'entrar'])->middleware('throttle:20,1')->name('login.entrar');

Route::get('calendario/{token}.ics', [AgendaController::class, 'ics'])->middleware('throttle:30,1')->where('token', '[A-Za-z0-9]+')->name('agenda.ics');

Route::middleware('auth:web')->group(function () {
    Route::post('logout', [LoginController::class, 'salir'])->name('logout');
    Route::get('gestion', DashboardController::class)->name('dashboard');
    Route::get('buscar', BusquedaController::class)->middleware('throttle:120,1')->name('buscar');

    Route::get('perfil', [PerfilController::class, 'editar'])->name('perfil.editar');
    Route::put('perfil/password', [PerfilController::class, 'cambiarPassword'])->name('perfil.password');

    Route::prefix('agenda')->name('agenda.')->controller(AgendaController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('enlace', 'renovarEnlace')->name('enlace');
        Route::middleware('permission:agenda.editar')->group(function () {
            Route::get('nuevo', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
        });
    });

    Route::prefix('papeletas')->name('papeletas.')->controller(PapeletaController::class)->group(function () {
        Route::middleware('permission:papeletas.editar')->group(function () {
            Route::put('estacion', 'guardarEstacion')->name('estacion');
            Route::post('/', 'store')->name('store');
            Route::post('pagar', 'pagar')->name('pagar');
            Route::post('renumerar', 'renumerar')->name('renumerar');
            Route::post('organizar', 'organizar')->name('organizar');
            Route::post('costaleros', 'costaleros')->name('costaleros');
            Route::post('ingreso', 'ingreso')->name('ingreso');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::post('solicitudes/aceptar', 'aceptarSolicitudes')->name('solicitudes.aceptar-varias');
            Route::post('solicitudes/{id}/aceptar', 'aceptarSolicitud')->name('solicitudes.aceptar');
            Route::post('solicitudes/{id}/rechazar', 'rechazarSolicitud')->name('solicitudes.rechazar');
            Route::post('solicitudes/{id}/recuperar', 'recuperarSolicitud')->name('solicitudes.recuperar');
        });
        Route::middleware('permission:papeletas.ver')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('imprimir', 'imprimir')->name('imprimir');
            Route::get('cortejo', 'cortejo')->name('cortejo');
            Route::get('{id}/pdf', 'pdf')->name('pdf');
        });
    });

    Route::prefix('loteria')->name('loteria.')->controller(LoteriaController::class)->group(function () {
        Route::middleware('permission:loteria.editar')->group(function () {
            Route::get('nuevo', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::post('{id}/talonarios', 'generar')->name('generar');
            Route::post('{id}/renumerar', 'renumerar')->name('renumerar');
            Route::delete('{id}/talonarios', 'eliminarTalonarios')->name('talonarios.destroy-varios');
            Route::post('{id}/entregar', 'entregarVarios')->name('entregar-varios');
            Route::post('{id}/liquidar', 'liquidarVarios')->name('liquidar-varios');
            Route::post('{id}/ingreso', 'ingreso')->name('ingreso');
            Route::put('talonarios/{talonarioId}', 'actualizarTalonario')->whereNumber('talonarioId')->name('talonarios.update');
            Route::post('talonarios/{talonarioId}/repartir', 'repartir')->whereNumber('talonarioId')->name('repartir');
            Route::post('talonarios/{talonarioId}/juntar', 'juntar')->whereNumber('talonarioId')->name('juntar');
            Route::delete('talonarios/{talonarioId}', 'eliminarTalonario')->whereNumber('talonarioId')->name('talonarios.destroy');
            Route::post('talonarios/{talonarioId}/entregar', 'entregar')->whereNumber('talonarioId')->name('entregar');
            Route::post('talonarios/{talonarioId}/liquidar', 'liquidar')->whereNumber('talonarioId')->name('liquidar');
            Route::post('talonarios/{talonarioId}/deshacer-liquidacion', 'deshacerLiquidacion')->whereNumber('talonarioId')->name('deshacer-liquidacion');
            Route::post('talonarios/{talonarioId}/anular', 'anular')->whereNumber('talonarioId')->name('anular');
        });
        Route::get('/', 'index')->name('index');
        Route::middleware('permission:loteria.ver')->group(function () {
            Route::get('{id}', 'show')->name('show');
            Route::get('{id}/exportar', 'exportar')->name('exportar');
        });
    });

    Route::middleware('permission:costaleros.ver')->group(function () {
        Route::get('costaleros', [CostaleroController::class, 'index'])->name('costaleros.index');
        Route::get('costaleros/pdf', [CostaleroController::class, 'pdf'])->name('costaleros.pdf');
    });

    Route::get('hermanos/{id}/datos-personales', [ProteccionDatosController::class, 'informe'])->middleware('permission:hermanos.editar')->name('hermanos.datos-personales');
    Route::middleware('permission:usuarios.gestionar')->group(function () {
        Route::get('proteccion-datos', [ProteccionDatosController::class, 'index'])->name('proteccion-datos.index');
        Route::post('proteccion-datos/anonimizar', [ProteccionDatosController::class, 'anonimizarBajas'])->name('proteccion-datos.anonimizar');
        Route::post('hermanos/{id}/anonimizar', [ProteccionDatosController::class, 'anonimizar'])->name('hermanos.anonimizar');
    });

    Route::prefix('hermanos/excel')->name('hermanos.excel')->controller(HojaHermanosController::class)->middleware('permission:hermanos.editar')->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('descargar', 'descargar')->name('.descargar');
        Route::get('plantilla', 'plantilla')->name('.plantilla');
        Route::post('/', 'subir')->middleware('throttle:20,1')->name('.subir');
        Route::get('revisar', 'revisar')->name('.revisar');
        Route::post('aplicar', 'aplicar')->name('.aplicar');
        Route::post('descartar', 'descartar')->name('.descartar');
    });

    Route::prefix('hermanos/duplicados')->name('hermanos.duplicados')->controller(DuplicadoController::class)->middleware('permission:hermanos.editar')->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('{a}/{b}', 'comparar')->whereNumber(['a', 'b'])->name('.comparar');
        Route::post('unir', 'unir')->name('.unir');
        Route::post('descartar', 'descartar')->name('.descartar');
        Route::post('descartes/{id}/recuperar', 'recuperar')->name('.recuperar');
    });

    Route::middleware('permission:hermanos.editar')->group(function () {
        Route::get('hermanos/solicitudes-alta', [SolicitudAltaController::class, 'index'])->name('hermanos.solicitudes-alta');
        Route::post('hermanos/solicitudes-alta/{id}/descartar', [SolicitudAltaController::class, 'descartar'])->name('hermanos.solicitudes-alta.descartar');
        Route::post('hermanos/solicitudes-alta/{id}/recuperar', [SolicitudAltaController::class, 'recuperar'])->name('hermanos.solicitudes-alta.recuperar');
        Route::post('hermanos/solicitudes-baja/{id}/{estado}', [SolicitudAltaController::class, 'cerrarBaja'])->whereIn('estado', ['tramitada', 'descartada'])->name('hermanos.solicitudes-baja.cerrar');
        Route::post('hermanos/solicitudes-certificado/{id}/{estado}', [SolicitudAltaController::class, 'cerrarCertificado'])->whereIn('estado', ['preparado', 'descartada'])->name('hermanos.solicitudes-certificado.cerrar');
    });

    Route::prefix('hermanos')->name('hermanos.')->controller(HermanoController::class)->group(function () {
        Route::middleware('permission:hermanos.editar')->group(function () {
            Route::get('nuevo', 'create')->name('create');
            Route::get('incompletas', 'incompletas')->name('incompletas');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::post('{id}/baja', 'baja')->name('baja');
            Route::post('{id}/reactivar', 'reactivar')->name('reactivar');
            Route::get('{id}/certificado', 'certificado')->name('certificado');
        });
        Route::get('/', 'index')->name('index');
        Route::get('{id}', 'show')->name('show');
        Route::middleware('permission:hermanos.ver')->group(function () {
            Route::get('buscar', 'buscar')->name('buscar');
            Route::get('solicitud', 'solicitud')->name('solicitud');
            Route::get('fichas', 'fichas')->name('fichas');
            Route::get('libro-registro', 'libroRegistro')->name('libro-registro');
            Route::get('{id}/ficha', 'ficha')->name('ficha');
            Route::get('{id}/carnet', 'carnet')->name('carnet');
            Route::get('{id}/solicitud', 'solicitud')->name('solicitud.hermano');
        });
    });

    Route::middleware('permission:listados.ver')->group(function () {
        Route::get('estadisticas', [EstadisticaController::class, 'index'])->name('estadisticas.index');
        Route::get('estadisticas/exportar', [EstadisticaController::class, 'exportar'])->name('estadisticas.exportar');
        Route::get('listados', [ListadoController::class, 'index'])->name('listados.index');
        Route::get('listados/{tipo}', [ListadoController::class, 'mostrar'])->name('listados.mostrar');
        Route::get('etiquetas', [EtiquetaController::class, 'index'])->name('etiquetas.index');
        Route::get('etiquetas/pdf', [EtiquetaController::class, 'pdf'])->name('etiquetas.pdf');
    });

    Route::prefix('cuotas')->name('cuotas.')->controller(CuotaController::class)->group(function () {
        Route::middleware('permission:cuotas.ver')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('recibos', 'recibos')->name('recibos');
            Route::get('resumen', 'resumen')->name('resumen');
            Route::get('familias', 'familias')->name('familias');
        });
        Route::post('importes', 'guardarImporte')->middleware('permission:cuotas.editar')->name('importes');
    });

    Route::prefix('cuotas')->name('cuotas.')->group(function () {
        Route::middleware('permission:cuotas.ver')->group(function () {
            Route::get('cobro', [CobroController::class, 'index'])->name('cobro');
            Route::get('cobro/exportar', [CobroController::class, 'exportar'])->name('cobro.exportar');
            Route::get('morosos', [CobroController::class, 'morosos'])->name('morosos');
            Route::post('morosos/cartas', [CobroController::class, 'cartasImpago'])->name('morosos.cartas');
            Route::post('morosos/baja', [CobroController::class, 'bajaImpago'])->middleware('permission:hermanos.editar')->name('morosos.baja');
            Route::get('mayoria', [CobroController::class, 'mayoria'])->name('mayoria');
            Route::get('remesas', [RemesaController::class, 'index'])->name('remesas.index');
            Route::get('cobro/{id}/justificante', [CobroController::class, 'justificante'])->name('cobro.justificante');
        });
        Route::middleware('permission:cuotas.editar')->group(function () {
            Route::post('cobro/generar', [CobroController::class, 'generar'])->name('cobro.generar');
            Route::post('cobro/cobrar', [CobroController::class, 'cobrar'])->name('cobro.cobrar');
            Route::post('cobro/{id}/devolver', [CobroController::class, 'devolver'])->name('cobro.devolver');
            Route::post('cobro/{id}/anular', [CobroController::class, 'anular'])->name('cobro.anular');
            Route::post('cobro/{id}/pendiente', [CobroController::class, 'pendiente'])->name('cobro.pendiente');
            Route::post('cobro/{id}/forma-pago', [CobroController::class, 'formaPago'])->name('cobro.forma-pago');
            Route::post('cobro/{id}/importe', [CobroController::class, 'importe'])->name('cobro.importe');
            Route::get('remesas/nueva', [RemesaController::class, 'create'])->name('remesas.create');
            Route::post('remesas', [RemesaController::class, 'store'])->name('remesas.store');
            Route::get('remesas/{id}/xml', [RemesaController::class, 'xml'])->name('remesas.xml');
            Route::post('remesas/{id}/cobrada', [RemesaController::class, 'cobrada'])->name('remesas.cobrada');
            Route::post('remesas/{id}/deshacer', [RemesaController::class, 'deshacer'])->name('remesas.deshacer');
            Route::delete('remesas/{id}', [RemesaController::class, 'destroy'])->name('remesas.destroy');
        });
        Route::get('remesas/{id}', [RemesaController::class, 'show'])->middleware('permission:cuotas.ver')->name('remesas.show');
    });

    Route::prefix('enseres')->name('enseres.')->controller(EnserController::class)->group(function () {
        Route::middleware('permission:enseres.editar')->group(function () {
            Route::get('nuevo', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::post('{id}/prestar', 'prestar')->name('prestar');
            Route::post('{id}/devolver', 'devolver')->name('devolver');
            Route::put('prestamos/{prestamoId}', 'actualizarPrestamo')->whereNumber('prestamoId')->name('prestamos.update');
            Route::delete('prestamos/{prestamoId}', 'eliminarPrestamo')->whereNumber('prestamoId')->name('prestamos.destroy');
        });
        Route::middleware('permission:enseres.ver')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('exportar', 'exportar')->name('exportar');
            Route::get('{id}', 'show')->name('show');
            Route::get('{id}/foto', 'foto')->name('foto');
        });
    });

    Route::prefix('tunicas')->name('tunicas.')->controller(TunicaController::class)->group(function () {
        Route::middleware('permission:enseres.editar')->group(function () {
            Route::get('nueva', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::post('{id}/prestar', 'prestar')->name('prestar');
            Route::post('prestamos/{prestamoId}/devolver', 'devolver')->whereNumber('prestamoId')->name('devolver');
            Route::post('solicitudes/{id}/{estado}', 'cerrarSolicitud')->whereIn('estado', ['atendida', 'descartada'])->name('solicitudes.cerrar');
            Route::post('prestamos/{prestamoId}/fianza', 'fianza')->whereNumber('prestamoId')->name('fianza');
            Route::put('prestamos/{prestamoId}', 'actualizarPrestamo')->whereNumber('prestamoId')->name('prestamos.update');
            Route::delete('prestamos/{prestamoId}', 'eliminarPrestamo')->whereNumber('prestamoId')->name('prestamos.destroy');
        });
        Route::middleware('permission:enseres.ver')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('prestadas', 'prestadas')->name('prestadas');
            Route::get('{id}', 'show')->name('show');
        });
    });

    Route::prefix('caridad')->name('caridad.')->controller(CaridadController::class)->group(function () {
        Route::middleware('permission:caridad.editar')->group(function () {
            Route::get('nueva', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
        });
        Route::middleware('permission:caridad.ver')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('memoria', 'memoria')->name('memoria');
        });
    });

    Route::prefix('donativos')->name('donativos.')->controller(DonativoController::class)->group(function () {
        Route::middleware('permission:donativos.editar')->group(function () {
            Route::get('nuevo', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::get('{id}/agradecimiento', 'agradecimiento')->name('agradecimiento');
        });
        Route::middleware('permission:donativos.ver')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('exportar', 'exportar')->name('exportar');
        });
    });

    Route::prefix('ventas')->name('ventas.')->controller(VentaController::class)->group(function () {
        Route::middleware('permission:ventas.editar')->group(function () {
            Route::get('productos/nuevo', 'crearProducto')->name('productos.create');
            Route::post('productos', 'guardarProducto')->name('productos.store');
            Route::get('productos/{id}/editar', 'editarProducto')->name('productos.edit');
            Route::put('productos/{id}', 'guardarProducto')->name('productos.update');
            Route::post('productos/{id}/stock', 'reponer')->name('productos.stock');
            Route::post('/', 'vender')->name('store');
            Route::delete('{id}', 'anular')->name('destroy');
            Route::post('liquidar', 'liquidar')->middleware('permission:tesoreria.editar')->name('liquidar');
        });
        Route::middleware('permission:ventas.ver')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('exportar', 'exportar')->name('exportar');
        });
    });

    Route::middleware('permission:listados.ver')->group(function () {
        Route::get('memoria', [MemoriaController::class, 'index'])->name('memoria.index');
        Route::post('memoria', [MemoriaController::class, 'pdf'])->name('memoria.pdf');
    });

    Route::prefix('junta')->name('junta.')->controller(JuntaController::class)->group(function () {
        Route::middleware('permission:junta.editar')->group(function () {
            Route::get('nuevo', 'create')->name('create');
            Route::post('copiar', 'copiar')->name('copiar');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
        });
        Route::middleware('permission:junta.ver')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('pdf', 'pdf')->name('pdf');
            Route::get('{id}/foto', 'foto')->name('foto');
        });
    });

    Route::prefix('reuniones')->name('reuniones.')->controller(ReunionController::class)->group(function () {
        Route::middleware('permission:reuniones.editar')->group(function () {
            Route::get('nueva', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::post('{id}/asistentes', 'registrarAsistente')->name('asistentes.store');
            Route::delete('{id}/asistentes/{hermanoId}', 'quitarAsistente')->name('asistentes.destroy');
            Route::patch('{id}/asistentes/{hermanoId}/sorteo', 'sorteo')->name('asistentes.sorteo');
        });
        Route::middleware('permission:reuniones.editar')->controller(ActaController::class)->group(function () {
            Route::get('{id}/acta', 'edit')->name('acta.edit');
            Route::put('{id}/acta', 'update')->name('acta.update');
            Route::post('{id}/acta/reabrir', 'reabrir')->name('acta.reabrir');
        });
        Route::middleware('permission:reuniones.ver')->controller(ActaController::class)->group(function () {
            Route::get('libro-actas', 'libro')->name('libro');
            Route::get('{id}/acta/pdf', 'pdf')->name('acta.pdf');
            Route::get('{id}/convocatoria', 'convocatoria')->name('convocatoria');
        });
        Route::middleware('permission:reuniones.ver')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('exportar', 'exportar')->name('exportar');
            Route::get('{id}', 'show')->name('show');
            Route::get('{id}/listado', 'listado')->name('listado');
        });
    });

    Route::prefix('tesoreria')->name('tesoreria.')->group(function () {
        Route::middleware('permission:tesoreria.ver')->group(function () {
            Route::get('/', [TesoreriaController::class, 'index'])->name('index');
            Route::get('informe', [TesoreriaController::class, 'informe'])->name('informe');
            Route::get('presupuesto', [PresupuestoController::class, 'index'])->name('presupuesto');
            Route::get('presupuesto/exportar', [PresupuestoController::class, 'exportar'])->name('presupuesto.exportar');
            Route::get('arqueo', [ArqueoController::class, 'index'])->name('arqueo');
        });
        Route::middleware('permission:tesoreria.editar')->group(function () {
            Route::post('arqueo', [ArqueoController::class, 'store'])->name('arqueo.store');
            Route::delete('arqueo/{id}', [ArqueoController::class, 'destroy'])->name('arqueo.destroy');
            Route::put('presupuesto', [PresupuestoController::class, 'update'])->name('presupuesto.update');
            Route::post('presupuesto/copiar', [PresupuestoController::class, 'copiar'])->name('presupuesto.copiar');
        });

        Route::prefix('movimientos/excel')->name('movimientos.excel')->controller(HojaMovimientosController::class)->middleware('permission:tesoreria.editar')->group(function () {
            Route::get('/', 'index')->name('');
            Route::get('plantilla', 'plantilla')->name('.plantilla');
            Route::post('/', 'subir')->middleware('throttle:20,1')->name('.subir');
            Route::get('revisar', 'revisar')->name('.revisar');
            Route::post('aplicar', 'aplicar')->name('.aplicar');
            Route::post('descartar', 'descartar')->name('.descartar');
        });

        Route::prefix('movimientos')->name('movimientos.')->controller(MovimientoController::class)->group(function () {
            Route::middleware('permission:tesoreria.editar')->group(function () {
                Route::get('nuevo', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::post('pagados', 'marcarPagados')->name('pagados');
                Route::get('{id}/editar', 'edit')->name('edit');
                Route::put('{id}', 'update')->name('update');
                Route::delete('{id}', 'destroy')->name('destroy');
            });
            Route::middleware('permission:tesoreria.ver')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('exportar', 'exportar')->name('exportar');
                Route::get('{id}', 'show')->name('show');
                Route::get('{id}/factura', 'factura')->name('factura');
            });
        });
    });

    Route::prefix('contenido')->name('contenido.')->middleware('permission:web.editar')->group(function () {
        Route::get('/', [ContenidoWebController::class, 'textos'])->name('textos');
        Route::put('/', [ContenidoWebController::class, 'guardarTextos'])->name('textos.guardar');

        Route::prefix('avisos')->name('comunicados.')->controller(ComunicadoController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('nuevo', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
        });

        Route::prefix('noticias')->name('noticias.')->controller(NoticiaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('nueva', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::get('{id}/imagen', 'imagen')->name('imagen');
            Route::get('{id}/galeria/{imagenId}', 'imagenGaleria')->whereNumber('imagenId')->name('galeria');
        });

        Route::prefix('titulares')->name('titulares.')->controller(TitularController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('nuevo', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
        });
    });

    Route::prefix('catalogos')->name('catalogos.')->controller(CatalogoController::class)
        ->middleware('permission:catalogos.editar|tesoreria.editar|papeletas.editar')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{catalogo}', 'listar')->name('listar');
            Route::get('{catalogo}/exportar', 'exportar')->name('exportar');
            Route::get('{catalogo}/nuevo', 'create')->name('create');
            Route::post('{catalogo}', 'store')->name('store');
            Route::get('{catalogo}/{id}/editar', 'edit')->name('edit');
            Route::put('{catalogo}/{id}', 'update')->name('update');
            Route::delete('{catalogo}/{id}', 'destroy')->name('destroy');
        });

    Route::prefix('usuarios')->name('usuarios.')->controller(UsuarioController::class)
        ->middleware('permission:usuarios.gestionar')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('hermano', 'asignarHermano')->name('hermano');
            Route::get('nuevo', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/editar', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
        });

    Route::middleware('permission:usuarios.gestionar')->group(function () {
        Route::get('ajustes', [AjusteController::class, 'index'])->name('ajustes.index');
        Route::get('actividad', RegistroActividadController::class)->name('actividad.index');
        Route::get('cambio-de-anio', CambioAnioController::class)->name('cambio-anio');
        Route::put('ajustes', [AjusteController::class, 'update'])->name('ajustes.update');
        Route::post('primeros-pasos/omitir', [PrimerosPasosController::class, 'omitir'])->name('primeros-pasos.omitir');
        Route::post('primeros-pasos/restaurar', [PrimerosPasosController::class, 'restaurar'])->name('primeros-pasos.restaurar');
    });

    Route::middleware('permission:copias.gestionar')->group(function () {
        Route::get('copias', [CopiaSeguridadController::class, 'index'])->name('copias.index');
        Route::post('copias/descargar', [CopiaSeguridadController::class, 'descargar'])->middleware('throttle:5,1')->name('copias.descargar');
        Route::post('copias/automaticas', [CopiaSeguridadController::class, 'crearAutomatica'])->middleware('throttle:5,1')->name('copias.crear');
        Route::get('copias/automaticas/{nombre}', [CopiaSeguridadController::class, 'descargarAutomatica'])->name('copias.automatica');
        Route::delete('copias/automaticas/{nombre}', [CopiaSeguridadController::class, 'eliminarAutomatica'])->name('copias.eliminar');
    });
});
