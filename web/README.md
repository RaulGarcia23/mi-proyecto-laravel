# Hermandad del Resucitado · Gestión de hermanos

Aplicación web (Laravel 13 + Bootstrap 5) que sustituye a `Resucitado.accdb`.

## Requisitos

- XAMPP con **PHP 8.3 o superior** (probado con PHP 8.5) y MariaDB/MySQL (probado con la MariaDB 10.4 de XAMPP).
  Si tu XAMPP trae PHP 8.2, sustituye la carpeta `C:\xampp\php` por PHP 8.4/8.5 *VS17 x64 Thread Safe* de
  windows.php.net (conserva y adapta el `php.ini`).
- Extensiones PHP activas en `php.ini`: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `intl`, `zip`.
- [Composer](https://getcomposer.org) y Node.js 20+ (para compilar CSS/JS con `npm install` y `npm run build`, que genera `public/build`).

## Instalación en XAMPP

1. Copia la carpeta `c:\resu` (o clónala) y, en `c:\resu\web`:

   ```powershell
   composer install --no-dev --optimize-autoloader
   npm install
   npm run build
   copy .env.example .env
   php artisan key:generate
   ```

2. Crea la base de datos en phpMyAdmin (`http://localhost/phpmyadmin`):
   nombre `resucitado`, cotejamiento `utf8mb4_unicode_ci`.

3. Revisa en `.env` los datos de conexión (`DB_*`) y el administrador inicial
   (`ADMIN_EMAIL`, `ADMIN_PASSWORD`; si la contraseña queda vacía se genera una aleatoria y se muestra por pantalla).
   El nombre oficial y la localidad que aparecen en actas, convocatorias y solicitudes se cambian con
   `HERMANDAD_NOMBRE_OFICIAL` y `HERMANDAD_LOCALIDAD` (por defecto, los del Access y Alcalá la Real).
   Estos datos, el CIF y los de las remesas SEPA también se pueden cambiar desde la propia web, en
   **Administración › Ajustes** (lo que se guarda ahí tiene prioridad sobre el `.env`).

4. Crea las tablas, roles y catálogos:

   ```powershell
   php artisan migrate --seed
   ```

5. Importa los datos del Access (ver abajo).

6. Configura Apache para que el *DocumentRoot* apunte a `web\public`. En
   `C:\xampp\apache\conf\extra\httpd-vhosts.conf` (el primer bloque mantiene `http://localhost` y phpMyAdmin):

   ```apache
   <VirtualHost *:80>
       ServerName localhost
       DocumentRoot "C:/xampp/htdocs"
   </VirtualHost>

   <VirtualHost *:80>
       ServerName resucitado.local
       ServerAlias resucitado.localhost
       DocumentRoot "C:/resu/web/public"
       <Directory "C:/resu/web/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

   y añade `127.0.0.1 resucitado.local` a `C:\Windows\System32\drivers\etc\hosts` (Bloc de notas como
   administrador). Reinicia Apache y entra en `http://resucitado.local` (o `http://resucitado.localhost`,
   que en Chrome, Edge y Firefox funciona sin tocar el fichero hosts). Pon esa dirección en `APP_URL`.

7. Para que Apache y MySQL arranquen solos al encender el ordenador: abre el *XAMPP Control Panel* como
   administrador y marca la casilla **Service** de Apache y de MySQL (se instalan como servicios de Windows
   con inicio automático).

8. En producción pon `APP_ENV=production` y `APP_DEBUG=false` en `.env`, y ejecuta
   `php artisan config:cache`, `php artisan route:cache` y `php artisan view:cache`.

## Importación desde Access

Requiere el *Microsoft Access Database Engine* (64 bits), que ya viene con Office.

```powershell
powershell -ExecutionPolicy Bypass -File ..\migracion\exportar-access.ps1
php artisan resucitado:importar
```

El primer comando vuelca cada tabla del `.accdb` a JSON en `migracion\datos` (contiene datos
personales: no la compartas). El segundo los carga en MySQL en una única transacción y muestra un
informe de avisos. Reglas aplicadas:

