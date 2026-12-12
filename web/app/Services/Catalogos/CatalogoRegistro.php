<?php

namespace App\Services\Catalogos;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\CargoDaoInterface;
use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\CausaBajaDaoInterface;
use App\DAO\Contracts\CuentaDaoInterface;
use App\DAO\Contracts\EntidadPagoDaoInterface;
use App\DAO\Contracts\ProveedorDaoInterface;
use App\DAO\Contracts\SitioCortejoDaoInterface;
use App\DAO\Contracts\TronoDaoInterface;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Rules\IbanValido;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CatalogoRegistro
{
    /** @var array<string, DefinicionCatalogo>|null */
    private ?array $definiciones = null;

    /** @return array<string, DefinicionCatalogo> */
    public function todas(): array
    {
        return $this->definiciones ??= $this->construir();
    }

    public function obtener(string $clave): DefinicionCatalogo
    {
        return $this->todas()[$clave] ?? throw new NotFoundHttpException;
    }

    /** @return array<string, DefinicionCatalogo> */
    private function construir(): array
    {
        $nombreUnico = fn (string $tabla, int $max) => fn (?int $id) => [
            'nombre' => ['required', 'string', "max:{$max}", Rule::unique($tabla, 'nombre')->ignore($id)],
        ];

        $definiciones = [
            new DefinicionCatalogo(
                clave: 'anios',
                titulo: 'Años cofrades',
                singular: 'año cofrade',
                icono: 'calendar3',
                dao: AnioCofradeDaoInterface::class,
                campos: [
                    'anio_inicio' => ['etiqueta' => 'Año de inicio (p. ej. 2025 para 2025/26)', 'tipo' => 'number'],
                    'actual' => ['etiqueta' => 'Año cofrade en curso', 'tipo' => 'checkbox'],
                ],
                reglas: fn (?int $id) => [
                    'anio_inicio' => ['required', 'integer', 'between:1900,2200', Rule::unique('anios_cofrades', 'anio_inicio')->ignore($id)],
                    'actual' => ['boolean'],
                ],
            ),
            new DefinicionCatalogo(
                clave: 'cargos',
                titulo: 'Cargos de la junta',
                singular: 'cargo',
                icono: 'award',
                dao: CargoDaoInterface::class,
                campos: [
                    'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text'],
                    'orden' => ['etiqueta' => 'Orden', 'tipo' => 'number'],
                ],
                reglas: fn (?int $id) => $nombreUnico('cargos', 150)($id) + [
                    'orden' => ['required', 'numeric', 'between:0,999'],
                ],
            ),
            new DefinicionCatalogo(
                clave: 'tronos',
                titulo: 'Tronos',
                singular: 'trono',
                icono: 'flag',
                dao: TronoDaoInterface::class,
                campos: ['nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text']],
                reglas: $nombreUnico('tronos', 100),
            ),
            new DefinicionCatalogo(
                clave: 'sitios-cortejo',
                titulo: 'Sitios del cortejo',
                singular: 'sitio',
                icono: 'signpost-split',
                dao: SitioCortejoDaoInterface::class,
                campos: [
                    'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text'],
                    'precio' => ['etiqueta' => 'Precio de la papeleta (€)', 'tipo' => 'number'],
                    'plazas' => ['etiqueta' => 'Plazas (vacío = sin límite)', 'tipo' => 'number'],
                    'requiere_paso' => ['etiqueta' => 'Va asignado a un paso', 'tipo' => 'checkbox'],
                    'solicitable' => ['etiqueta' => 'Los hermanos pueden pedirlo desde la web', 'tipo' => 'checkbox'],
                    'orden' => ['etiqueta' => 'Orden en el cortejo', 'tipo' => 'number'],
                ],
                reglas: fn (?int $id) => $nombreUnico('sitios_cortejo', 100)($id) + [
                    'precio' => ['required', 'numeric', 'between:0,9999'],
                    'plazas' => ['nullable', 'integer', 'between:1,9999'],
                    'requiere_paso' => ['boolean'],
                    'solicitable' => ['boolean'],
                    'orden' => ['required', 'numeric', 'between:0,999'],
                ],
                grupo: 'Estación de penitencia',
                permiso: 'papeletas.editar',
            ),
            new DefinicionCatalogo(
                clave: 'causas-baja',
                titulo: 'Causas de baja',
                singular: 'causa de baja',
                icono: 'x-octagon',
                dao: CausaBajaDaoInterface::class,
                campos: ['nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text']],
                reglas: $nombreUnico('causas_baja', 100),
            ),
            new DefinicionCatalogo(
                clave: 'entidades-pago',
                titulo: 'Domicilios de pago',
                singular: 'domicilio de pago',
                icono: 'bank',
                dao: EntidadPagoDaoInterface::class,
                campos: [
                    'nombre' => ['etiqueta' => 'Entidad / forma de pago', 'tipo' => 'text'],
                    'localidad' => ['etiqueta' => 'Localidad / sucursal', 'tipo' => 'text'],
                    'entidad' => ['etiqueta' => 'Código entidad (4 dígitos)', 'tipo' => 'text'],
                    'sucursal' => ['etiqueta' => 'Código sucursal (4 dígitos)', 'tipo' => 'text'],
                ],
                reglas: fn (?int $id) => [
                    'nombre' => ['required', 'string', 'max:150'],
                    'localidad' => ['nullable', 'string', 'max:150'],
                    'entidad' => ['nullable', 'digits:4'],
                    'sucursal' => ['nullable', 'digits:4'],
                ],
            ),
            new DefinicionCatalogo(
                clave: 'cuentas',
                titulo: 'Cuentas y cajas',
                singular: 'cuenta',
                icono: 'wallet2',
                dao: CuentaDaoInterface::class,
                campos: [
                    'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text'],
                    'tipo' => ['etiqueta' => 'Tipo', 'tipo' => 'select', 'opciones' => Cuenta::TIPOS],
                    'iban' => ['etiqueta' => 'IBAN', 'tipo' => 'text'],
                    'saldo_inicial' => ['etiqueta' => 'Saldo inicial (€)', 'tipo' => 'number'],
                ],
                reglas: fn (?int $id) => $nombreUnico('cuentas', 100)($id) + [
                    'tipo' => ['required', Rule::in(array_keys(Cuenta::TIPOS))],
                    'iban' => ['nullable', 'string', new IbanValido],
                    'saldo_inicial' => ['required', 'numeric', 'between:-9999999,9999999'],
                ],
                grupo: 'Tesorería',
                permiso: 'tesoreria.editar',
            ),
            new DefinicionCatalogo(
                clave: 'categorias-movimiento',
                titulo: 'Categorías de ingresos y gastos',
                singular: 'categoría',
                icono: 'tags',
                dao: CategoriaMovimientoDaoInterface::class,
                campos: [
                    'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text'],
                    'tipo' => ['etiqueta' => 'Tipo', 'tipo' => 'select', 'opciones' => Movimiento::TIPOS],
                ],
                reglas: fn (?int $id) => $nombreUnico('categorias_movimiento', 100)($id) + [
                    'tipo' => ['required', Rule::in(array_keys(Movimiento::TIPOS))],
                ],
                grupo: 'Tesorería',
                permiso: 'tesoreria.editar',
            ),
            new DefinicionCatalogo(
                clave: 'proveedores',
                titulo: 'Proveedores',
                singular: 'proveedor',
                icono: 'shop',
                dao: ProveedorDaoInterface::class,
                campos: [
                    'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text'],
                    'nif' => ['etiqueta' => 'NIF / CIF', 'tipo' => 'text'],
                    'telefono' => ['etiqueta' => 'Teléfono', 'tipo' => 'text'],
                    'email' => ['etiqueta' => 'Correo electrónico', 'tipo' => 'text'],
                ],
                reglas: fn (?int $id) => $nombreUnico('proveedores', 150)($id) + [
                    'nif' => ['nullable', 'string', 'max:15'],
                    'telefono' => ['nullable', 'string', 'max:20'],
                    'email' => ['nullable', 'email:rfc', 'max:255'],
                ],
                grupo: 'Tesorería',
                permiso: 'tesoreria.editar',
            ),
        ];

        $resultado = [];
        foreach ($definiciones as $definicion) {
            $resultado[$definicion->clave] = $definicion;
        }

        return $resultado;
    }
}
