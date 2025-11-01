<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserSuspendedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $estado;

    /**
     * Create a new notification instance.
     */
    public function __construct($estado)
    {
        $this->estado = $estado;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        if ($this->estado === 'suspendido') {
            return (new MailMessage)
                ->subject('Tu cuenta ha sido suspendida - Evify')
                ->greeting('Hola ' . $notifiable->name)
                ->line('Lamentamos informarte que tu cuenta en Evify ha sido suspendida.')
                ->line('Durante el periodo de suspensión, no podrás acceder a tu panel de control ni realizar acciones en la plataforma.')
                ->line('Si crees que esto es un error, por favor contacta con nuestro equipo de soporte.')
                ->action('Ir a Evify', url('/'))
                ->line('Gracias por tu comprensión.');
        } else {
            return (new MailMessage)
                ->subject('Tu cuenta ha sido reactivada - Evify')
                ->greeting('Hola ' . $notifiable->name)
                ->line('¡Buenas noticias! Tu cuenta en Evify ha sido reactivada.')
                ->line('Ya puedes acceder nuevamente a tu panel de control y utilizar todas las funcionalidades de la plataforma.')
                ->action('Acceder a mi panel', url('/dashboard'))
                ->line('¡Bienvenido de nuevo!');
        }
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray($notifiable): array
    {
        return [
            'estado' => $this->estado,
            'mensaje' => $this->estado === 'suspendido' 
                ? 'Tu cuenta ha sido suspendida' 
                : 'Tu cuenta ha sido reactivada'
        ];
    }
}
