<?php

namespace App\DAO\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * @extends DaoInterface<User>
 */
interface UsuarioDaoInterface extends DaoInterface
{
    /** @return LengthAwarePaginator<int, User> */
    public function paginar(int $porPagina): LengthAwarePaginator;

    public function asignarRol(User $usuario, string $rol): void;

    public function contarConRol(string $rol): int;

    public function porTokenCalendario(string $token): ?User;

    public function primerAdministrador(?string $email): ?User;

    public function guardarTokenCalendario(User $usuario, string $token): void;

    public function porHermano(int $hermanoId): ?User;

    public function porEmail(string $email): ?User;
}
