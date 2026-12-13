<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

final class Menu
{
    /** @return list<array{seccion?: string, ruta?: string, patron?: string|list<string>, icono?: string, texto?: string, permiso?: string|list<string>, sin_permiso?: string, claves?: string, oculto?: bool}> */
    public static function enlaces(): array
    {
        return [
            ['seccion' => 'General'],
            ['ruta' => 'dashboard', 'patron' => 'dashboard', 'icono' => 'speedometer2', 'texto' => 'Inicio', 'claves' => 'panel resumen'],
            ['ruta' => 'hermanos.index', 'patron' => 'hermanos.*', 'icono' => 'people', 'texto' => 'Hermanos', 'claves' => 'censo buscar mi ficha familia'],
            ['ruta' => 'hermanos.create', 'patron' => 'hermanos.create', 'icono' => 'person-plus', 'texto' => 'Alta de hermano', 'permiso' => 'hermanos.editar', 'claves' => 'nuevo hermano inscribir'],
            ['ruta' => 'hermanos.solicitudes-alta', 'patron' => 'hermanos.solicitudes-alta*', 'icono' => 'inbox', 'texto' => 'Solicitudes de alta y baja', 'permiso' => 'hermanos.editar', 'claves' => 'hazte hermano web inscripcion pendientes baja certificados'],
            ['ruta' => 'hermanos.excel', 'patron' => 'hermanos.excel*', 'icono' => 'arrow-left-right', 'texto' => 'Editar hermanos en Excel', 'permiso' => 'hermanos.editar', 'claves' => 'importar actualizar masivo hoja de calculo', 'oculto' => true],
            ['ruta' => 'hermanos.duplicados', 'patron' => 'hermanos.duplicados*', 'icono' => 'people', 'texto' => 'Hermanos duplicados', 'permiso' => 'hermanos.editar', 'claves' => 'repetidos unir fichas dobles', 'oculto' => true],
            ['ruta' => 'hermanos.incompletas', 'patron' => 'hermanos.incompletas', 'icono' => 'clipboard-x', 'texto' => 'Fichas incompletas', 'permiso' => 'hermanos.editar', 'claves' => 'sin dni sin telefono sin correo datos que faltan completar', 'oculto' => true],
            ['seccion' => 'Informes'],
            ['ruta' => 'listados.index', 'patron' => 'listados.*', 'icono' => 'list-columns-reverse', 'texto' => 'Listados', 'permiso' => 'listados.ver', 'claves' => 'informes exportar excel pdf costaleros familias edades'],
            ['ruta' => 'estadisticas.index', 'patron' => 'estadisticas.*', 'icono' => 'graph-up', 'texto' => 'Estadísticas', 'permiso' => 'listados.ver', 'claves' => 'altas bajas censo evolucion antiguedad causas'],
            ['ruta' => 'memoria.index', 'patron' => 'memoria.*', 'icono' => 'book', 'texto' => 'Memoria anual', 'permiso' => 'listados.ver', 'claves' => 'memoria cabildo resumen del año informe anual'],
            ['ruta' => 'etiquetas.index', 'patron' => 'etiquetas.*', 'icono' => 'tags', 'texto' => 'Etiquetas', 'permiso' => 'listados.ver', 'claves' => 'sobres correo postal'],
            ['ruta' => 'cuotas.index', 'patron' => ['cuotas.index', 'cuotas.recibos', 'cuotas.resumen', 'cuotas.familias', 'cuotas.mayoria'], 'icono' => 'cash-coin', 'texto' => 'Cuotas y recibos', 'permiso' => 'cuotas.ver', 'claves' => 'recibos cobro importe mayoria de edad 18'],
            ['ruta' => 'cuotas.cobro', 'patron' => ['cuotas.cobro', 'cuotas.cobro.*', 'cuotas.morosos'], 'icono' => 'cash-stack', 'texto' => 'Cobro de cuotas', 'permiso' => 'cuotas.ver', 'claves' => 'cobrados pendientes devueltos morosos deudas impagados'],
            ['ruta' => 'cuotas.remesas.index', 'patron' => 'cuotas.remesas.*', 'icono' => 'bank', 'texto' => 'Remesas SEPA', 'permiso' => 'cuotas.ver', 'claves' => 'domiciliaciones banco fichero xml sepa'],
            ['seccion' => 'Hermandad'],
            ['ruta' => 'agenda.index', 'patron' => 'agenda.*', 'icono' => 'calendar3', 'texto' => 'Agenda', 'claves' => 'cultos actos calendario fechas ensayos'],
            ['ruta' => 'junta.index', 'patron' => 'junta.*', 'icono' => 'award', 'texto' => 'Junta directiva', 'permiso' => 'junta.ver', 'claves' => 'cargos presidente secretario'],
            ['ruta' => 'reuniones.index', 'patron' => 'reuniones.*', 'icono' => 'calendar-event', 'texto' => 'Reuniones y cabildos', 'permiso' => 'reuniones.ver', 'claves' => 'asistencia cabildo actas convocatoria orden del dia libro de actas'],
            ['ruta' => 'papeletas.index', 'patron' => 'papeletas.*', 'icono' => 'ticket-perforated', 'texto' => 'Papeletas de sitio', 'permiso' => 'papeletas.ver', 'claves' => 'estacion penitencia cortejo tramos cirios insignias semana santa'],
            ['ruta' => 'costaleros.index', 'patron' => 'costaleros.*', 'icono' => 'people-fill', 'texto' => 'Costaleros', 'permiso' => 'costaleros.ver', 'claves' => 'trabajaderas igualá ensayos altura pasos cuadrilla'],
            ['ruta' => 'loteria.index', 'patron' => 'loteria.*', 'icono' => 'ticket', 'texto' => 'Mi lotería', 'sin_permiso' => 'loteria.ver', 'claves' => 'navidad decimos pagado debo'],
            ['ruta' => 'enseres.index', 'patron' => 'enseres.*', 'icono' => 'box-seam', 'texto' => 'Inventario de enseres', 'permiso' => 'enseres.ver', 'claves' => 'bienes pasos tunicas insignias prestamos patrimonio'],
            ['ruta' => 'tunicas.index', 'patron' => 'tunicas.*', 'icono' => 'person-standing-dress', 'texto' => 'Túnicas', 'permiso' => 'enseres.ver', 'claves' => 'tallas nazareno prestamo fianza tunica'],
            ['ruta' => 'caridad.index', 'patron' => 'caridad.*', 'icono' => 'heart', 'texto' => 'Caridad', 'permiso' => 'caridad.ver', 'claves' => 'obra social ayudas bolsa de caridad caritas memoria donaciones'],
            ['ruta' => 'donativos.index', 'patron' => 'donativos.*', 'icono' => 'gift', 'texto' => 'Bienhechores', 'permiso' => 'donativos.ver', 'claves' => 'donativos donaciones donantes agradecimiento regalos'],
            ['ruta' => 'ventas.index', 'patron' => 'ventas.*', 'icono' => 'shop', 'texto' => 'Ventas de recuerdos', 'permiso' => 'ventas.ver', 'claves' => 'tienda medallas estampas stock productos'],
            ['seccion' => 'Tesorería'],
            ['ruta' => 'tesoreria.index', 'patron' => 'tesoreria.index', 'icono' => 'graph-up-arrow', 'texto' => 'Resumen económico', 'permiso' => 'tesoreria.ver', 'claves' => 'estadisticas dinero cuentas balance informe'],
            ['ruta' => 'tesoreria.movimientos.index', 'patron' => 'tesoreria.movimientos.*', 'icono' => 'journal-text', 'texto' => 'Ingresos y gastos', 'permiso' => 'tesoreria.ver', 'claves' => 'facturas movimientos gastos ingresos'],
            ['ruta' => 'tesoreria.presupuesto', 'patron' => 'tesoreria.presupuesto*', 'icono' => 'clipboard-data', 'texto' => 'Presupuesto', 'permiso' => 'tesoreria.ver', 'claves' => 'previsto real cabildo de cuentas partidas'],
            ['ruta' => 'tesoreria.arqueo', 'patron' => 'tesoreria.arqueo*', 'icono' => 'calculator', 'texto' => 'Arqueo de caja', 'permiso' => 'tesoreria.ver', 'claves' => 'recuento efectivo cuadrar caja descuadre'],
            ['ruta' => 'tesoreria.movimientos.create', 'patron' => 'tesoreria.movimientos.create', 'icono' => 'plus-circle', 'texto' => 'Registrar gasto o ingreso', 'permiso' => 'tesoreria.editar', 'claves' => 'nueva factura nuevo gasto', 'oculto' => true],
            ['ruta' => 'loteria.index', 'patron' => 'loteria.*', 'icono' => 'ticket', 'texto' => 'Lotería', 'permiso' => 'loteria.ver', 'claves' => 'navidad series decimos talonarios participaciones'],
            ['seccion' => 'Web pública'],
            ['ruta' => 'contenido.noticias.index', 'patron' => 'contenido.noticias.*', 'icono' => 'newspaper', 'texto' => 'Noticias', 'permiso' => 'web.editar', 'claves' => 'publicar portada pagina web avisos'],
            ['ruta' => 'contenido.comunicados.index', 'patron' => 'contenido.comunicados.*', 'icono' => 'megaphone', 'texto' => 'Avisos a hermanos', 'permiso' => 'web.editar', 'claves' => 'tablon comunicados zona de hermanos portal anuncios'],
            ['ruta' => 'contenido.titulares.index', 'patron' => 'contenido.titulares.*', 'icono' => 'stars', 'texto' => 'Titulares', 'permiso' => 'web.editar', 'claves' => 'imagenes cristo virgen imagineria web'],
            ['ruta' => 'contenido.textos', 'patron' => 'contenido.textos*', 'icono' => 'globe2', 'texto' => 'Textos de la web', 'permiso' => 'web.editar', 'claves' => 'historia sede contacto redes sociales instagram facebook'],
            ['seccion' => 'Administración'],
            ['ruta' => 'catalogos.index', 'patron' => 'catalogos.*', 'icono' => 'gear', 'texto' => 'Catálogos', 'permiso' => ['catalogos.editar', 'tesoreria.editar', 'papeletas.editar'], 'claves' => 'tronos cargos causas bancos proveedores categorias sitios cortejo'],
            ['ruta' => 'usuarios.index', 'patron' => 'usuarios.*', 'icono' => 'shield-lock', 'texto' => 'Usuarios', 'permiso' => 'usuarios.gestionar', 'claves' => 'roles contraseñas accesos'],
            ['ruta' => 'ajustes.index', 'patron' => 'ajustes.*', 'icono' => 'sliders', 'texto' => 'Ajustes', 'permiso' => 'usuarios.gestionar', 'claves' => 'nombre oficial cif acreedor sepa localidad'],
            ['ruta' => 'cambio-anio', 'patron' => 'cambio-anio', 'icono' => 'calendar2-range', 'texto' => 'Cambio de año cofrade', 'permiso' => 'usuarios.gestionar', 'claves' => 'nuevo año cofrade empezar año tareas checklist'],
            ['ruta' => 'copias.index', 'patron' => 'copias.*', 'icono' => 'cloud-download', 'texto' => 'Copia de seguridad', 'permiso' => 'copias.gestionar', 'claves' => 'backup descargar exportar todo'],
            ['ruta' => 'proteccion-datos.index', 'patron' => 'proteccion-datos.*', 'icono' => 'shield-check', 'texto' => 'Protección de datos', 'permiso' => 'usuarios.gestionar', 'claves' => 'rgpd lopd consentimiento anonimizar derecho olvido'],
            ['ruta' => 'actividad.index', 'patron' => 'actividad.*', 'icono' => 'clock-history', 'texto' => 'Registro de actividad', 'permiso' => 'usuarios.gestionar', 'claves' => 'auditoria historial cambios quien modifico accesos log'],
            ['ruta' => 'perfil.editar', 'patron' => 'perfil.*', 'icono' => 'key', 'texto' => 'Cambiar contraseña', 'claves' => 'perfil clave', 'oculto' => true],
        ];
    }

