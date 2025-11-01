<!-- Modal para crear o seleccionar evento -->
<div id="evento-modal" class="fixed inset-0 z-50 flex items-center justify-center hidden">
  <div class="absolute inset-0 bg-black/30 backdrop-blur-sm" data-modal-close aria-hidden="true"></div>
  <style>
    /* Make evento modal full-screen and touch-friendly on small screens */
    @media (max-width: 1024px) {
      #evento-modal > .bg-white.rounded-xl {
        width: 100vw !important;
        max-width: 100vw !important;
        height: 100vh !important;
        max-height: 100vh !important;
        border-radius: 0 !important;
      }
      #evento-modal > .bg-white.rounded-xl { padding-bottom: 84px !important; box-sizing: border-box; }
      #evento-modal .p-6 { padding: 1rem !important; }
      #evento-modal form, #evento-modal #seleccionar-evento { max-height: calc(100vh - 64px); overflow:auto; -webkit-overflow-scrolling: touch; }
      #evento-modal .flex.mb-4 { gap: 0.5rem; flex-wrap: wrap; }
      #evento-modal button[type="submit"], #evento-modal .px-4.py-2 { padding: 0.75rem 1rem; }
    }
  </style>
  <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6 relative z-10">
    <style>
      /* Small animations used by confirm/blocked modals */
      .evify-backdrop{ transition: opacity 220ms ease; opacity:0; }
      .evify-backdrop.evify-show{ opacity:1; }
      .evify-modal-panel{ transition: transform 240ms cubic-bezier(.2,.9,.2,1), opacity 240ms ease; transform: translateY(12px) scale(.98); opacity:0; }
      .evify-modal-panel.evify-show{ transform: translateY(0) scale(1); opacity:1; }
      .evify-pop{ animation: evify-pop 360ms cubic-bezier(.2,.9,.2,1); }
      @keyframes evify-pop{ 0%{ transform: scale(.8) rotate(-10deg); opacity:0 } 60%{ transform: scale(1.08) rotate(6deg); opacity:1 } 100%{ transform: scale(1) rotate(0) } }
  /* Button micro-interactions inside evento modal */
  #evento-modal .btn-animated{ transition: transform 160ms cubic-bezier(.2,.9,.2,1), box-shadow 160ms ease, opacity 120ms; will-change: transform, box-shadow; }
  #evento-modal .btn-animated:hover{ transform: translateY(-4px); box-shadow: 0 10px 24px rgba(2,6,23,0.08); }
  #evento-modal .btn-animated:active{ transform: translateY(2px) scale(.985); box-shadow: 0 6px 16px rgba(2,6,23,0.06); }
  #evento-modal .btn-animated:focus{ outline: none; box-shadow: 0 0 0 4px rgba(34,197,94,0.12); }
    </style>
    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-semibold">Seleccionar o Crear Evento</h2>
      <button type="button" class="text-gray-400 hover:text-gray-600" onclick="closeEventoModal()">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>
    <!-- Tabs -->
    <div class="flex mb-4 gap-2">
      <button id="tab-nuevo-evento" class="flex-1 py-2 rounded-lg border font-medium text-blue-600 bg-blue-50 border-blue-200" onclick="showNuevoEvento()">+ Crear nuevo evento</button>
      <button id="tab-seleccionar-evento" class="flex-1 py-2 rounded-lg border font-medium text-gray-600 bg-gray-50 border-gray-200" onclick="showSeleccionarEvento()">
        <svg xmlns="http://www.w3.org/2000/svg" class="inline h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6a2 2 0 012-2h2a2 2 0 012 2v6m-6 0h6" /></svg>
        Seleccionar existente
      </button>
    </div>
    <!-- Formulario Crear Evento -->
    <form id="form-nuevo-evento" class="space-y-4">
      <div>
        <label class="block text-sm font-medium mb-1">Nombre del evento *</label>
        <input id="evento-nombre" name="evento_nombre" type="text" class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Ej: Boda de María y Carlos" required>
      </div>
      <div class="flex gap-2">
        <div class="flex-1">
          <label class="block text-sm font-medium mb-1">Fecha del evento *</label>
          <div class="relative">
            <!-- visible input used by custom datepicker; hidden field stores actual value for form -->
            <input type="text" id="evento-fecha" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm placeholder-gray-400 pr-10" placeholder="dd/mm/aaaa" readonly required>
            <input type="hidden" id="evento-fecha-value" name="evento_fecha">
            <span class="absolute right-3 top-1/2 transform -translate-y-1/2 pointer-events-none">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
            </span>
          </div>
        </div>
        <div class="flex-1">
          <label class="block text-sm font-medium mb-1">Hora del evento *</label>
          <div class="relative">
            <!-- visible input triggers custom time dropdown; hidden select keeps original options for form submission -->
            <input type="text" id="evento-hora" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm placeholder-gray-400 pr-10" placeholder="--:--" readonly required>
            <select id="evento-hora-hidden" name="evento_hora" class="hidden">
              <option value="">--:--</option>
              <option value="08:00">08:00</option>
              <option value="09:00">09:00</option>
              <option value="10:00">10:00</option>
              <option value="11:00">11:00</option>
              <option value="12:00">12:00</option>
              <option value="13:00">13:00</option>
              <option value="14:00">14:00</option>
              <option value="15:00">15:00</option>
              <option value="16:00">16:00</option>
              <option value="17:00">17:00</option>
              <option value="18:00">18:00</option>
              <option value="19:00">19:00</option>
              <option value="20:00">20:00</option>
              <option value="21:00">21:00</option>
              <option value="22:00">22:00</option>
            </select>
            <span class="absolute right-3 top-1/2 transform -translate-y-1/2 pointer-events-none">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
            </span>
          </div>
        </div>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Descripción</label>
  <textarea id="evento-descripcion" name="evento_descripcion" class="w-full border rounded-lg px-3 py-2 text-sm resize-none" rows="3" maxlength="500" placeholder="Describe brevemente tu evento..."></textarea>
        <div class="text-xs text-gray-400 mt-1">0/500 caracteres</div>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Dirección del evento *</label>
        <input type="text" id="evento-direccion" class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Dirección completa del evento" autocomplete="off" required>
        <input type="hidden" id="evento-latitud" name="latitud_evento">
        <input type="hidden" id="evento-longitud" name="longitud_evento">
      </div>
      <div class="flex justify-end gap-2 mt-4">
        <button type="button" class="px-4 py-2 rounded-lg border text-gray-600 bg-gray-50 border-gray-200 btn-animated" onclick="closeEventoModal()">Cancelar</button>
        <!-- Use a button with an explicit click handler so we always trigger the create flow even when native form submit is suppressed -->
        <button type="button" id="btn-crear-evento" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold btn-animated" onclick="createEvento()">Crear evento</button>
      </div>
    </form>
  <!-- Seleccionar Evento (oculto por defecto) -->
    <div id="seleccionar-evento" class="hidden">
      <!-- Aquí se listarán los eventos existentes del usuario -->
      <div class="text-sm text-gray-500 mb-2">Selecciona un evento previamente creado:</div>
      <div id="eventos-lista" class="space-y-2">
        <!-- Ejemplo de evento -->
        <!-- <button class="w-full text-left px-3 py-2 rounded-lg border bg-gray-50 hover:bg-blue-50">Boda de María y Carlos - 12/12/2025</button> -->
      </div>
      <!-- Confirmación eliminar evento (animada) -->
      <div id="confirm-delete-modal" class="hidden fixed inset-0 z-60 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/40 evify-backdrop" aria-hidden="true"></div>
        <div class="bg-white rounded-lg shadow-lg p-4 z-10 max-w-sm w-full evify-modal-panel" role="dialog" aria-modal="true">
          <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
            <div class="flex-shrink-0">
              <!-- yellow badge triangle icon -->
              <div class="h-10 w-10 rounded-md bg-yellow-100 flex items-center justify-center">
                <svg id="confirm-delete-icon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-700" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.72-1.36 3.485 0l6.518 11.588A1.75 1.75 0 0116.518 17H3.482a1.75 1.75 0 01-1.742-2.313L8.257 3.1zM11 13a1 1 0 10-2 0 1 1 0 002 0zm-1-7a1 1 0 00-.993.883L9 7v4a1 1 0 001.993.117L11 11V7a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
              </div>
            </div>
            <div class="flex-1">
              <h3 class="font-semibold text-lg">Eliminar servicio</h3>
            </div>
          </div>
          <div class="pt-4">
            <p id="confirm-delete-text" class="text-sm text-gray-600">¿Estás seguro de eliminar "<span id="confirm-delete-name">este evento</span>"? Esta acción no se puede deshacer.</p>
          </div>
          <div class="flex justify-end gap-4 mt-6">
            <button type="button" class="px-4 py-2 text-sm rounded bg-transparent text-gray-600 hover:text-gray-800 btn-animated" onclick="hideConfirmDelete()">Cancelar</button>
            <button type="button" id="confirm-delete-yes" class="px-5 py-2 text-sm rounded-full bg-red-600 text-white shadow-sm hover:brightness-95 btn-animated">Eliminar</button>
          </div>
        </div>
      </div>
      <!-- Alerta: no se puede eliminar por solicitudes en curso (animada) -->
      <div id="blocked-delete-modal" class="hidden fixed inset-0 z-60 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/40 evify-backdrop" aria-hidden="true"></div>
        <div class="bg-white rounded-lg shadow-lg p-4 z-10 max-w-sm w-full evify-modal-panel" role="alert">
          <div class="flex items-start gap-3">
            <div class="flex-shrink-0">
              <!-- warning icon -->
              <svg id="blocked-delete-icon" xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-yellow-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.72-1.36 3.485 0l6.518 11.588A1.75 1.75 0 0116.518 17H3.482a1.75 1.75 0 01-1.742-2.313L8.257 3.1zM11 13a1 1 0 10-2 0 1 1 0 002 0zm-1-7a1 1 0 00-.993.883L9 7v4a1 1 0 001.993.117L11 11V7a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            </div>
            <div class="flex-1">
              <h3 class="font-semibold text-lg">No se puede eliminar</h3>
              <p id="blocked-delete-text" class="text-sm text-gray-600 mt-2">Este evento tiene solicitudes en curso y no puede eliminarse.</p>
            </div>
          </div>
          <div class="flex justify-end gap-2 mt-4">
            <button type="button" class="px-3 py-1 rounded bg-blue-600 text-white btn-animated" onclick="hideBlockedDelete()">Aceptar</button>
          </div>
        </div>
      </div>
      <div class="flex justify-end gap-2 mt-4">
        <button type="button" class="px-4 py-2 rounded-lg border text-gray-600 bg-gray-50 border-gray-200 btn-animated" onclick="closeEventoModal()">Cancelar</button>
        <button type="button" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold btn-animated" onclick="seleccionarEvento()">Seleccionar evento</button>
      </div>
    </div>
  </div>

  <!-- Modal de alerta personalizado (reemplaza alert() nativo) -->
  <div id="evify-alert-modal" class="hidden fixed inset-0 z-70 flex items-center justify-center" role="alert" aria-modal="true">
    <div class="absolute inset-0 bg-black/40 evify-backdrop" aria-hidden="true"></div>
    <div class="bg-white rounded-lg shadow-lg p-4 z-10 max-w-md w-full evify-modal-panel">
      <div class="flex items-start gap-3">
        <div class="flex-shrink-0">
          <div class="h-10 w-10 rounded-md bg-blue-100 flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-700" viewBox="0 0 20 20" fill="currentColor"><path d="M9 2a7 7 0 100 14A7 7 0 009 2zm.75 4.5a.75.75 0 11-1.5 0V8a.75.75 0 001.5 0V6.5zM9 9.5a.75.75 0 00-.75.75v2.5c0 .414.336.75.75.75s.75-.336.75-.75v-2.5A.75.75 0 009 9.5z"/></svg>
          </div>
        </div>
        <div class="flex-1">
          <h3 id="evify-alert-title" class="font-semibold text-lg">Aviso</h3>
          <p id="evify-alert-message" class="text-sm text-gray-600 mt-2"></p>
        </div>
      </div>
      <div class="flex justify-end gap-2 mt-4">
        <button type="button" id="evify-alert-ok" class="px-4 py-2 rounded bg-blue-600 text-white">Aceptar</button>
      </div>
    </div>
  </div>

  <!-- Modal animado: Evento creado con éxito -->
  <div id="evify-event-created-modal" class="hidden fixed inset-0 z-80 flex items-center justify-center" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-black/30 evify-backdrop" aria-hidden="true"></div>
    <div class="bg-white rounded-lg shadow-lg p-5 z-10 max-w-sm w-full evify-modal-panel text-center">
      <div class="flex flex-col items-center">
        <div class="h-16 w-16 rounded-full bg-green-100 flex items-center justify-center mb-3">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-green-700" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 00-1.414 0L8 12.586 4.707 9.293a1 1 0 00-1.414 1.414l4 4a1 1 0 001.414 0l8-8a1 1 0 000-1.414z" clip-rule="evenodd"/></svg>
        </div>
  <h3 class="font-semibold text-lg evify-created-title">Evento creado</h3>
  <div class="mt-2 text-sm text-gray-600 evify-created-message">&nbsp;</div>
        <div class="mt-3 text-xs text-gray-500">Revisa tu lista de eventos o continúa seleccionándolo para cotizar.</div>
        <div class="mt-4 flex justify-center">
          <button data-evify-created-volver type="button" class="px-4 py-2 rounded-md bg-green-600 text-white text-sm btn-animated">Ir a "Seleccionar existente"</button>
        </div>
      </div>
    </div>
  </div>

  </div>
