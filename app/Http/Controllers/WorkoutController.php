<?php

namespace App\Http\Controllers;

use App\Services\PushNotificationService;
use App\Services\WorkoutProgression;
use App\Support\TrainingProgram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkoutController extends Controller
{
    public function index(Request $request, PushNotificationService $push, WorkoutProgression $progression): View
    {
        $user = $request->user();

        $sessions = $user->workoutSessions()
            ->with('entries')
            ->latest('performed_at')
            ->latest('id')
            ->take(50)
            ->get();

        $metrics = $user->bodyMetrics()
            ->latest('measured_at')
            ->latest('id')
            ->take(30)
            ->get();

        $prefs = $user->notificationPreference()->firstOrCreate([], [
            'push_enabled' => false,
            'email_enabled' => false,
        ]);

        $schedules = $user->notificationSchedules()
            ->orderBy('day_of_week')
            ->orderBy('time_local')
            ->get();

        return view('training.index', [
            'user' => $user,
            'sessions' => $sessions,
            'metrics' => $metrics,
            'prefs' => $prefs,
            'schedules' => $schedules,
            'exercises' => TrainingProgram::exercises(),
            'routines' => TrainingProgram::routines(),
            'pushupPlan' => TrainingProgram::pushupPlan(),
            'dayLabels' => TrainingProgram::dayLabels(),
            'libraryKeys' => TrainingProgram::libraryKeys(),
            'pushPublicKey' => $push->publicKey(),
            'pushPlatformEnabled' => $push->isPlatformEnabled(),
            'progression' => $progression->forUser($user),
            'activeTab' => in_array($request->query('tab'), ['hoy', 'biblioteca', 'historial', 'perfil'], true)
                ? $request->query('tab')
                : 'hoy',
        ]);
    }

    public function export(Request $request): JsonResponse
    {
        $user = $request->user();

        $sessions = $user->workoutSessions()
            ->with('entries')
            ->latest('performed_at')
            ->get()
            ->map(fn ($s): array => [
                'date' => $s->performed_at->format('d/m/Y H:i'),
                'routine' => $s->routine,
                'items' => $s->entries->map(fn ($item): array => [
                    'name' => $item->exercise_name,
                    'sets' => (string) $item->sets_completed,
                    'reps' => $item->reps,
                    'weight' => $item->weight_kg !== null ? (string) (float) $item->weight_kg : '',
                    'rest_seconds' => $item->rest_seconds,
                ])->all(),
                'notes' => (string) ($s->notes ?? ''),
            ])->all();

        $measures = $user->bodyMetrics()
            ->latest('measured_at')
            ->get()
            ->map(fn ($m): array => [
                'date' => $m->measured_at->format('d/m/Y'),
                'weight' => $m->weight_kg !== null ? (string) (float) $m->weight_kg : '',
                'waist' => $m->waist_cm !== null ? (string) (float) $m->waist_cm : '',
            ])->all();

        return response()->json([
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'sessions' => $sessions,
            'measures' => $measures,
        ], 200, [
            'Content-Disposition' => 'attachment; filename="mi-entrenamiento-datos.json"',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'routine' => ['required', Rule::in(TrainingProgram::routineDays())],
            'notes' => ['nullable', 'string', 'max:2000'],
            'pushups' => ['required', 'array', 'size:5'],
            'pushups.*' => ['nullable', 'integer', 'min:0', 'max:100'],
            'exercises' => ['array'],
            'exercises.*.weight_kg' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'exercises.*.sets_completed' => ['nullable', 'integer', 'min:0', 'max:20'],
            'exercises.*.reps' => ['nullable', 'integer', 'min:0', 'max:200'],
        ]);

        $routine = $validated['routine'];
        $plan = TrainingProgram::pushupPlan()[$routine];
        $exerciseCatalog = TrainingProgram::exercises();
        $submittedExercises = $validated['exercises'] ?? [];

        DB::transaction(function () use ($request, $routine, $validated, $plan, $exerciseCatalog, $submittedExercises): void {
            $session = $request->user()->workoutSessions()->create([
                'routine' => $routine,
                'performed_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $pushupReps = array_map(fn ($value): int => (int) ($value ?? 0), array_values($validated['pushups']));

            $session->entries()->create([
                'exercise_key' => 'pushups',
                'exercise_name' => 'Flexiones ('.$plan['label'].')',
                'sets_completed' => count(array_filter($pushupReps, fn (int $r): bool => $r > 0)),
                'reps' => $pushupReps,
                'rest_seconds' => $plan['rest_seconds'],
            ]);

            foreach (TrainingProgram::routines()[$routine] as $key) {
                $exercise = $exerciseCatalog[$key];
                $input = $submittedExercises[$key] ?? [];
                $sets = isset($input['sets_completed']) && $input['sets_completed'] !== '' ? (int) $input['sets_completed'] : 0;

                $reps = isset($input['reps']) && $input['reps'] !== '' ? [(int) $input['reps']] : null;

                $session->entries()->create([
                    'exercise_key' => $key,
                    'exercise_name' => $exercise['name'],
                    'sets_completed' => $sets,
                    'reps' => $reps,
                    'weight_kg' => isset($input['weight_kg']) && $input['weight_kg'] !== '' ? $input['weight_kg'] : null,
                    'rest_seconds' => $exercise['rest'],
                ]);
            }
        });

        return redirect()
            ->route('dashboard', ['tab' => 'hoy'])
            ->with('success', '¡Entrenamiento guardado! Tus datos ya están en tu cuenta.');
    }
}
