<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HostingerMoldTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_hostinger_operations_pages(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get('/admin/database-migrations')->assertOk();
        $this->actingAs($admin)->get('/admin/clear-cache')->assertOk();
        $this->actingAs($admin)->get('/admin/scheduled-tasks')->assertOk();
    }

    public function test_non_admin_cannot_access_hostinger_operations_pages(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get('/admin/database-migrations')->assertForbidden();
        $this->actingAs($user)->get('/admin/clear-cache')->assertForbidden();
        $this->actingAs($user)->get('/admin/scheduled-tasks')->assertForbidden();
    }

    public function test_manual_is_available_for_authenticated_verified_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/manual')->assertOk()->assertSee('Manual rápido');
    }

    public function test_deploy_record_command_creates_version(): void
    {
        $this->artisan('deploy:record', ['--note' => 'Prueba', '--branch' => 'hostinger', '--env' => 'testing'])
            ->assertSuccessful();

        $this->assertDatabaseHas('deploy_versions', [
            'note' => 'Prueba',
            'branch' => 'hostinger',
            'environment' => 'testing',
        ]);
    }
}
