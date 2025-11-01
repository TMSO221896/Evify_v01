<!-- Modal Cotizar Servicio -->
<div id="cotizacion-modal" class="fixed inset-0 z-50 flex items-center justify-center hidden">
  <div class="absolute inset-0 bg-black/30 backdrop-blur-sm" data-modal-close aria-hidden="true"></div>
  <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6 relative z-10">
    <style>
      /* Mobile: full-screen cotizacion modal and scrollable content */
      @media (max-width: 1024px) {
        #cotizacion-modal > .bg-white.rounded-xl {
          width: 100vw !important;
          max-width: 100vw !important;
          height: 100vh !important;
          max-height: 100vh !important;
          border-radius: 0 !important;
        }
        #cotizacion-modal > .bg-white.rounded-xl { padding-bottom: 84px !important; box-sizing: border-box; }
        #cotizacion-modal .p-4 { padding: 1rem !important; }
        #cotizacion-modal .mb-4 { max-height: calc(100vh - 140px); overflow:auto; -webkit-overflow-scrolling: touch; }
        #cotizacion-modal input[type='number'] { min-height: 44px; padding: 0.5rem; }
      }
    </style>
    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-semibold">Cotizar Servicio</h2>
      <button type="button" class="text-gray-400 hover:text-gray-600" onclick="closeCotizacionModal()">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>
    <!-- Evento seleccionado -->
    <div class="bg-blue-50 rounded-lg p-4 mb-4">
      <div class="font-semibold text-blue-900 mb-1">Evento seleccionado</div>
      <div class="text-sm text-blue-900"><span class="font-bold">Nombre:</span> <span id="cotiz-evento-nombre"></span></div>
      <div class="text-sm text-blue-900"><span class="font-bold">Fecha:</span> <span id="cotiz-evento-fecha"></span></div>
      <div class="text-sm text-blue-900"><span class="font-bold">Hora:</span> <span id="cotiz-evento-hora"></span></div>
      <div class="text-sm text-blue-900"><span class="font-bold">Dirección:</span> <span id="cotiz-evento-direccion"></span></div>
    </div>
    <!-- Servicio a cotizar -->
    <div class="bg-gray-50 rounded-lg p-4 mb-4">
      <div class="font-semibold text-gray-800 mb-1">Servicio a cotizar</div>
      <div class="text-sm"><span class="font-bold">Servicio:</span> <span id="cotiz-servicio-nombre"></span></div>
      <div class="text-sm"><span class="font-bold">Categoría:</span> <span id="cotiz-servicio-categoria"></span></div>
      <div class="text-sm"><span class="font-bold">Precio base:</span> <span id="cotiz-servicio-precio"></span></div>
    </div>
    <!-- Mensaje de estado dinámico (se actualizará vía JS) -->
    <div id="cotiz-status-message" class="mb-4 hidden">
      <!-- content injected by JS -->
    </div>
    <!-- Calculadora de precio -->
    <div class="mb-4">
      <div class="font-semibold text-gray-800 mb-2">Calculadora de precio</div>
      <div class="flex items-center gap-2 mb-2">
        <label id="cotiz-units-label" for="cotiz-invitados" class="text-sm">Número de invitados</label>
        <button type="button" class="px-2 py-1 rounded border bg-gray-100" onclick="cotizUnits(-1)">-</button>
        <input type="number" id="cotiz-invitados" class="w-16 border rounded px-2 py-1 text-center" min="1" value="3">
        <button type="button" class="px-2 py-1 rounded border bg-gray-100" onclick="cotizUnits(1)">+</button>
        <span id="cotiz-units-unit" class="text-sm">invitados</span>
      </div>
      <div class="text-sm text-gray-700">Precio base: <span id="cotiz-precio-base"></span></div>
      <div class="text-sm text-gray-700">Tarifa (5%): <span id="cotiz-precio-fee"></span></div>
      <div class="text-sm text-gray-700">Total: <span id="cotiz-precio-total"></span></div>
    </div>
    <!-- Botón enviar cotización -->
    <div class="flex justify-end gap-2 mt-4">
      <button type="button" class="px-4 py-2 rounded-lg border text-gray-600 bg-gray-50 border-gray-200" onclick="backToEventoModal()">Atrás</button>
      <button type="button" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold" onclick="enviarCotizacion()">Enviar solicitud</button>
    </div>
  </div>
