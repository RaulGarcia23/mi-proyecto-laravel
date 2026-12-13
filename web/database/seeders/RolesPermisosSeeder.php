<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesPermisosSeeder extends Seeder
{
    public const PERMISOS = [
        'hermanos.ver', 'hermanos.editar',
        'listados.ver',
        'cuotas.ver', 'cuotas.editar',
        'junta.ver', 'junta.editar',
        'reuniones.ver', 'reuniones.editar',
        'catalogos.editar',
        'tesoreria.ver', 'tesoreria.editar',
        'enseres.ver', 'enseres.editar',
        'papeletas.ver', 'papeletas.editar',
        'costaleros.ver',
        'loteria.ver', 'loteria.editar',
        'agenda.editar',
        'caridad.ver', 'caridad.editar',
        'donativos.ver', 'donativos.editar',
        'ventas.ver', 'ventas.editar',
        'web.editar',
        'usuarios.gestionar',
        'copias.gestionar',
    ];

    public const ROLES = [
        'admin' => self::PERMISOS,
        'secretaria' => [
            'hermanos.ver', 'hermanos.editar', 'listados.ver',
            'junta.ver', 'junta.editar', 'reuniones.ver', 'reuniones.editar', 'catalogos.editar',
            'enseres.ver', 'enseres.editar',
            'papeletas.ver', 'papeletas.editar', 'costaleros.ver', 'agenda.editar',
            'caridad.ver', 'caridad.editar',
            'donativos.ver', 'donativos.editar', 'ventas.ver', 'ventas.editar',
            'web.editar',
        ],
        'tesoreria' => [
            'hermanos.ver', 'cuotas.ver', 'cuotas.editar', 'junta.ver', 'reuniones.ver',
            'tesoreria.ver', 'tesoreria.editar', 'enseres.ver',
            'papeletas.ver', 'papeletas.editar', 'costaleros.ver', 'loteria.ver', 'loteria.editar',
            'caridad.ver', 'caridad.editar',
            'donativos.ver', 'donativos.editar', 'ventas.ver', 'ventas.editar',
        ],
        'consulta' => ['junta.ver', 'reuniones.ver', 'papeletas.ver', 'costaleros.ver'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISOS as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES as $rol => $permisos) {
            Role::findOrCreate($rol, 'web')->syncPermissions($permisos);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
