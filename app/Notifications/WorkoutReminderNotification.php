<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkoutReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $reminderTitle,
        private readonly string $reminderBody,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->reminderTitle)
            ->greeting('¡Hola '.$notifiable->name.'!')
            ->line($this->reminderBody)
            ->action('Abrir Mi Entrenamiento', url('/dashboard'))
            ->line('Recibís este correo porque activaste los recordatorios por email en tu perfil. Podés desactivarlos cuando quieras desde Perfil → Notificaciones.');
    }
}
