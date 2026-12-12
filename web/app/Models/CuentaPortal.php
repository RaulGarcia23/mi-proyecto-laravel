<?php

namespace App\Models;

use App\Notifications\EnlaceAccesoPortal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $email
 * @property string|null $password
 * @property Carbon|null $ultimo_acceso_en
 * @property-read string $name
 */
#[Table('cuentas_portal')]
#[Fillable(['email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class CuentaPortal extends Authenticatable
{
    use Notifiable;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'ultimo_acceso_en' => 'datetime',
        ];
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new EnlaceAccesoPortal($token));
    }

    /** @return Attribute<string, never> */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => "{$this->email} (zona de hermanos)");
    }
}