    /** @return list<array{seccion: string, clave: string, enlaces: list<array<string, mixed>>}> */
    public static function grupos(User $usuario): array
    {
        $grupos = [];
        foreach (self::paraUsuario($usuario) as $enlace) {
            if (isset($enlace['seccion'])) {
                $grupos[] = ['seccion' => $enlace['seccion'], 'clave' => Str::slug($enlace['seccion']), 'enlaces' => []];
            } elseif ($grupos !== []) {
                $grupos[array_key_last($grupos)]['enlaces'][] = $enlace;
            }
        }

        return $grupos;
    }

    /** @return list<array<string, mixed>> */
    public static function paraUsuario(User $usuario, bool $incluirOcultos = false): array
    {
        $visibles = array_values(array_filter(self::enlaces(), fn (array $e) => isset($e['seccion'])
            || (($incluirOcultos || empty($e['oculto']))
                && (! isset($e['permiso']) || $usuario->canAny((array) $e['permiso']))
                && (! isset($e['sin_permiso']) || $usuario->cannot($e['sin_permiso'])))));

        return array_values(array_filter($visibles, fn (array $e, int $i) => ! isset($e['seccion'])
            || (isset($visibles[$i + 1]) && ! isset($visibles[$i + 1]['seccion'])), ARRAY_FILTER_USE_BOTH));
    }
}
