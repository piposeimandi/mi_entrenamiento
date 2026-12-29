<?php

namespace Tests\Feature;

use App\Models\NotificationSchedule;
use App\Models\User;
use App\Notifications\WorkoutReminderNotification;
use App\Services\PushNotificationService;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Mockery;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_toggle_notification_preferences(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('notifications.update'), [
            'push_enabled' => '1',
            'email_enabled' => '1',
        ])->assertRedirect(route('dashboard', ['tab' => 'perfil']));

        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $user->id,
            'push_enabled' => true,
            'email_enabled' => true,
        ]);

        $this->actingAs($user)->patch(route('notifications.update'), [])->assertRedirect(route('dashboard', ['tab' => 'perfil']));
        $this->assertFalse((bool) $user->fresh()->notificationPreference->push_enabled);
    }

    public function test_user_can_add_and_delete_own_schedules_but_not_others(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post(route('notifications.schedules.store'), [
            'day_of_week' => 1,
            'time_local' => '07:30',
        ])->assertRedirect(route('dashboard', ['tab' => 'perfil']));

        $schedule = NotificationSchedule::where('user_id', $user->id)->first();
        $this->assertNotNull($schedule);
        $this->assertSame(1, (int) $schedule->day_of_week);

        // Cannot delete someone else's schedule.
        $this->actingAs($other)
            ->delete(route('notifications.schedules.destroy', $schedule))
            ->assertForbidden();

        $this->assertDatabaseHas('notification_schedules', ['id' => $schedule->id]);

        // Can delete their own schedule.
        $this->actingAs($user)
            ->delete(route('notifications.schedules.destroy', $schedule))
            ->assertRedirect();

        $this->assertDatabaseMissing('notification_schedules', ['id' => $schedule->id]);
    }

    public function test_push_subscription_endpoints_store_and_remove_device(): void
    {
        $user = User::factory()->create();

        $payload = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123',
            'keys' => ['p256dh' => 'pkey', 'auth' => 'atoken'],
        ];

        $this->actingAs($user)->postJson(route('push.subscriptions.store'), $payload)
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', $payload['endpoint']),
            'is_active' => true,
        ]);

        $this->actingAs($user)->deleteJson(route('push.subscriptions.destroy'), [
            'endpoint' => $payload['endpoint'],
        ])->assertOk();

        $this->assertDatabaseMissing('push_subscriptions', [
            'endpoint_hash' => hash('sha256', $payload['endpoint']),
        ]);
    }

    public function test_scheduled_push_respects_user_preference_and_timezone(): void
    {
        $enabledUser = User::factory()->create([
            'timezone' => 'America/Argentina/Buenos_Aires',
            'email_verified_at' => now(),
        ]);
        $enabledUser->notificationPreference()->create(['push_enabled' => true, 'email_enabled' => false]);

        $disabledUser = User::factory()->create(['timezone' => 'America/Argentina/Buenos_Aires']);
        $disabledUser->notificationPreference()->create(['push_enabled' => false, 'email_enabled' => false]);

        $now = Carbon::now('America/Argentina/Buenos_Aires')->setTime(8, 0, 0);

        foreach ([$enabledUser, $disabledUser] as $u) {
            NotificationSchedule::create([
                'user_id' => $u->id,
                'day_of_week' => $now->dayOfWeek,
                'time_local' => '08:00',
                'kind' => 'workout_reminder',
                'is_active' => true,
            ]);
        }

        // Freeze now to 08:00 local so command matches the schedules.
        Carbon::setTestNow($now);

        Settings::set('push', 'enabled', true);
        Settings::set('push', 'vapid_public_key', 'dummy-public');
        Settings::set('push', 'vapid_private_key', 'dummy-private');

        $mock = Mockery::mock(PushNotificationService::class);
        $mock->shouldReceive('isPlatformEnabled')->andReturn(true);
        // Only the user with push_enabled = true should receive the push, only once.
        $mock->shouldReceive('sendToUser')->once()->withArgs(fn (User $user): bool => $user->id === $enabledUser->id)->andReturn(1);

        $this->app->instance(PushNotificationService::class, $mock);

        $this->artisan('push:send-scheduled')->assertSuccessful();

        // Running again in the same minute must not duplicate notifications.
        $this->artisan('push:send-scheduled')->assertSuccessful();

        Carbon::setTestNow();
    }

    public function test_scheduled_email_respects_email_opt_in_and_works_even_when_push_is_disabled(): void
    {
        Notification::fake();

        $emailUser = User::factory()->create(['timezone' => 'America/Argentina/Buenos_Aires']);
        $emailUser->notificationPreference()->create(['push_enabled' => false, 'email_enabled' => true]);

        $optOutUser = User::factory()->create(['timezone' => 'America/Argentina/Buenos_Aires']);
        $optOutUser->notificationPreference()->create(['push_enabled' => false, 'email_enabled' => false]);

        $now = Carbon::now('America/Argentina/Buenos_Aires')->setTime(9, 15, 0);

        foreach ([$emailUser, $optOutUser] as $u) {
            NotificationSchedule::create([
                'user_id' => $u->id,
                'day_of_week' => $now->dayOfWeek,
                'time_local' => '09:15',
                'kind' => 'workout_reminder',
                'is_active' => true,
            ]);
        }

        Carbon::setTestNow($now);
        Settings::set('push', 'enabled', false); // Push disabled at platform level must not block emails.

        $this->artisan('push:send-scheduled')->assertSuccessful();
        $this->artisan('push:send-scheduled')->assertSuccessful(); // Dedupe within same minute.

        Notification::assertSentToTimes(
            $emailUser,
            WorkoutReminderNotification::class,
            1
        );
        Notification::assertNotSentTo(
            $optOutUser,
            WorkoutReminderNotification::class
        );

        Carbon::setTestNow();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Mockery::close();
        parent::tearDown();
    }
}
