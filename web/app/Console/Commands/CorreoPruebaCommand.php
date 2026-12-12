<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('resucitado:correo-prueba {email : Dirección a la que enviar la prueba}')]
#[Description('Envía un correo de prueba para comprobar la configuración MAIL_* del .env')]
class CorreoPruebaCommand extends Command
{
    public function handle(): int
    {
        $email = (string) $this->argument('email');
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error("«{$email}» no es un correo válido.");

            return self::INVALID;
        }

        $mailer = (string) config('mail.default');
        $this->line("Enviando con «{$mailer}» desde ".config('mail.from.address').'…');

        try {
            Mail::raw('Si lees esto, el envío de correos de '.config('resucitado.nombre').' funciona correctamente.', function ($mensaje) use ($email) {
                $mensaje->to($email)->subject('Correo de prueba · '.config('resucitado.nombre'));
            });
        } catch (Throwable $e) {
            $this->error('No se ha podido enviar: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info($mailer === 'log' ? 'Hecho, pero MAIL_MAILER=log: el correo está en storage/logs/laravel.log, no se ha enviado de verdad.' : "Enviado a {$email}. Revisa la bandeja de entrada (y la de spam).");

        return self::SUCCESS;
    }
}