</div>
    <script>
function closeCotizacionModal() {
  document.getElementById('cotizacion-modal').classList.add('hidden');
}
function cotizUnits(delta) {
  const input = document.getElementById('cotiz-invitados');
  if (!input) return;
  let val = parseInt(input.value) || 0;
  const min = parseInt(input.min) || 1;
  const max = (input.max !== '') ? parseInt(input.max) : null;
  val = val + delta;
  if (val < min) val = min;
  if (max !== null && !isNaN(max)) val = Math.min(max, val);
  input.value = val;
  actualizarCotizTotal();
}
function actualizarCotizTotal() {
  const baseText = document.getElementById('cotiz-precio-base').textContent || '0';
  const base = parseFloat(String(baseText).replace(/[^0-9.\-]/g, '')) || 0;
  const unidades = parseInt(document.getElementById('cotiz-invitados').value) || 1;
  const subtotal = base * unidades;
  const fee = subtotal * 0.05; // 5% fee
  const total = subtotal + fee;
  // show fee and total with dollar sign
  const feeEl = document.getElementById('cotiz-precio-fee'); if (feeEl) feeEl.textContent = '$' + fee.toFixed(2);
  document.getElementById('cotiz-precio-total').textContent = '$' + total.toFixed(2);
}
function mostrarCotizacionModal(evento, servicio) {
  // evento: {nombre, fecha, hora, direccion}
  // servicio: may contain tipo_cotizacion, invitados_min/invitados_max or duracion_min_horas/duracion_max_horas
  document.getElementById('cotiz-evento-nombre').textContent = evento.nombre || '';
  document.getElementById('cotiz-evento-fecha').textContent = evento.fecha || '';
  document.getElementById('cotiz-evento-hora').textContent = evento.hora || '';
  document.getElementById('cotiz-evento-direccion').textContent = evento.direccion || '';
  document.getElementById('cotiz-servicio-nombre').textContent = servicio.nombre || '';
  document.getElementById('cotiz-servicio-categoria').textContent = servicio.categoria || '';
  const base = parseFloat(servicio.precio) || 0;
  document.getElementById('cotiz-precio-base').textContent = '$' + base.toFixed(2);

  const tipo = servicio.tipo_cotizacion || 'por_invitados';
  const input = document.getElementById('cotiz-invitados');
  const label = document.getElementById('cotiz-units-label');
  const unitSpan = document.getElementById('cotiz-units-unit');

  if (tipo === 'por_horas') {
  document.getElementById('cotiz-servicio-precio').textContent = '$' + base.toFixed(2) + ' por hora';
    if (label) label.textContent = 'Horas';
    if (unitSpan) unitSpan.textContent = 'horas';
    if (input) {
      input.min = servicio.duracion_min_horas || 1;
      input.max = servicio.duracion_max_horas || 24;
      input.value = servicio.duracion_min_horas || 1;
    }
  } else {
  document.getElementById('cotiz-servicio-precio').textContent = '$' + base.toFixed(2) + ' por invitado';
    if (label) label.textContent = 'Número de invitados';
    if (unitSpan) unitSpan.textContent = 'invitados';
    if (input) {
      input.min = servicio.invitados_min || 1;
      input.max = servicio.invitados_max || '';
      input.value = servicio.invitados_min || 1;
    }
  }

  // After showing basic info, determine availability and coverage
  actualizarCotizTotal();
  // store references for enviarCotizacion
  window._cotiz_evento_obj = evento;
  window._cotiz_servicio_obj = servicio;

  // helper: convert displayed fecha to yyyy-mm-dd (accepts yyyy-mm-dd or dd/mm/yyyy)
  function normalizeDate(fecha){
    if (!fecha) return null;
    if (/^\d{4}-\d{2}-\d{2}$/.test(fecha)) return fecha;
    if (/^\d{2}\/\d{2}\/\d{4}$/.test(fecha)){
      const parts = fecha.split('/'); return `${parts[2]}-${parts[1]}-${parts[0]}`;
    }
    return fecha;
  }

  // haversine distance in km
  function haversineKm(lat1, lon1, lat2, lon2){
    const toRad = v => v * Math.PI / 180;
    const R = 6371;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c;
  }

  async function evaluateAndRenderStatus(){
    const statusEl = document.getElementById('cotiz-status-message');
    statusEl.className = 'mb-4';
    statusEl.innerHTML = '<div class="text-sm text-gray-500">Determinando disponibilidad y cobertura...</div>';

    const dateNorm = normalizeDate(evento.fecha || document.getElementById('cotiz-evento-fecha').textContent || '');
    // determine availability by calling availability endpoint for the servicio
    let availabilityStatus = null;
    try{
      const svcId = servicio.id || servicio.id_servicio || servicio.id_servicio || servicio.id || null;
      if (svcId && dateNorm){
        const res = await fetch(`/servicios/${svcId}/availability?start=${dateNorm}&end=${dateNorm}`);
        if (res.ok){
          const json = await res.json();
          const avail = json.availability || {};
          if (avail[dateNorm]) availabilityStatus = avail[dateNorm].status;
        }
      }
    }catch(e){ console.warn('availability check failed', e); }

    // determine distance: need evento.latitud/longitud and servicio.zonas (array of {lat,lng})
    let inRange = false;
    let nearestKm = null;
    try{
      const elat = evento.latitud || evento.lat || null;
      const elng = evento.longitud || evento.long || null;
      const zonas = servicio.zonas || servicio.zonasCobertura || servicio.zonas_cobertura || [];
      if (elat && elng && zonas.length){
        for(const z of zonas){
          const zlat = z.lat || z.latitud || z.latitude || null;
          const zlng = z.lng || z.longitud || z.longitude || null;
          if (!zlat || !zlng) continue;
          const d = haversineKm(Number(elat), Number(elng), Number(zlat), Number(zlng));
          if (nearestKm === null || d < nearestKm) nearestKm = d;
          if (d <= 50) { inRange = true; break; }
        }
      }
    }catch(e){ console.warn('distance calc failed', e); }

    // Decide outcome per rules:
    // - if date available && inRange => reservation allowed
    // - if date available && !inRange => neither reservation nor cotizacion allowed
    // - if date not available && inRange => send as cotizacion
    // - if date not available && !inRange => neither allowed
    const sendBtn = document.querySelector('#cotizacion-modal button[onclick="enviarCotizacion()"]');
    if (!sendBtn) return;
    // default: disable
    sendBtn.disabled = true; sendBtn.classList.add('opacity-60','cursor-not-allowed');

    // build messages
    if (availabilityStatus === 'available'){
      if (inRange){
        statusEl.innerHTML = `<div class="bg-green-50 border-l-4 border-green-400 text-green-800 p-3 rounded"><div class="font-semibold">Fecha disponible — se enviará como reservación</div><div class="text-sm">La fecha está libre y la dirección está dentro de la zona de cobertura.${nearestKm!==null?(' Distancia: '+nearestKm.toFixed(1)+' km') : ''}</div></div>`;
        // mark action
        window._cotiz_action = 'reservacion';
        sendBtn.disabled = false; sendBtn.classList.remove('opacity-60','cursor-not-allowed');
      } else {
        statusEl.innerHTML = `<div class="bg-red-50 border-l-4 border-red-400 text-red-800 p-3 rounded"><div class="font-semibold">Fuera de cobertura — no es posible enviar</div><div class="text-sm">La fecha está libre pero la dirección del evento está fuera del radio de 50 km del servicio.</div></div>`;
        window._cotiz_action = null;
      }
    } else if (availabilityStatus === 'partial' || availabilityStatus === 'full' || availabilityStatus === 'blocked_by_recovery' || availabilityStatus === 'too_soon'){
      // not available
      if (inRange){
        statusEl.innerHTML = `<div class="bg-yellow-50 border-l-4 border-yellow-400 text-yellow-800 p-3 rounded"><div class="font-semibold">Fecha no disponible — se enviará como cotización</div><div class="text-sm">La dirección está dentro del radio; el proveedor podrá revisar la solicitud y proponer alternativas.${nearestKm!==null?(' Distancia: '+nearestKm.toFixed(1)+' km') : ''}</div></div>`;
        window._cotiz_action = 'cotizacion';
        sendBtn.disabled = false; sendBtn.classList.remove('opacity-60','cursor-not-allowed');
      } else {
        statusEl.innerHTML = `<div class="bg-red-50 border-l-4 border-red-400 text-red-800 p-3 rounded"><div class="font-semibold">No disponible y fuera de cobertura — no es posible enviar</div><div class="text-sm">La fecha no está disponible y la dirección del evento está fuera del radio de cobertura.</div></div>`;
        window._cotiz_action = null;
      }
    } else {
      // availability unknown (fallback)
      if (inRange){
        statusEl.innerHTML = `<div class="bg-yellow-50 border-l-4 border-yellow-400 text-yellow-800 p-3 rounded"><div class="font-semibold">Estado indeterminado — se podrá enviar como cotización</div><div class="text-sm">No se pudo verificar disponibilidad pero la dirección está dentro del radio; se tratará como cotización.</div></div>`;
        window._cotiz_action = 'cotizacion';
        sendBtn.disabled = false; sendBtn.classList.remove('opacity-60','cursor-not-allowed');
      } else {
        statusEl.innerHTML = `<div class="bg-red-50 border-l-4 border-red-400 text-red-800 p-3 rounded"><div class="font-semibold">No se puede verificar — falta información</div><div class="text-sm">No se pudo determinar la disponibilidad o la ubicación del evento. Asegúrate de que el evento tenga coordenadas.</div></div>`;
        window._cotiz_action = null;
      }
    }
  }

  // run evaluation (don't block UI)
  evaluateAndRenderStatus();

  document.getElementById('cotizacion-modal').classList.remove('hidden');
}
function enviarCotizacion() {
  const action = window._cotiz_action || null; // 'reservacion' | 'cotizacion' | null
  if (!action){
    window.showEvifyAlert && window.showEvifyAlert('No es posible enviar la solicitud: la fecha o la dirección no cumplen con los requisitos.','Error');
    return;
  }
  const evento = window._cotiz_evento_obj || null;
  const servicio = window._cotiz_servicio_obj || null;
  if (!servicio) { window.showEvifyAlert && window.showEvifyAlert('Falta información del servicio','Error'); return; }

  const unidades = parseInt(document.getElementById('cotiz-invitados').value) || 1;
  const baseText = document.getElementById('cotiz-precio-base').textContent || '0';
  const base = parseFloat(String(baseText).replace(/[^0-9.\-]/g, '')) || 0;
  const subtotal = base * unidades;

  const payload = {
    fk_id_servicio: servicio.id || servicio.id_servicio || servicio.id_servicio || servicio.id,
    cantidad: unidades,
    precio_unitario: base,
    subtotal: subtotal,
    tipo_cotizacion: action,
    evento: {
      id_evento: evento && (evento.id_evento || evento.id) ? (evento.id_evento || evento.id) : null,
      fecha_evento: evento && (evento.fecha || evento.fecha_evento) ? (evento.fecha || evento.fecha_evento) : null,
      hora_evento: evento && (evento.hora || evento.hora_evento) ? (evento.hora || evento.hora_evento) : null,
      latitud: evento && (evento.latitud || evento.lat) ? (evento.latitud || evento.lat) : null,
      longitud: evento && (evento.longitud || evento.lng || evento.lon) ? (evento.longitud || evento.lng || evento.lon) : null,
      direccion: evento && (evento.direccion || evento.address) ? (evento.direccion || evento.address) : null,
      nombre_evento: evento && evento.nombre ? evento.nombre : null,
    }
  };

  const sendBtn = document.querySelector('#cotizacion-modal button[onclick="enviarCotizacion()"]');
  if (sendBtn) { sendBtn.disabled = true; sendBtn.classList.add('opacity-60','cursor-not-allowed'); }

  fetch('/solicitudes', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]')||{}).content || '' },
    body: JSON.stringify(payload)
  }).then(r=>r.json()).then(json=>{
    if (json && json.success) {
      // show animated confirmation modal — pass solicitud id so the confirmation can link to mensajes
      showSolicitudConfirmation({
        title: 'Solicitud enviada',
        message: 'Tu solicitud fue enviada correctamente. Revisa la bandeja de entrada de tu correo para más detalles. ID: ' + (json.id || 'N/A'),
        type: 'success',
        solicitudId: json.id || null
      });
      closeCotizacionModal();
    } else {
      showSolicitudConfirmation({ title: 'Error', message: 'Error al enviar la solicitud. Intenta de nuevo.', type: 'error' });
      if (sendBtn) { sendBtn.disabled = false; sendBtn.classList.remove('opacity-60','cursor-not-allowed'); }
    }
  }).catch(err=>{
    console.error('Failed to send solicitud', err);
    showSolicitudConfirmation({ title: 'Error de red', message: 'No fue posible enviar la solicitud. Verifica tu conexión e intenta nuevamente.', type: 'error' });
    if (sendBtn) { sendBtn.disabled = false; sendBtn.classList.remove('opacity-60','cursor-not-allowed'); }
  });
}

