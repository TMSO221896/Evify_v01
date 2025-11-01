<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ServiceStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $servicio;
    protected $nuevoEstado;

    /**
     * Create a new notification instance.
     */
    public function __construct($servicio, $nuevoEstado)
    {
        $this->servicio = $servicio;
        $this->nuevoEstado = $nuevoEstado;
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
        $servicioNombre = $this->servicio->nombre ?? 'Tu servicio';

        if ($this->nuevoEstado === 'en_revision') {
            return (new MailMessage)
                ->subject('Tu servicio está en revisión - Evify')
                ->greeting('Hola ' . $notifiable->name)
                ->line('Tu servicio "' . $servicioNombre . '" ha sido puesto en estado de revisión por nuestro equipo de administración.')
                ->line('Esto significa que estamos verificando que cumpla con nuestras políticas y estándares de calidad.')
                ->line('Te notificaremos cuando el proceso de revisión haya finalizado.')
                ->action('Ver mis servicios', url('/dashboard'))
                ->line('Gracias por tu paciencia.');
        } elseif ($this->nuevoEstado === 'activo') {
            return (new MailMessage)
                ->subject('Tu servicio ha sido aprobado - Evify')
                ->greeting('Hola ' . $notifiable->name)
                ->line('¡Buenas noticias! Tu servicio "' . $servicioNombre . '" ha sido aprobado y ahora está activo.')
                ->line('Los usuarios ya pueden encontrarlo y reservarlo en nuestra plataforma.')
                ->action('Ver mi servicio', url('/dashboard'))
                ->line('¡Gracias por formar parte de Evify!');
        } else {
            return (new MailMessage)
                ->subject('Estado de tu servicio actualizado - Evify')
                ->greeting('Hola ' . $notifiable->name)
                ->line('El estado de tu servicio "' . $servicioNombre . '" ha sido actualizado a: ' . $this->nuevoEstado)
                ->action('Ver mis servicios', url('/dashboard'))
                ->line('Gracias por usar Evify.');
        }
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray($notifiable): array
    {
        return [
            'servicio_id' => $this->servicio->id_servicio ?? null,
            'servicio_nombre' => $this->servicio->nombre ?? null,
            'nuevo_estado' => $this->nuevoEstado,
        ];
    }
}
