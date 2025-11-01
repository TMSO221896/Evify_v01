<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SolicitudCreadaAnfitrion extends Mailable
{
    use Queueable, SerializesModels;

    public $solicitudId;
    public $servicio;
    public $evento;
    public $proveedor;

    public function __construct($solicitudId, $servicio, $evento, $proveedor)
    {
        $this->solicitudId = $solicitudId;
        $this->servicio = $servicio;
        $this->evento = $evento;
        $this->proveedor = $proveedor;
    }

    public function build()
    {
        $subject = "Tu solicitud #{$this->solicitudId} fue enviada";
        return $this->subject($subject)
            ->view('emails.solicitud_anfitrion')
            ->with([
                'solicitudId' => $this->solicitudId,
                'servicio' => $this->servicio,
                'evento' => $this->evento,
                'proveedor' => $this->proveedor,
            ]);
    }
}
