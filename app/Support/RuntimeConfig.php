<?php

namespace App\Support;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class RuntimeConfig
{
    /**
     * Apply database-stored mail settings at runtime so SMTP can be edited
     * from the admin panel without touching .env files.
     */
    public static function applyMail(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $settings = Settings::group('mail');

            if (empty($settings) || empty($settings['mailer'])) {
                return;
            }

            config(['mail.default' => $settings['mailer']]);

            if ($settings['mailer'] === 'smtp') {
                config([
                    'mail.mailers.smtp.host' => $settings['host'] ?? config('mail.mailers.smtp.host'),
                    'mail.mailers.smtp.port' => (int) ($settings['port'] ?? config('mail.mailers.smtp.port')),
                    'mail.mailers.smtp.scheme' => $settings['scheme'] ?? 'smtp',
                    'mail.mailers.smtp.username' => $settings['username'] ?: null,
                    'mail.mailers.smtp.password' => $settings['password'] ?: null,
                ]);
            }

            if (! empty($settings['from_address'])) {
                config(['mail.from.address' => $settings['from_address']]);
            }

            if (! empty($settings['from_name'])) {
                config(['mail.from.name' => $settings['from_name']]);
            }

            // Force Laravel's MailManager to rebuild transports with the new config.
            foreach (array_keys(config('mail.mailers', [])) as $mailerName) {
                Mail::purge($mailerName);
            }
        } catch (\Throwable) {
            // Never break console/CLI boot if the database is temporarily unavailable.
        }
    }
}
