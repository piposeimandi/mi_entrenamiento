<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:create {email : Correo del administrador} {--name=Administrador} {--password=}';

    protected $description = 'Crea o promueve un usuario a administrador del panel /admin.';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $password = $this->option('password') ?: Str::password(16);

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $this->option('name'),
                'password' => Hash::make($password),
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        $user->notificationPreference()->firstOrCreate([]);

        $this->info("Administrador listo: {$user->email}");
        $this->line("Contraseña inicial: {$password}");
        $this->warn('Guardá esta contraseña; cambiala luego desde el perfil.');

        return self::SUCCESS;
    }
}
