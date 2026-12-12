<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('resucitado.admin.email');
        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        $password = (string) config('resucitado.admin.password');
        $generada = $password === '';
        if ($generada) {
            $password = Str::password(16, symbols: false);
        }

        $usuario = User::query()->create([
            'name' => (string) config('resucitado.admin.name'),
            'email' => $email,
            'password' => $password,
        ]);
        $usuario->assignRole('admin');

        $this->command?->info("Usuario administrador creado: {$email}");
        if ($generada) {
            $this->command?->warn("Contraseña generada (cámbiala tras entrar): {$password}");
        }
    }
}