</div>
<script>
function closeEventoModal() {
  document.getElementById('evento-modal').classList.add('hidden');
  // hide any floating overlays created by the modal scripts
  try{ if (window._evify_date_cal) { window._evify_date_cal.style.display='none'; window._evify_date_cal.style.pointerEvents='none'; } }catch(e){}
  try{ if (window._evify_time_drop) { window._evify_time_drop.style.display='none'; window._evify_time_drop.style.pointerEvents='none'; } }catch(e){}
  try{ if (window._evify_geo_drop) { window._evify_geo_drop.style.display='none'; window._evify_geo_drop.style.pointerEvents='none'; } }catch(e){}
}
function showNuevoEvento() {
  document.getElementById('form-nuevo-evento').classList.remove('hidden');
  document.getElementById('seleccionar-evento').classList.add('hidden');
  document.getElementById('tab-nuevo-evento').classList.add('text-blue-600','bg-blue-50','border-blue-200');
  document.getElementById('tab-nuevo-evento').classList.remove('text-gray-600','bg-gray-50','border-gray-200');
  document.getElementById('tab-seleccionar-evento').classList.remove('text-blue-600','bg-blue-50','border-blue-200');
  document.getElementById('tab-seleccionar-evento').classList.add('text-gray-600','bg-gray-50','border-gray-200');
}
function showSeleccionarEvento() {
  document.getElementById('form-nuevo-evento').classList.add('hidden');
  document.getElementById('seleccionar-evento').classList.remove('hidden');
  document.getElementById('tab-seleccionar-evento').classList.add('text-blue-600','bg-blue-50','border-blue-200');
  document.getElementById('tab-seleccionar-evento').classList.remove('text-gray-600','bg-gray-50','border-gray-200');
  document.getElementById('tab-nuevo-evento').classList.remove('text-blue-600','bg-blue-50','border-blue-200');
  document.getElementById('tab-nuevo-evento').classList.add('text-gray-600','bg-gray-50','border-gray-200');
}
// Inicialmente mostrar crear evento
showNuevoEvento();

