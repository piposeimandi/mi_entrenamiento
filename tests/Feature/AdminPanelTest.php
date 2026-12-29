<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\RuntimeConfig;
use App\Support\Settings;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/configuracion')->assertForbidden();
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_access_admin_pages(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/users/create')->assertOk();
        $this->actingAs($admin)->get('/admin/configuracion')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
    }

    public function test_settings_are_persisted_and_secrets_are_encrypted_in_database(): void
    {
        Settings::set('mail', 'host', 'smtp.hostinger.com');
        Settings::set('mail', 'password', 'mi-super-secreto', encrypted: true);

        $raw = Setting::query()->where('group', 'mail')->where('key', 'password')->value('value');

        // Raw DB value must NOT be plaintext, and must decrypt properly.
        $this->assertNotSame('mi-super-secreto', $raw);
        $this->assertSame('mi-super-secreto', Crypt::decryptString($raw));
        $this->assertSame('mi-super-secreto', Settings::get('mail', 'password'));
        $this->assertSame('smtp.hostinger.com', Settings::get('mail', 'host'));
    }

    public function test_first_registered_user_becomes_admin_for_hostinger_bootstrap(): void
    {
        $response = $this->post('/register', [
            'name' => 'Primer Usuario',
            'email' => 'primero@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'primero@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue((bool) $user->is_admin);
        $this->assertNotNull($user->email_verified_at);
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $user->id,
            'push_enabled' => false,
            'email_enabled' => false,
        ]);
    }

    public function test_second_registered_user_is_not_admin(): void
    {
        User::factory()->create(['is_admin' => true]);

        $this->post('/register', [
            'name' => 'Segundo Usuario',
            'email' => 'segundo@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'segundo@example.com')->first();

        $this->assertNotNull($user);
        $this->assertFalse((bool) $user->is_admin);
        $this->assertNull($user->email_verified_at);
    }

    public function test_runtime_config_applies_smtp_settings_from_database_without_touching_env(): void
    {
        Mail::mailer('smtp'); // Resolve transport before changing settings.

        Settings::set('mail', 'mailer', 'smtp');
        Settings::set('mail', 'host', 'smtp.hostinger.com');
        Settings::set('mail', 'port', 465);
        Settings::set('mail', 'scheme', 'smtps');
        Settings::set('mail', 'username', 'no-reply@example.com');
        Settings::set('mail', 'password', 'super-secreto', encrypted: true);
        Settings::set('mail', 'from_address', 'no-reply@example.com');
        Settings::set('mail', 'from_name', 'Mi Entrenamiento');

        RuntimeConfig::applyMail();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.hostinger.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('super-secreto', config('mail.mailers.smtp.password'));
        $this->assertSame('no-reply@example.com', config('mail.from.address'));

        // Verify Symfony transport was rebuilt with the new host/port/scheme.
        $transport = Mail::mailer('smtp')->getSymfonyTransport();
        $this->assertInstanceOf(EsmtpTransport::class, $transport);
        $this->assertSame('smtp.hostinger.com', $transport->getStream()->getHost());
        $this->assertSame(465, $transport->getStream()->getPort());
        $this->assertSame('no-reply@example.com', $transport->getUsername());
    }

    public function test_admin_login_response_ignores_stale_user_app_intended_url(): void
    {
        Filament::setServingStatus(true);
        Filament::setCurrentPanel('admin');

        $request = Request::create('/admin/login', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('url.intended', url('/dashboard'));

        $response = app(LoginResponse::class)->toResponse($request);

        $this->assertSame(url('/admin'), $response->getTargetUrl());
    }

    public function test_admin_login_response_keeps_admin_panel_intended_url(): void
    {
        Filament::setCurrentPanel('admin');

        $intendedAdminUrl = url('/admin/users');
        $request = Request::create('/admin/login', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('url.intended', $intendedAdminUrl);

        $response = app(LoginResponse::class)->toResponse($request);

        $this->assertSame($intendedAdminUrl, $response->getTargetUrl());
    }

    public function test_unverified_user_cannot_access_training_dashboard(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('verification.notice'));
    }
}
