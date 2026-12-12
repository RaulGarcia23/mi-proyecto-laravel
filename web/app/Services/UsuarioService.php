<?php

namespace App\Services;

use App\DAO\Contracts\UsuarioDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UsuarioService
{
    public const ROLES = [
        'admin' => 'Administrador',
        'secretaria' => 'Secretaría',
        'tesoreria' => 'Tesorería',
        'consulta' => 'Solo consulta',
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

    /** @param array{name: string, email: string, password?: string|null, rol: string} $datos */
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
        if ($usuario->is($actor)) {
            throw new ReglaNegocioException('No puedes eliminar tu propio usuario.');
        }

        if ($usuario->hasRole('admin') && $this->usuarios->contarConRol('admin') <= 1) {
            throw new ReglaNegocioException('Debe existir al menos un administrador.');
        }

        $this->usuarios->eliminar($usuario);
    }
}