// Geoapify Autocomplete
const geoapifyApiKey = 'TU_API_KEY_GEOAPIFY'; // <-- Reemplaza por tu API Key real
const direccionInput = document.getElementById('evento-direccion');
const autocompleteBox = document.getElementById('evento-direccion-autocomplete');
let autocompleteTimeout;
if (direccionInput && autocompleteBox) {
  direccionInput.addEventListener('input', function() {
    clearTimeout(autocompleteTimeout);
    const value = direccionInput.value.trim();
    if (value.length < 3) {
      autocompleteBox.innerHTML = '';
      autocompleteBox.classList.add('hidden');
      return;
    }
    autocompleteTimeout = setTimeout(() => {
      fetch(`https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(value)}&limit=5&apiKey=${geoapifyApiKey}`)
        .then(r => r.json())
        .then(data => {
          if (data && data.features && data.features.length) {
            autocompleteBox.innerHTML = data.features.map(f => `<button type="button" class="block w-full text-left px-3 py-2 hover:bg-blue-50" data-lat="${f.geometry.coordinates[1]}" data-lon="${f.geometry.coordinates[0]}">${f.properties.formatted}</button>`).join('');
            autocompleteBox.classList.remove('hidden');
            Array.from(autocompleteBox.querySelectorAll('button')).forEach(btn => {
              btn.addEventListener('click', () => {
                direccionInput.value = btn.textContent;
                direccionInput.dataset.lat = btn.getAttribute('data-lat');
                direccionInput.dataset.lon = btn.getAttribute('data-lon');
                autocompleteBox.classList.add('hidden');
              });
            });
          } else {
            // No mostrar nada si no hay resultados
            autocompleteBox.innerHTML = '';
            autocompleteBox.classList.add('hidden');
          }
        });
    }, 350);
  });
  document.addEventListener('click', function(e) {
    if (!autocompleteBox.contains(e.target) && e.target !== direccionInput) {
      autocompleteBox.classList.add('hidden');
    }
  });
}
</script>
<script>
// Create event via AJAX; mirrors the submit handler but provides explicit validation and user feedback.
async function createEvento(){
  // Prevent double clicks / concurrent submissions
  if (window._evify_creating_evento) return;
  window._evify_creating_evento = true;
  const btnCrear = document.getElementById('btn-crear-evento');
  if (btnCrear) { btnCrear.disabled = true; btnCrear.classList.add('opacity-60','cursor-not-allowed'); }

  const nombreEl = document.getElementById('evento-nombre');
  const fechaHidden = document.getElementById('evento-fecha-value');
  const horaHidden = document.getElementById('evento-hora-hidden');
  const direccionEl = document.getElementById('evento-direccion');

  const nombre = nombreEl?.value?.trim();
  const fecha = fechaHidden?.value?.trim();
  const hora = horaHidden?.value?.trim();
  const direccion = direccionEl?.value?.trim();

  // Basic client-side validation with friendly messages
  const errors = [];
  if (!nombre) errors.push('El nombre del evento es requerido.');
  if (!fecha) errors.push('La fecha del evento es requerida.');
  if (!hora) errors.push('La hora del evento es requerida.');
  if (!direccion) errors.push('La dirección del evento es requerida.');
  if (errors.length){
    // Use a nicer UI when available
    try{ window.UI && window.UI.toast && window.UI.toast({ type: 'error', message: errors.join('\n') }); }catch(e){}
    window.showEvifyAlert && window.showEvifyAlert(errors.join('\n'), 'Error') ;
    return;
  }

  // Prevent selecting a past date (client-side guard). fecha is expected as YYYY-MM-DD
  function parseYMD(s){ if (!s) return null; const parts = s.split('-'); if (parts.length!==3) return null; const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2])); d.setHours(0,0,0,0); return d; }
  const selDate = parseYMD(fecha);
  const today = new Date(); today.setHours(0,0,0,0);
  if (!selDate || selDate < today){
    const msg = 'La fecha del evento no puede ser anterior a hoy.';
    try{ window.UI && window.UI.toast && window.UI.toast({ type:'error', message: msg }); }catch(e){}
    window.showEvifyAlert && window.showEvifyAlert(msg, 'Error');
    return;
  }

  const descripcion = document.getElementById('evento-descripcion')?.value || null;
  const latitud = document.getElementById('evento-latitud')?.value || null;
  const longitud = document.getElementById('evento-longitud')?.value || null;

  const tokenMeta = document.querySelector('meta[name="csrf-token"]');
  const headers = { 'Content-Type': 'application/json' };
  // If lat/lng are not available, show a friendly in-app alert and abort
  if (!latitud || !longitud) {
    const msg = 'Dirección no válida, agrega una dirección válida';
    try{ window.UI && window.UI.toast && window.UI.toast({ type: 'error', message: msg }); }catch(e){}
    window.showEvifyAlert && window.showEvifyAlert(msg, 'Error');
    return;
  }
  if (tokenMeta) headers['X-CSRF-TOKEN'] = tokenMeta.content;

  try{
    const res = await fetch('/eventos', {
      method: 'POST', headers,
      body: JSON.stringify({
        nombre_evento: nombre,
        descripcion,
        fecha_evento: fecha,
        hora_evento: hora,
        direccion,
        latitud_evento: latitud,
        longitud_evento: longitud
      })
    });
    if (res.status === 201){
      // Refresh list and show an animated confirmation modal, then switch to 'Seleccionar existente'
      try{ await loadUserEventos(); }catch(e){}
      try{ if (window.showEventCreatedModal) await window.showEventCreatedModal({ nombre_evento: nombre, fecha_evento: fecha, hora_evento: hora }); }catch(e){}
      try{ showSeleccionarEvento(); }catch(e){}
    } else if (res.status === 422){
      const json = await res.json();
      window.showEvifyAlert && window.showEvifyAlert('Errores: ' + JSON.stringify(json.errors || json), 'Errores');
    } else if (res.status === 401){
      window.location.href = '/login';
    } else {
      const txt = await res.text(); console.error('Crear evento error:', txt); window.showEvifyAlert && window.showEvifyAlert('No se pudo crear el evento','Error');
    }
  }catch(err){ console.error(err); window.showEvifyAlert && window.showEvifyAlert('No se pudo crear el evento (error de red)','Error'); }
  finally {
    // Re-enable button and clear flag
    window._evify_creating_evento = false;
    if (btnCrear) { btnCrear.disabled = false; btnCrear.classList.remove('opacity-60','cursor-not-allowed'); }
  }
}
</script>