| Situación en el Access | Qué hace la importación |
|---|---|
| Ficha duplicada (mismo nº de hermano, p. ej. 246) | Se importa la primera y se omite la duplicada |
| Años cofrades usados pero no dados de alta (2016/17, 2025/26) | Se crean en el catálogo |
| «Año de alta» con formato fecha (`080618`) | Se guarda como fecha de alta y se deduce el año cofrade (empieza en septiembre, configurable en `config/resucitado.php`) |
| DNI de 8 dígitos sin letra | Se calcula y añade la letra |
| Erratas en catálogos («Vocalia», «Consejeroa») | Se emparejan ignorando tildes y símbolos |
| Motivo de baja que no está en el catálogo | Causa «Otros» y el texto original va a observaciones |
| Email no válido | Se vacía y el valor original va a observaciones |
| Junta directiva sin nº de hermano | Se vincula por nombre; si no coincide se guarda solo el nombre |
| Provincias escritas de varias formas | Se normalizan (Jaén, Córdoba…) |

## Arquitectura

Patrón MVC por capas, con DAOs detrás de interfaces para poder cambiar la persistencia sin tocar
la lógica de negocio:

```
Petición HTTP
  └─ routes/web.php (middleware auth + permission:*)
      └─ Http/Controllers     → finos: validan (FormRequest), llaman a un Service y devuelven vista/PDF/Excel
          └─ Services          → reglas de negocio (altas, bajas, cuotas, listados, etiquetas, importación…)
              └─ DAO/Contracts → interfaces (HermanoDaoInterface, ReunionDaoInterface…)
                  └─ DAO/Eloquent → implementaciones con consultas Eloquent
                      └─ Models  → entidades: atributos, casts, relaciones y accessors (sin consultas)
```

| Carpeta | Contenido |
|---|---|
| `app/DAO/Contracts` | Interfaces de acceso a datos (`DaoInterface` genérica + específicas) |
| `app/DAO/Eloquent` | Implementaciones (`EloquentDao`, `EloquentCatalogoDao` como base) |
| `app/Providers/DaoServiceProvider.php` | Enlaza cada interfaz con su implementación |
| `app/Services` | Lógica de negocio; `Catalogos/` (CRUD genérico) e `Importacion/` (Access) |
| `app/DTO` | Objetos de transferencia: `FiltroHermanos`, `Recibo`, `Listado`, `Etiqueta`… |
| `app/Http/Requests` | Validación de formularios |
| `app/Support`, `app/Rules` | Utilidades IBAN/DNI y reglas de validación |
| `app/Exceptions/ReglaNegocioException` | Errores de negocio; se muestran como aviso en pantalla |
| `resources/views` | Blade + Bootstrap 5 (`pdf/` para los documentos) |

Para añadir una funcionalidad: migración → modelo → interfaz DAO + implementación (y su binding en
`DaoServiceProvider`) → servicio → FormRequest → controlador → ruta con permiso → vista → tests.

## Roles

| Rol | Permisos |
|---|---|
| Administrador | Todo, incluida la gestión de usuarios |
| Secretaría | Hermanos (alta, edición, bajas, duplicados), listados, etiquetas, junta, reuniones, catálogos, inventario de enseres y túnicas, papeletas de sitio, agenda, caridad, ver cuotas y lotería |
| Tesorería | Ver hermanos, listados, cuotas y recibos, modificar importes, **cobro de cuotas, remesas SEPA, ingresos y gastos, presupuesto, facturas, cuentas, categorías y proveedores**, papeletas de sitio, lotería, caridad, ver inventario |
| Solo consulta | Ver hermanos, listados, cuotas, junta, reuniones, inventario y túnicas, papeletas y lotería (no ve caridad) |

La tesorería solo la ven Administrador y Tesorería. Las facturas se guardan fuera de la carpeta pública
(`storage/app/private/facturas`) y solo se sirven a usuarios con permiso. Los Ajustes y la copia de
seguridad solo los ve el Administrador.

## Editar hermanos en Excel

