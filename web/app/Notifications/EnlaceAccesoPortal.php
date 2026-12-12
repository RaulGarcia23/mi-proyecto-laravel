<?php

namespace App\Notifications;

use App\Models\CuentaPortal;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EnlaceAccesoPortal extends Notification
{
    public function __construct(#[\SensitiveParameter] private readonly string $token) {}

    /** @return list<string> */
    public function via(CuentaPortal $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(CuentaPortal $notifiable): MailMessage
    {
        $minutos = (int) config('auth.passwords.cuentas_portal.expire', 60);

        return (new MailMessage)
            ->subject('Acceso a la zona de hermanos · '.config('resucitado.nombre'))
            ->greeting('¡Paz y bien!')
            ->line('Hemos recibido una petición para crear o cambiar la contraseña de la zona de hermanos con este correo.')
            ->action('Elegir contraseña', route('portal.contrasena.formulario', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line("El enlace caduca en {$minutos} minutos.")
            ->line('Si no lo has pedido tú, ignora este mensaje: tu acceso sigue igual.')
            ->salutation(config('resucitado.nombre'));
    }
}