// Animated confirmation modal
function showSolicitudConfirmation(opts){
  const rootId = 'solicitud-confirm-modal';
  let root = document.getElementById(rootId);
  if (!root) {
    // create modal DOM
    root = document.createElement('div');
    root.id = rootId;
    root.className = 'fixed inset-0 z-60 flex items-center justify-center hidden';
    root.innerHTML = `
      <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="hideSolicitudConfirmation()"></div>
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 transform transition-transform duration-500 scale-95 opacity-0" role="dialog" aria-modal="true">
        <div class="p-6 text-center">
          <div id="solicitud-confirm-icon" class="mx-auto mb-4 w-20 h-20 rounded-full flex items-center justify-center bg-green-100">
            <!-- animated svg inserted via JS -->
          </div>
          <h3 id="solicitud-confirm-title" class="text-2xl font-semibold mb-2">Título</h3>
          <p id="solicitud-confirm-msg" class="text-gray-700 mb-6">Mensaje</p>
          <div class="flex justify-center gap-3">
            <button class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold" onclick="hideSolicitudConfirmation()">Cerrar</button>
            <a id="solicitud-confirm-checkmail" class="px-4 py-2 rounded-lg border border-gray-200 text-gray-700 bg-white" href="#">Ir al correo</a>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(root);
    // insert styles for animation
    const style = document.createElement('style');
    style.textContent = `
      @keyframes pulseScale { 0%{ transform: scale(0.9); opacity:0 } 50%{ transform: scale(1.04); opacity:1 } 100%{ transform: scale(1); opacity:1 } }
      #${rootId} .transform{ animation: pulseScale 420ms cubic-bezier(.2,.9,.2,1) forwards; }
      #${rootId} #solicitud-confirm-icon svg { animation: rotateIn 900ms ease both; }
      @keyframes rotateIn { 0%{ transform: rotate(-20deg) scale(.8); opacity:0 } 60%{ transform: rotate(8deg) scale(1.05); opacity:1 } 100%{ transform: rotate(0deg) scale(1); } }
      `;
    document.head.appendChild(style);
  }
  // populate
  document.getElementById('solicitud-confirm-title').textContent = opts.title || 'Aviso';
  document.getElementById('solicitud-confirm-msg').textContent = opts.message || '';
  const checkmail = document.getElementById('solicitud-confirm-checkmail');
  // Link to anfitrión dashboard Mensajes tab (include solicitud id when provided)
  const solicitudParam = opts.solicitudId ? ('?open=mensajes&solicitud=' + encodeURIComponent(opts.solicitudId)) : '?open=mensajes';
  checkmail.href = '/dashboard/anfitrion' + solicitudParam;
  // icon
  const iconRoot = document.getElementById('solicitud-confirm-icon');
  iconRoot.innerHTML = '';
  if (opts.type === 'success'){
    iconRoot.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 text-green-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`;
    iconRoot.classList.remove('bg-red-100'); iconRoot.classList.add('bg-green-100');
  } else {
    iconRoot.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>`;
    iconRoot.classList.remove('bg-green-100'); iconRoot.classList.add('bg-red-100');
  }
  // show with animation
  root.classList.remove('hidden');
  const panel = root.querySelector('.transform');
  setTimeout(()=>{ panel.style.transform = 'scale(1)'; panel.style.opacity = '1'; panel.classList.add('transform'); }, 10);
  // auto-hide after 8s for success
  if (opts.type === 'success'){
    setTimeout(()=>{ hideSolicitudConfirmation(); }, 8000);
  }
}
function hideSolicitudConfirmation(){
  const root = document.getElementById('solicitud-confirm-modal');
  if (!root) return;
  const panel = root.querySelector('.transform');
  if (panel){ panel.style.transform = 'scale(0.96)'; panel.style.opacity = '0'; }
  setTimeout(()=>{ root.classList.add('hidden'); }, 300);
}

function backToEventoModal(){
  // Hide cotizacion modal and open evento modal, pre-filling fields with the selected evento
  try{ document.getElementById('cotizacion-modal').classList.add('hidden'); }catch(e){}
  const evento = window._cotiz_evento_obj || null;
  if (evento){
    // Fill evento modal inputs if present
    try{ if (document.getElementById('evento-nombre')) document.getElementById('evento-nombre').value = evento.nombre || evento.nombre_evento || ''; }catch(e){}
    try{ if (document.getElementById('evento-fecha-value')) document.getElementById('evento-fecha-value').value = evento.fecha || evento.fecha_evento || ''; }catch(e){}
    try{ if (document.getElementById('evento-fecha')) {
      const fv = evento.fecha || evento.fecha_evento || '';
      if (/^\d{4}-\d{2}-\d{2}$/.test(fv)){
        const parts = fv.split('-'); document.getElementById('evento-fecha').value = `${parts[2]}/${parts[1]}/${parts[0]}`;
      } else { document.getElementById('evento-fecha').value = fv; }
    }}catch(e){}
    try{ if (document.getElementById('evento-hora-hidden')) document.getElementById('evento-hora-hidden').value = evento.hora || evento.hora_evento || ''; }catch(e){}
    try{ if (document.getElementById('evento-hora')) document.getElementById('evento-hora').value = evento.hora || evento.hora_evento || ''; }catch(e){}
    try{ if (document.getElementById('evento-direccion')) document.getElementById('evento-direccion').value = evento.direccion || evento.address || ''; }catch(e){}
    try{ if (document.getElementById('evento-latitud')) document.getElementById('evento-latitud').value = evento.latitud || evento.lat || evento.latitude || ''; }catch(e){}
    try{ if (document.getElementById('evento-longitud')) document.getElementById('evento-longitud').value = evento.longitud || evento.lng || evento.longitude || ''; }catch(e){}
  }
  // open evento modal using existing function
  try{ openEventoModal(); }catch(e){
    const evModal = document.getElementById('evento-modal'); if (evModal) evModal.classList.remove('hidden');
  }
}
</script>
