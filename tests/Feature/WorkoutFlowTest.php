<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_save_a_workout_session_scoped_to_their_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $response = $this->actingAs($user)->post(route('workouts.store'), [
            'routine' => 'Lunes',
            'notes' => 'Todo bien, buena energía.',
            'pushups' => [9, 8, 7, 6, 5],
            'exercises' => [
                'squat' => ['weight_kg' => 6.5, 'sets_completed' => 3, 'reps' => 15],
                'bridge' => ['weight_kg' => '', 'sets_completed' => 2],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('dashboard', ['tab' => 'hoy']));

        $this->assertDatabaseHas('workout_sessions', [
            'user_id' => $user->id,
            'routine' => 'Lunes',
            'notes' => 'Todo bien, buena energía.',
        ]);

        $this->assertDatabaseHas('workout_entries', [
            'exercise_key' => 'squat',
            'sets_completed' => 3,
            'reps' => json_encode([15]),
            'weight_kg' => 6.5,
        ]);

        $this->actingAs($user)->get('/dashboard?tab=historial')
            ->assertOk()
            ->assertSee('3 series')
            ->assertSee('reps 15')
            ->assertSee('6.5 kg');

        $this->assertDatabaseHas('workout_entries', [
            'exercise_key' => 'pushups',
            'exercise_name' => 'Flexiones (Día 1)',
        ]);

        // Another user's progress view must not show this session.
        $this->actingAs($other)->get('/dashboard?tab=historial')
            ->assertOk()
            ->assertSee('Todavía no hay sesiones guardadas.');
    }

    public function test_user_can_save_body_metrics_and_updates_current_weight(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('metrics.store'), [
            'weight_kg' => 68.4,
            'waist_cm' => 82,
        ])->assertRedirect(route('dashboard', ['tab' => 'historial']));

        $user->refresh();
        $this->assertEquals(68.4, (float) $user->weight_kg);

        $this->assertDatabaseHas('body_metrics', [
            'user_id' => $user->id,
            'weight_kg' => 68.4,
            'waist_cm' => 82,
        ]);
    }

    public function test_user_can_export_only_their_own_data_as_json(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $user->workoutSessions()->create(['routine' => 'Lunes', 'performed_at' => now(), 'notes' => 'Mía']);
        $other->workoutSessions()->create(['routine' => 'Viernes', 'performed_at' => now(), 'notes' => 'De otro']);

        $response = $this->actingAs($user)->get(route('workouts.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/json');
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));

        $data = $response->json();
        $this->assertCount(1, $data['sessions']);
        $this->assertSame('Mía', $data['sessions'][0]['notes']);
    }

    public function test_workout_routine_must_be_valid(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('workouts.store'), [
            'routine' => 'MartesInventado',
            'pushups' => [5, 5, 5, 5, 5],
        ])->assertSessionHasErrors(['routine']);
    }
}