En *Hermanos › Editar en Excel* (permiso de editar hermanos) se descarga un Excel con los hermanos
filtrados y los datos elegidos. Se cambia, se sube y se muestra una revisión con cada cambio
(antes → después) y los errores por fila; no se guarda nada hasta pulsar *Aplicar cambios*. La fila se
identifica por la columna «Nº»; las columnas que no estén no se tocan y una celda vacía borra el dato.
Cada cambio queda en el historial del hermano. Los anonimizados no se pueden editar así.
Marcando «Dar de alta las filas nuevas» también se dan de alta hermanos (filas con el «Nº» vacío o con un
número que no existe; hay una plantilla para descargar). No se da de alta si ya existe alguien con el
mismo DNI o con el mismo nombre y fecha de nacimiento.

El Inicio muestra al administrador una lista de **primeros pasos** (CIF, cuota, cuenta con IBAN,
categorías, pasos, precios de papeletas, junta, usuarios y primera copia) hasta que estén hechos. Los
avisos del Inicio se guardan 5 minutos y se recalculan en cuanto alguien guarda algo.

## Papeletas de sitio, costaleros y lotería

- **Papeletas de sitio**: los sitios, precios y plazas se configuran en *Catálogos › Sitios del cortejo*.
  Se emiten por nº de hermano; se imprimen (3 por folio), se sacan el cortejo en PDF/Excel y la
  recaudación se pasa a tesorería con un botón (categoría *Papeletas de sitio* si existe).
- **Costaleros**: altura, trabajadera y puesto se rellenan en la ficha del hermano. Los ensayos e
  igualás son reuniones de tipo *Ensayo* / *Igualá*; la asistencia se pasa igual que en los cabildos.
- **Lotería**: se crea el sorteo, se generan los talonarios, se entregan (a un hermano o a cualquier
  persona) y se liquidan. El dinero liquidado se pasa a tesorería (categoría *Lotería* si existe).

## Túnicas, presupuesto, caridad y duplicados

- **Túnicas** (permisos de enseres): alta una a una o en lote por talla (códigos `T-0001`…), entrega a un
  hermano por nº con fianza opcional, devolución y devolución de fianza, resumen por tallas e historial.
  El Inicio avisa de túnicas de años anteriores sin devolver.
- **Presupuesto** (*Tesorería › Presupuesto*): importe previsto por categoría y año frente a lo real
  (solo movimientos pagados). Se puede rellenar con el presupuesto o con lo real del año anterior.
  PDF para el cabildo de cuentas y Excel.
- **Caridad** (permisos `caridad.ver` / `caridad.editar`): registro de ayudas con tipo, destinatario
  (iniciales o referencia), entidad e importe; opcionalmente se apuntan como gasto en tesorería
  (categoría *Caridad* u *Obra social*). La memoria en PDF no incluye destinatarios; la detallada sí.
- **Duplicados** (*Hermanos › Herramientas*): detecta fichas con el mismo DNI, mismo nombre y fecha de
  nacimiento, mismo email o mismo nombre. Al unir se elige la ficha que se conserva y qué dato
  queda de cada una; recibos, papeletas, asistencias, cargos, talonarios y túnicas pasan a la que se
  conserva y la otra se elimina (sus datos quedan en el historial).

## Libro registro, impagos, bienhechores, ventas y memoria

- **Libro registro de hermanos** (*Hermanos › Impresos*): PDF apaisado con todos los hermanos por número
  (altas y bajas), diligencias de apertura y cierre y firmas de la junta del año en curso.
- **Bajas por impago** (*Cobro de cuotas › Morosos*): filtro «con al menos N años sin pagar», carta de aviso
  en PDF para los marcados y baja en bloque con fecha, causa (se propone la que contenga «impago» o «pago»)
  y opción de anular sus recibos pendientes. La baja necesita permiso de editar hermanos.
- **Bienhechores** (permisos `donativos.*`): donativos en dinero o en especie, de hermanos o de terceros,
  anónimos si se pide, con carta de agradecimiento en PDF y, si es dinero, ingreso en tesorería
  (categoría *Donativos* si existe).
- **Ventas de recuerdos** (permisos `ventas.*`): productos con precio y stock, ventas, entradas y salidas
  de stock y paso a tesorería de lo vendido (categoría *Ventas* si existe; necesita `tesoreria.editar`).
