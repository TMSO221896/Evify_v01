<!doctype html>
<html>
  <head>
    <meta charset="utf-8">
    <title>Solicitud enviada</title>
  </head>
  <body style="font-family: Arial, sans-serif; color: #333;">
    <h2>Tu solicitud (#{{ $solicitudId }}) fue enviada</h2>
    <p>Hemos enviado tu solicitud al proveedor para el servicio: <strong>{{ $servicio->nombre ?? 'Servicio' }}</strong></p>

    <h3>Detalles del evento</h3>
    <p>Fecha: {{ optional($evento)->fecha_evento ?? (isset($evento['fecha_evento']) ? $evento['fecha_evento'] : '') }}</p>
    <p>Hora: {{ optional($evento)->hora_evento ?? (isset($evento['hora_evento']) ? $evento['hora_evento'] : '') }}</p>
    <p>Dirección: {{ optional($evento)->direccion ?? (isset($evento['direccion']) ? $evento['direccion'] : '') }}</p>

    <h3>Contacto</h3>
    <p>Si quieres hablar con el proveedor directamente, usa el botón de chat:</p>
  <p><a href="{{ url('/dashboard/anfitrion?open=mensajes&solicitud='.$solicitudId) }}" style="display:inline-block;padding:10px 14px;background:#2563eb;color:#fff;border-radius:6px;text-decoration:none;">Ir a mensajes</a></p>

    <hr>
    <p>Enviado desde Evify</p>
  </body>
</html>
