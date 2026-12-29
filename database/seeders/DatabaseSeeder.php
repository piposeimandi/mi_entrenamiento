<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Settings::set('app', 'name', 'Mi Entrenamiento');
        Settings::set('app', 'default_notification_title', '¡Hora de entrenar!');
        Settings::set('app', 'default_notification_body', 'Tenés una rutina programada para hoy. ¡Dale que podés!');

        Settings::set('mail', 'mailer', env('MAIL_MAILER', 'log'));
        Settings::set('push', 'enabled', false);
        Settings::set('push', 'vapid_subject', 'mailto:admin@localhost');

        $email = env('ADMIN_EMAIL', app()->environment('local') ? 'admin@example.com' : null);
        $password = env('ADMIN_PASSWORD', app()->environment('local') ? 'password' : null);

        if ($email && $password) {
            $admin = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => 'Administrador',
                    'password' => Hash::make($password),
                    'is_admin' => true,
                    'email_verified_at' => now(),
                    'timezone' => 'America/Argentina/Buenos_Aires',
                ]
            );

            $admin->notificationPreference()->firstOrCreate([]);
        }
    }
}
