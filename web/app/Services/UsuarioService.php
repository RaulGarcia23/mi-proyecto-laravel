<?php

namespace App\Services;

use App\DAO\Contracts\UsuarioDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\Hermano;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UsuarioService
{
    public const ROLES = [
        'admin' => 'Administrador',
        'secretaria' => 'Secretaría',
        'tesoreria' => 'Tesorería',
        'consulta' => 'Junta directiva',
    ];

    public function __construct(private readonly UsuarioDaoInterface $usuarios) {}

    public function paraAccesoLocal(): ?User
    {
        $email = config('resucitado.acceso_local.email');

        return $this->usuarios->primerAdministrador(is_string($email) ? $email : null);
    }

    public function porTokenCalendario(string $token): ?User
    {
        return strlen($token) >= 32 ? $this->usuarios->porTokenCalendario($token) : null;
    }

    /** @return LengthAwarePaginator<int, User> */
    public function paginar(): LengthAwarePaginator
    {
        return $this->usuarios->paginar((int) config('resucitado.por_pagina', 25));
    }

    public function obtener(int $id): User
    {
        return $this->usuarios->obtenerPorId($id);
    }

    /** @param array{name: string, email: string, password: string, rol: string} $datos */
    public function crear(array $datos): User
    {
        return DB::transaction(function () use ($datos) {
            $usuario = $this->usuarios->crear([
                'name' => $datos['name'],
                'email' => $datos['email'],
                'password' => $datos['password'],
            ]);
            $this->usuarios->asignarRol($usuario, $datos['rol']);

            return $usuario;
        });
    }

    /** @param array{name: string, email: string|null, password?: string|null, rol: string} $datos */
    public function actualizar(User $usuario, array $datos, User $actor): User
    {
        if ($usuario->is($actor) && $datos['rol'] !== 'admin' && $usuario->hasRole('admin')) {
            throw new ReglaNegocioException('No puedes quitarte a ti mismo el rol de administrador.');
        }

        return DB::transaction(function () use ($usuario, $datos) {
            $campos = ['name' => $datos['name'], 'email' => $datos['email']];
            if (! empty($datos['password'])) {
                $campos['password'] = $datos['password'];
            }
            $this->usuarios->actualizar($usuario, $campos);
            $this->usuarios->asignarRol($usuario, $datos['rol']);

            return $usuario;
        });
    }

    public function eliminar(User $usuario, User $actor): void
    {
        $this->comprobarEliminable($usuario, $actor);
        $this->usuarios->eliminar($usuario);
    }

    public function comprobarEliminable(User $usuario, User $actor): void
    {
        if ($usuario->is($actor)) {
            throw new ReglaNegocioException('No puedes eliminar tu propio usuario.');
        }

        if ($usuario->hasRole('admin') && $this->usuarios->contarConRol('admin') <= 1) {
            throw new ReglaNegocioException('Debe existir al menos un administrador.');
        }
    }

    public function deHermano(Hermano $hermano): ?User
    {
        return $this->usuarios->porHermano($hermano->id);
    }

    public function rolDe(?User $usuario): ?string
    {
        $rol = $usuario?->getRoleNames()->first();

        return is_string($rol) ? $rol : null;
    }

    public function asignarRolAHermano(Hermano $hermano, ?string $rol, User $actor, ?string $email = null, ?string $password = null): ?User
    {
        $usuario = $this->deHermano($hermano);

        if ($rol === null) {
            if ($usuario !== null) {
                $this->eliminar($usuario, $actor);
            }

            return null;
        }

        if (! isset(self::ROLES[$rol])) {
            throw new ReglaNegocioException('Ese rol no existe.');
        }

        if ($hermano->baja) {
            throw new ReglaNegocioException('No se puede dar acceso a la gestión a un hermano de baja.');
        }

        if ($usuario !== null) {
            if ($rol !== 'admin' && $usuario->hasRole('admin') && $this->usuarios->contarConRol('admin') <= 1) {
                throw new ReglaNegocioException('Debe existir al menos un administrador.');
            }

            $email = $this->emailLibre($email ?: ($usuario->email ?? $hermano->email), $usuario);

            return $this->actualizar($usuario, ['name' => $hermano->nombre_completo, 'email' => $email, 'password' => $password, 'rol' => $rol], $actor);
        }

        if ($password === null || $password === '') {
            throw new ReglaNegocioException('Indica una contraseña para crear el usuario de '.$hermano->nombre_completo.'.');
        }

        $email = $this->emailLibre($email ?: $hermano->email, null);

        return DB::transaction(function () use ($hermano, $rol, $email, $password) {
            $usuario = $this->usuarios->crear(['name' => $hermano->nombre_completo, 'email' => $email, 'password' => $password, 'hermano_id' => $hermano->id]);
            $this->usuarios->asignarRol($usuario, $rol);

            return $usuario;
        });
    }

    private function emailLibre(?string $email, ?User $usuario): ?string
    {
        if ($email === null || $email === '') {
            return null;
        }

        $otro = $this->usuarios->porEmail($email);
        if ($otro !== null && ! $otro->is($usuario)) {
            throw new ReglaNegocioException("El correo {$email} ya lo usa el usuario «{$otro->name}». Indica otro correo.");
        }

        return $email;
    }
}
