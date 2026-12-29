<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Models\Setting;
use App\Models\User;
use App\Support\Settings as SettingsStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSettingsSaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_mail_and_push_settings_from_filament_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->set('data.mail_mailer', 'smtp')
            ->set('data.mail_host', 'smtp.hostinger.com')
            ->set('data.mail_port', 465)
            ->set('data.mail_scheme', 'smtps')
            ->set('data.mail_username', 'no-reply@example.com')
            ->set('data.mail_password', 'secreto-smtp')
            ->set('data.push_enabled', true)
            ->set('data.push_vapid_public_key', 'pub-key-test')
            ->set('data.push_vapid_private_key', 'priv-key-test')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('smtp.hostinger.com', SettingsStore::get('mail', 'host'));
        $this->assertSame('secreto-smtp', SettingsStore::get('mail', 'password'));
        $this->assertTrue((bool) SettingsStore::get('push', 'enabled'));
        $this->assertSame('priv-key-test', SettingsStore::get('push', 'vapid_private_key'));

        // Raw DB value for password must not be plaintext.
        $rawPassword = Setting::where('group', 'mail')->where('key', 'password')->value('value');
        $this->assertNotSame('secreto-smtp', $rawPassword);

        // Password input left blank keeps the previously saved secret.
        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->set('data.mail_password', '')
            ->call('save');

        $this->assertSame('secreto-smtp', SettingsStore::get('mail', 'password'));
    }

    public function test_admin_can_generate_vapid_keys_from_panel_action(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->callAction('generateVapidKeys')
            ->assertHasNoActionErrors();

        $pub = SettingsStore::get('push', 'vapid_public_key');
        $priv = SettingsStore::get('push', 'vapid_private_key');

        $this->assertNotEmpty($pub);
        $this->assertNotEmpty($priv);
    }
}
