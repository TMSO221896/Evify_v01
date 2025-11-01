<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SolicitudCreadaProveedor extends Mailable
{
    use Queueable, SerializesModels;

    public $solicitudId;
    public $servicio;
    public $evento;
    public $anfitrion;

    /**
     * Create a new message instance.
     */
    public function __construct($solicitudId, $servicio, $evento, $anfitrion)
    {
        $this->solicitudId = $solicitudId;
        $this->servicio = $servicio;
        $this->evento = $evento;
        $this->anfitrion = $anfitrion;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $subject = "Nueva solicitud #{$this->solicitudId} para {$this->servicio->nombre}";
        return $this->subject($subject)
            ->view('emails.solicitud_proveedor')
            ->with([
                'solicitudId' => $this->solicitudId,
                'servicio' => $this->servicio,
                'evento' => $this->evento,
                'anfitrion' => $this->anfitrion,
            ]);
    }
}
