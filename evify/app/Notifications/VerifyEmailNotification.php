<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;

class VerifyEmailNotification extends Notification
{
    use Queueable;

    public function __construct()
    {
        //
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    protected function verificationUrl($notifiable)
    {
        $expiration = Carbon::now()->addMinutes(config('auth.verification.expire', 60));

        return URL::temporarySignedRoute(
            'verification.verify',
            $expiration,
            ['id' => $notifiable->id, 'hash' => sha1($notifiable->email)]
        );
    }

    public function toMail($notifiable)
    {
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
                    ->subject('Verifica tu dirección de correo')
                    ->greeting('Hola ' . ($notifiable->name ?? ''))
                    ->line('Gracias por registrarte. Por favor verifica tu correo electrónico antes de acceder a tu cuenta.')
                    ->action('Verificar correo', $url)
                    ->line('Si no te registraste, puedes ignorar este correo.');
    }
}
