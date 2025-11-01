<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ServiceDeletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $servicioNombre;
    protected $motivo;

    /**
     * Create a new notification instance.
     */
    public function __construct($servicioNombre, $motivo = null)
    {
        $this->servicioNombre = $servicioNombre;
        $this->motivo = $motivo;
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
        $message = (new MailMessage)
            ->subject('Tu servicio ha sido eliminado - Evify')
            ->greeting('Hola ' . $notifiable->name)
            ->line('Lamentamos informarte que tu servicio "' . $this->servicioNombre . '" ha sido eliminado de nuestra plataforma.');

        if ($this->motivo) {
            $message->line('Motivo: ' . $this->motivo);
        }

        return $message
            ->line('Si crees que esto es un error o deseas más información, por favor contacta con nuestro equipo de soporte.')
            ->action('Ir a mi panel', url('/dashboard'))
            ->line('Gracias por tu comprensión.');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray($notifiable): array
    {
        return [
            'servicio_nombre' => $this->servicioNombre,
            'motivo' => $this->motivo,
        ];
    }
}
