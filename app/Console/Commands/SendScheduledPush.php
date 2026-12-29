<?php

namespace App\Console\Commands;

use App\Models\NotificationSchedule;
use App\Notifications\WorkoutReminderNotification;
use App\Services\PushNotificationService;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendScheduledPush extends Command
{
    protected $signature = 'push:send-scheduled';

    protected $description = 'Envía los recordatorios programados (push y/o correo) según el horario local y las preferencias de cada usuario.';

    public function handle(PushNotificationService $push): int
    {
        $pushPlatformReady = $push->isPlatformEnabled();

        $pushSentTotal = 0;
        $emailSentTotal = 0;
        $checkedTotal = 0;

        NotificationSchedule::query()
            ->where('is_active', true)
            ->with(['user.notificationPreference'])
            ->chunkById(100, function ($schedules) use ($push, $pushPlatformReady, &$pushSentTotal, &$emailSentTotal, &$checkedTotal): void {
                foreach ($schedules as $schedule) {
                    $user = $schedule->user;

                    if (! $user) {
                        continue;
                    }

                    $checkedTotal++;
                    $timezone = $user->timezone ?: config('app.timezone');
                    $now = Carbon::now($timezone);
                    $currentMinute = $now->format('Y-m-d H:i');

                    $sameDay = (int) $now->dayOfWeek === (int) $schedule->day_of_week;
                    $sameMinute = $now->format('H:i') === Carbon::parse((string) $schedule->time_local)->format('H:i');

                    if (! $sameDay || ! $sameMinute) {
                        continue;
                    }

                    $prefs = $user->notificationPreference;

                    // Push channel: requires platform switch + VAPID keys AND user opt-in.
                    if ($pushPlatformReady && ($prefs?->push_enabled ?? false)) {
                        $alreadySentPush = $schedule->last_sent_at
                            && $schedule->last_sent_at->setTimezone($timezone)->format('Y-m-d H:i') === $currentMinute;

                        if (! $alreadySentPush) {
                            $title = (string) Settings::get('app', 'default_notification_title', '¡Hora de entrenar!');
                            $body = (string) Settings::get('app', 'default_notification_body', 'Tenés una rutina programada. ¡Dale!');

                            $pushSentTotal += $push->sendToUser($user, $title, $body, url('/dashboard'), force: true);
                            $schedule->forceFill(['last_sent_at' => now()])->save();
                        }
                    }

                    // Email channel: independent of push, only requires user email opt-in.
                    if ($prefs?->email_enabled ?? false) {
                        $alreadySentEmail = $schedule->last_email_sent_at
                            && $schedule->last_email_sent_at->setTimezone($timezone)->format('Y-m-d H:i') === $currentMinute;

                        if (! $alreadySentEmail) {
                            $title = (string) Settings::get('app', 'default_notification_title', '¡Hora de entrenar!');
                            $body = (string) Settings::get('app', 'default_notification_body', 'Tenés una rutina programada para hoy. ¡Dale que podés!');

                            try {
                                Notification::send($user, new WorkoutReminderNotification($title, $body));
                                $emailSentTotal++;
                            } catch (\Throwable $e) {
                                \Log::error('Scheduled reminder email failed for user '.$user->id.': '.$e->getMessage());
                            }

                            $schedule->forceFill(['last_email_sent_at' => now()])->save();
                        }
                    }
                }
            });

        $this->info("Programaciones evaluadas: {$checkedTotal}. Push enviados: {$pushSentTotal}. Correos enviados: {$emailSentTotal}.");

        return self::SUCCESS;
    }
}
