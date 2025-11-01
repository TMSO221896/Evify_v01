<!doctype html>
<html>
  <head>
    <meta charset="utf-8">
    <title>Nueva solicitud</title>
  </head>
  <body style="font-family: Arial, sans-serif; color: #333;">
    <h2>Nueva solicitud (#{{ $solicitudId }})</h2>
    <p>Has recibido una nueva solicitud para el servicio: <strong>{{ $servicio->nombre ?? 'Servicio' }}</strong></p>

    <h3>Detalles del evento</h3>
    <p>Fecha: {{ optional($evento)->fecha_evento ?? (isset($evento['fecha_evento']) ? $evento['fecha_evento'] : '') }}</p>
    <p>Hora: {{ optional($evento)->hora_evento ?? (isset($evento['hora_evento']) ? $evento['hora_evento'] : '') }}</p>
    <p>Dirección: {{ optional($evento)->direccion ?? (isset($evento['direccion']) ? $evento['direccion'] : '') }}</p>

    <h3>Acciones</h3>
    <p>
      <a href="{{ url('/proveedor/solicitudes/'.$solicitudId.'/accept') }}" style="display:inline-block;padding:10px 14px;background:#16a34a;color:#fff;border-radius:6px;text-decoration:none;margin-right:8px;">Aceptar solicitud</a>
      <a href="{{ url('/proveedor/solicitudes/'.$solicitudId.'/cancel') }}" style="display:inline-block;padding:10px 14px;background:#dc2626;color:#fff;border-radius:6px;text-decoration:none;margin-right:8px;">Cancelar solicitud</a>
      <a href="{{ url('/chat?solicitud='.$solicitudId) }}" style="display:inline-block;padding:10px 14px;background:#2563eb;color:#fff;border-radius:6px;text-decoration:none;">Ir al chat</a>
    </p>

    <hr>
    <p>Enviado desde Evify</p>
  </body>
</html>
