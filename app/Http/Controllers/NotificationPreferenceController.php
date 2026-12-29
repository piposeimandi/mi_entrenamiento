<?php

namespace App\Http\Controllers;

use App\Models\NotificationSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationPreferenceController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'push_enabled' => ['nullable', 'boolean'],
            'email_enabled' => ['nullable', 'boolean'],
        ]);

        $request->user()->notificationPreference()->updateOrCreate([], [
            'push_enabled' => (bool) ($validated['push_enabled'] ?? false),
            'email_enabled' => (bool) ($validated['email_enabled'] ?? false),
        ]);

        return redirect()
            ->route('dashboard', ['tab' => 'perfil'])
            ->with('success', 'Preferencias de notificación actualizadas.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'time_local' => ['required', 'date_format:H:i'],
        ]);

        $count = $request->user()->notificationSchedules()->count();
        if ($count >= 20) {
            return redirect()
                ->route('dashboard', ['tab' => 'perfil'])
                ->with('error', 'Ya tenés el máximo de horarios programados.');
        }

        $request->user()->notificationSchedules()->create([
            'day_of_week' => $validated['day_of_week'],
            'time_local' => $validated['time_local'],
            'kind' => 'workout_reminder',
            'is_active' => true,
        ]);

        return redirect()
            ->route('dashboard', ['tab' => 'perfil'])
            ->with('success', 'Recordatorio agregado.');
    }

    public function destroySchedule(Request $request, NotificationSchedule $schedule): RedirectResponse
    {
        abort_unless((int) $schedule->user_id === (int) $request->user()->id, 403);

        $schedule->delete();

        return redirect()
            ->route('dashboard', ['tab' => 'perfil'])
            ->with('success', 'Recordatorio eliminado.');
    }
}
