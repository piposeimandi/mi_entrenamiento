<?php

namespace App\Services;

use App\Models\User;
use App\Models\WorkoutSession;
use App\Support\TrainingProgram;
use Illuminate\Support\Collection;

class WorkoutProgression
{
    public const WINDOW = 3;

    /**
     * Calcula los objetivos sugeridos para el usuario a partir del promedio de
     * sus ultimas sesiones, redondeado al valor mas cercano (medio punto hacia
     * arriba). Si hace siempre lo mismo, el objetivo se mantiene; recien sube
     * cuando el promedio alcanza el siguiente medio punto (ej. 10.5 -> 11). Un
     * dia flojo no tira el objetivo al piso.
     *
     * @return array{
     *     pushups: array<string, list<int>>,
     *     exercises: array<string, array{
     *         reps: int,
     *         weight_kg: float|null,
     *         sets: int,
     *         program_min: int,
     *         program_max: int,
     *         has_history: bool,
     *         average_reps: float|null
     *     }>
     * }
     */
    public function forUser(User $user): array
    {
        $sessions = $user->workoutSessions()
            ->with('entries')
            ->latest('performed_at')
            ->latest('id')
            ->take(90)
            ->get()
            ->groupBy('routine');

        $exerciseCatalog = TrainingProgram::exercises();
        $routines = TrainingProgram::routines();
        $pushupPlan = TrainingProgram::pushupPlan();

        $pushups = [];
        $exercises = [];

        foreach ($routines as $day => $keys) {
            /** @var Collection<int, WorkoutSession> $daySessions */
            $daySessions = $sessions->get($day, collect());

            $baselinePushups = array_map('intval', $pushupPlan[$day]['reps']);
            $pushups[$day] = $this->pushupTargets(
                $baselinePushups,
                $this->pushupHistory($daySessions)
            );

            foreach ($keys as $key) {
                $program = $exerciseCatalog[$key];
                [$programMin, $programMax] = $this->parseRepRange((string) $program['reps']);

                $repsHistory = [];
                $weightHistory = [];

                foreach ($daySessions as $session) {
                    $entry = $session->entries->firstWhere('exercise_key', $key);

                    if (! $entry || (int) $entry->sets_completed <= 0) {
                        continue;
                    }

                    $reps = $this->entryReps($entry->reps);

                    if ($reps !== null) {
                        $repsHistory[] = $reps;
                    }

                    if ($entry->weight_kg !== null) {
                        $weightHistory[] = (float) $entry->weight_kg;
                    }
                }

                $repsHistory = array_slice($repsHistory, 0, self::WINDOW);
                $weightHistory = array_slice($weightHistory, 0, self::WINDOW);

                $averageReps = $repsHistory !== []
                    ? array_sum($repsHistory) / count($repsHistory)
                    : null;

                $targetReps = $averageReps !== null
                    ? max($programMin, min(200, (int) round($averageReps)))
                    : $programMin;

                $targetWeight = null;

                if ($weightHistory !== []) {
                    $averageWeight = array_sum($weightHistory) / count($weightHistory);
                    // Redondeo al medio kilo mas cercano: 5,5,6 -> 5.5; 5,5,4 -> 4.5.
                    $targetWeight = round($averageWeight * 2) / 2;

                    if ($targetWeight <= 0) {
                        $targetWeight = null;
                    }
                }

                $exercises[$key] = [
                    'reps' => $targetReps,
                    'weight_kg' => $targetWeight,
                    'sets' => (int) $program['sets'],
                    'program_min' => $programMin,
                    'program_max' => $programMax,
                    'has_history' => $averageReps !== null,
                    'average_reps' => $averageReps,
                ];
            }
        }

        return [
            'pushups' => $pushups,
            'exercises' => $exercises,
        ];
    }

    /**
     * @param  Collection<int, WorkoutSession>  $sessions
     * @return list<list<int>>
     */
    private function pushupHistory(Collection $sessions): array
    {
        $history = [];

        foreach ($sessions as $session) {
            $entry = $session->entries->firstWhere('exercise_key', 'pushups');

            if (! $entry || ! is_array($entry->reps)) {
                continue;
            }

            $history[] = array_map('intval', array_values($entry->reps));

            if (count($history) >= self::WINDOW) {
                break;
            }
        }

        return $history;
    }

    /**
     * @param  list<int>  $baseline
     * @param  list<list<int>>  $history
     * @return list<int>
     */
    private function pushupTargets(array $baseline, array $history): array
    {
        if ($history === []) {
            return $baseline;
        }

        $targets = [];

        foreach ($baseline as $index => $baseReps) {
            $values = [];

            foreach ($history as $reps) {
                if (array_key_exists($index, $reps)) {
                    $values[] = (int) $reps[$index];
                }
            }

            if ($values === []) {
                $targets[] = $baseReps;

                continue;
            }

            $average = array_sum($values) / count($values);
            $targets[] = min(100, max($baseReps, (int) round($average)));
        }

        return $targets;
    }

    private function entryReps(mixed $reps): ?float
    {
        if (is_array($reps)) {
            $values = array_values(array_filter(
                $reps,
                fn ($value): bool => is_numeric($value)
            ));

            if ($values === []) {
                return null;
            }

            return array_sum(array_map('floatval', $values)) / count($values);
        }

        return is_numeric($reps) ? (float) $reps : null;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseRepRange(string $range): array
    {
        preg_match_all('/\d+/', $range, $matches);

        $numbers = array_map('intval', $matches[0] ?? []);

        if ($numbers === []) {
            return [8, 12];
        }

        return [min($numbers), max($numbers)];
    }
}
