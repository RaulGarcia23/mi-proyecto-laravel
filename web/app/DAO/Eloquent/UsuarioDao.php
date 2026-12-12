<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\UsuarioDaoInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends EloquentDao<User>
 */
class UsuarioDao extends EloquentDao implements UsuarioDaoInterface
{
    protected function modelo(): string
    {
        return User::class;
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy('name');
    }

    public function paginar(int $porPagina): LengthAwarePaginator
    {
        return $this->consulta()->with(['roles', 'hermano'])->orderBy('name')->paginate($porPagina);
    }

    public function asignarRol(User $usuario, string $rol): void
    {
        $usuario->syncRoles([$rol]);
    }

    public function porTokenCalendario(string $token): ?User
    {
        return $this->consulta()->where('token_calendario', $token)->first();
    }

    public function primerAdministrador(?string $email): ?User
    {
        return $this->consulta()
            ->role('admin')
            ->when($email !== null && $email !== '', fn (Builder $q) => $q->where('email', $email))
            ->orderBy('id')
            ->first();
    }

    public function guardarTokenCalendario(User $usuario, string $token): void
    {
        $usuario->forceFill(['token_calendario' => $token])->save();
    }

    public function contarConRol(string $rol): int
    {
        return $this->consulta()->role($rol)->count();
    }

    public function porHermano(int $hermanoId): ?User
    {
        return $this->consulta()->with('roles')->where('hermano_id', $hermanoId)->first();
    }

    public function porEmail(string $email): ?User
    {
        return $this->consulta()->where('email', $email)->first();
    }
}