- **Memoria anual** (*Informes › Memoria anual*): PDF con portada, presentación opcional y los apartados
  elegidos (censo, junta, cabildos, cultos, estación de penitencia, caridad, bienhechores, patrimonio y
  cuentas). Cada usuario solo puede incluir los apartados que tiene permiso para ver.

## Acceso automático en el propio ordenador

Con `APP_ENV=local` y `ACCESO_LOCAL_AUTOMATICO=true` en el `.env`, al abrir la web desde el mismo
ordenador (`127.0.0.1`, `localhost`, cualquier `*.localhost` o los nombres de `ACCESO_LOCAL_HOSTS`, por
defecto `resucitado.local`) se entra sin contraseña como el primer administrador (o el de
`ACCESO_LOCAL_EMAIL`). No funciona desde otros equipos de la red, a través de un proxy ni con
`APP_ENV=production`. Tras «Cerrar sesión» no vuelve a entrar solo hasta que se inicie sesión a mano.
**Desactívalo antes de subir la web a un servidor.**

## Agenda

Cultos y actos propios, más las reuniones y la estación de penitencia. Cada usuario tiene un enlace
`.ics` personal para suscribirse desde Google Calendar, iPhone u Outlook (se puede renovar si se filtra).

## Protección de datos (RGPD)

En la ficha se anota el consentimiento (fecha, fotos, comunicaciones). *Sus datos (RGPD)* genera el PDF
para el derecho de acceso. En *Administración › Protección de datos* se anonimizan las bajas antiguas
(por defecto, más de 5 años): se borran los datos personales y su historial y se conservan número,
sexo y fechas para las estadísticas. **No se puede deshacer.**

## Cobro de cuotas y remesas SEPA

1. En **Cobro de cuotas** se generan los recibos del año (uno por hermano activo). Los hermanos con IBAN
   válido quedan como *domiciliación*; el resto, como *efectivo* (se puede cambiar en cada recibo).
2. Los cobros en mano se marcan uno a uno o en bloque. Las devoluciones se registran con el motivo del banco.
3. En **Remesas SEPA** se crea la remesa con los recibos domiciliados pendientes y se descarga el fichero
   XML (formato `pain.008.001.02`, adeudos CORE) para subirlo a la banca online.
4. Cuando el banco abona la remesa se marca como cobrada (opcionalmente registra el ingreso en tesorería).

Para las remesas hace falta indicar el CIF en *Ajustes* (el identificador de acreedor se calcula solo) y
que la cuenta del banco tenga IBAN en *Catálogos › Cuentas*. La referencia de cada orden de domiciliación
es `RESU` + nº de hermano (6 cifras) y su fecha es la del campo *Fecha de la orden de domiciliación*.
Antes de la primera remesa real, conviene enviar una de prueba al banco.

## Copias de seguridad

En **Administración › Copia de seguridad** se descarga un ZIP con toda la base de datos en SQL y todos
los ficheros (fotos y facturas), con instrucciones de restauración (`LEEME.txt`). Se puede proteger con
contraseña (AES-256; para abrirlo hace falta 7-Zip o similar). Requiere la extensión `zip` de PHP.

Además se guardan **copias automáticas** en `storage/app/private/copias` (se conservan las 8 últimas):

- Al usar la web, si la última tiene más de 7 días se crea otra al terminar la petición.
- O con el programador de tareas de Windows, cada día: `php artisan schedule:run` en la carpeta del
  proyecto (lanza `resucitado:copia` los lunes a las 03:00). También se puede ejecutar a mano.

Variables de `.env`: `COPIAS_AUTOMATICAS` (true/false), `COPIAS_CADA_DIAS`, `COPIAS_CONSERVAR` y
`COPIAS_CONTRASENA` (cifra las automáticas). Están en el mismo servidor: descárgalas de vez en cuando
a un USB o a la nube.

## Calidad y tests

```powershell
composer test      # PHPUnit: Unit (servicios con DAOs simulados), Integration (DAOs e importador), Feature (HTTP)
composer analyse   # Larastan nivel 6
composer lint      # Pint (estilo)
composer calidad   # las tres cosas
```

Los tests usan SQLite en memoria; no tocan la base de datos real.
