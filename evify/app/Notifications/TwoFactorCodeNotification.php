<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class TwoFactorCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected readonly string $code,
        protected readonly Carbon $expiresAt
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = $this->expiresAt->diffInMinutes(now());

        return (new MailMessage)
            ->subject('Tu código de verificación en dos pasos')
            ->greeting('Hola ' . ($notifiable->name ?? ''))
            ->line('Recibimos una solicitud para activar la verificación en dos pasos de tu cuenta Evify.')
            ->line('Introduce el siguiente código de 6 dígitos:')
            ->line('**' . $this->code . '**')
            ->line('El código expira en ' . $minutes . ' minuto' . ($minutes === 1 ? '' : 's') . '.')
            ->line('Si no solicitaste este código, ignora este correo.');
    }
}
