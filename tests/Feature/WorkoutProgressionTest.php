<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WorkoutProgression;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutProgressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggestions_start_from_the_program_baseline_without_history(): void
    {
        $user = User::factory()->create();

        $progression = app(WorkoutProgression::class)->forUser($user);

        $this->assertSame([9, 8, 7, 6, 5], $progression['pushups']['Lunes']);
        $this->assertSame(10, $progression['exercises']['squat']['reps']);
        $this->assertSame(3, $progression['exercises']['squat']['sets']);
        $this->assertNull($progression['exercises']['squat']['weight_kg']);
        $this->assertFalse($progression['exercises']['squat']['has_history']);
    }

    public function test_progression_averages_the_last_three_sessions_instead_of_dropping_to_the_lowest_day(): void
    {
        $user = User::factory()->create();

        $this->addSession($user, 'Lunes', now()->subDays(4), [
            'squat' => ['reps' => [20], 'weight_kg' => 10, 'sets_completed' => 3],
        ]);
        $this->addSession($user, 'Lunes', now()->subDays(3), [
            'squat' => ['reps' => [12], 'weight_kg' => 4, 'sets_completed' => 3],
        ]);
        $this->addSession($user, 'Lunes', now()->subDays(2), [
            'squat' => ['reps' => [12], 'weight_kg' => 4, 'sets_completed' => 3],
        ]);
        $this->addSession($user, 'Lunes', now()->subDay(), [
            'squat' => ['reps' => [8], 'weight_kg' => 4, 'sets_completed' => 3],
        ]);

        $squat = app(WorkoutProgression::class)->forUser($user)['exercises']['squat'];

        // Promedio (12 + 12 + 8) / 3 = 10.67 -> redondeo 11, no 8 ni 20.
        $this->assertSame(11, $squat['reps']);
        $this->assertEquals(4.0, $squat['weight_kg']);
        $this->assertTrue($squat['has_history']);
    }

    public function test_doing_the_same_reps_keeps_the_target_the_same(): void
    {
        $user = User::factory()->create();

        foreach ([1, 2, 3] as $i) {
            $this->addSession($user, 'Lunes', now()->subDays(10 - $i), [
                'squat' => ['reps' => [10], 'weight_kg' => 5, 'sets_completed' => 3],
            ]);
        }

        $squat = app(WorkoutProgression::class)->forUser($user)['exercises']['squat'];

        $this->assertSame(10, $squat['reps']);
        $this->assertEquals(5.0, $squat['weight_kg']);
    }

    public function test_target_rises_only_when_the_average_reaches_the_half_point(): void
    {
        $user = User::factory()->create();

        // Dos dias en 10 y uno en 11 -> promedio 10.33 -> todavia da 10.
        $this->addSession($user, 'Lunes', now()->subDays(4), [
            'squat' => ['reps' => [10], 'weight_kg' => 5, 'sets_completed' => 3],
        ]);
        $this->addSession($user, 'Lunes', now()->subDays(3), [
            'squat' => ['reps' => [10], 'weight_kg' => 5, 'sets_completed' => 3],
        ]);
        $this->addSession($user, 'Lunes', now()->subDays(2), [
            'squat' => ['reps' => [11], 'weight_kg' => 5, 'sets_completed' => 3],
        ]);

        $this->assertSame(10, app(WorkoutProgression::class)->forUser($user)['exercises']['squat']['reps']);

        // Otro dia en 11: 10, 11, 11 -> promedio 10.67 -> recien ahi sube a 11.
        $this->addSession($user, 'Lunes', now()->subDay(), [
            'squat' => ['reps' => [11], 'weight_kg' => 5, 'sets_completed' => 3],
        ]);

        $this->assertSame(11, app(WorkoutProgression::class)->forUser($user)['exercises']['squat']['reps']);

        // Sosteniendo 11, el objetivo se mantiene en 11 (no sube solo).
        $this->addSession($user, 'Lunes', now(), [
            'squat' => ['reps' => [11], 'weight_kg' => 5, 'sets_completed' => 3],
        ]);

        $squat = app(WorkoutProgression::class)->forUser($user)['exercises']['squat'];
        $this->assertSame(11, $squat['reps']);
        $this->assertEquals(5.0, $squat['weight_kg']);
    }

    public function test_weight_follows_the_averaged_logged_weight_without_dropping_to_a_bad_day(): void
    {
        $user = User::factory()->create();

        // Pesos 5, 5 y 4 -> promedio 4.67 -> redondeo al medio kilo 4.5.
        foreach ([5, 5, 4] as $i => $weight) {
            $this->addSession($user, 'Lunes', now()->subDays(10 - $i), [
                'squat' => ['reps' => [12], 'weight_kg' => $weight, 'sets_completed' => 3],
            ]);
        }

        $squat = app(WorkoutProgression::class)->forUser($user)['exercises']['squat'];
        $this->assertEquals(4.5, $squat['weight_kg']);

        // Un dia con 5, 5 y 6 -> promedio 5.33 -> redondeo al medio kilo 5.5.
        $user2 = User::factory()->create();
        foreach ([5, 5, 6] as $i => $weight) {
            $this->addSession($user2, 'Lunes', now()->subDays(10 - $i), [
                'squat' => ['reps' => [12], 'weight_kg' => $weight, 'sets_completed' => 3],
            ]);
        }

        $this->assertEquals(5.5, app(WorkoutProgression::class)->forUser($user2)['exercises']['squat']['weight_kg']);
    }

    public function test_pushups_progression_is_averaged_per_series_and_never_drops_below_the_plan(): void
    {
        $user = User::factory()->create();

        $this->addSession($user, 'Lunes', now()->subDays(3), [
            'pushups' => ['reps' => [10, 9, 8, 7, 6], 'sets_completed' => 5],
        ]);
        $this->addSession($user, 'Lunes', now()->subDays(2), [
            'pushups' => ['reps' => [10, 9, 8, 7, 6], 'sets_completed' => 5],
        ]);
        $this->addSession($user, 'Lunes', now()->subDay(), [
            'pushups' => ['reps' => [6, 6, 6, 6, 6], 'sets_completed' => 5],
        ]);

        $pushups = app(WorkoutProgression::class)->forUser($user)['pushups']['Lunes'];

        // Promedios 8.67, 8, 7.33, 6.67, 6 -> redondeo 9, 8, 7, 7, 6 (no cae a 6).
        $this->assertSame([9, 8, 7, 7, 6], $pushups);
    }

    public function test_other_users_history_does_not_affect_suggestions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        foreach ([1, 2, 3] as $i) {
            $this->addSession($other, 'Lunes', now()->subDays(5 - $i), [
                'squat' => ['reps' => [40], 'weight_kg' => 30, 'sets_completed' => 3],
            ]);
        }

        $squat = app(WorkoutProgression::class)->forUser($user)['exercises']['squat'];

        $this->assertSame(10, $squat['reps']);
        $this->assertNull($squat['weight_kg']);
        $this->assertFalse($squat['has_history']);
    }

    public function test_workout_form_prefills_the_averaged_target(): void
    {
        $user = User::factory()->create();

        // 12, 13 y 13 reps -> promedio 12.67 -> 13; 5, 5 y 6 kg -> 5.5.
        foreach ([12, 13, 13] as $i => $reps) {
            $this->addSession($user, 'Lunes', now()->subDays(5 - $i), [
                'squat' => ['reps' => [$reps], 'weight_kg' => [5, 5, 6][$i], 'sets_completed' => 3],
            ]);
        }

        $response = $this->actingAs($user)->get('/dashboard?tab=hoy');

        $response->assertOk();
        $response->assertSee('Objetivo sugerido');
        $response->assertSee('promedio 3 sesiones');

        $html = (string) $response->getContent();

        $this->assertMatchesRegularExpression(
            '/name="exercises\[squat\]\[reps\]"[^>]*value="13"/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/name="exercises\[squat\]\[weight_kg\]"[^>]*value="5\.5"/',
            $html
        );
    }

    /**
     * @param  array<string, array{reps?: list<int>|null, weight_kg?: float|null, sets_completed?: int}>  $entries
     */
    private function addSession(User $user, string $routine, CarbonInterface $date, array $entries): void
    {
        $session = $user->workoutSessions()->create([
            'routine' => $routine,
            'performed_at' => $date,
        ]);

        foreach ($entries as $key => $data) {
            $session->entries()->create([
                'exercise_key' => $key,
                'exercise_name' => $key,
                'sets_completed' => $data['sets_completed'] ?? 3,
                'reps' => $data['reps'] ?? null,
                'weight_kg' => $data['weight_kg'] ?? null,
                'rest_seconds' => 90,
            ]);
        }
    }
}
