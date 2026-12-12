<?php

namespace App\Notifications;

use App\Services\RegistroHermanoService;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConfirmarRegistroHermano extends Notification
{
    public function __construct(
        private readonly string $nombre,
        private readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirma tu correo · '.config('resucitado.nombre'))
            ->greeting("¡Hola, {$this->nombre}!")
            ->line('Has pedido registrar este correo en tu ficha de hermano para entrar en la zona de hermanos.')
            ->action('Confirmar mi correo', $this->url)
            ->line('El enlace caduca en '.RegistroHermanoService::HORAS_ENLACE.' horas.')
            ->line('Si no has sido tú, ignora este mensaje: no se cambiará nada.')
            ->salutation(config('resucitado.nombre'));
    }
}
