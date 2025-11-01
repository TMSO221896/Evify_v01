<!-- Modal para crear evento (dashboard-only, sin sección "Seleccionar existente") -->
<div id="evento-modal" class="fixed inset-0 z-90 flex items-center justify-center hidden" style="z-index:110000;">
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
      #evento-modal form { max-height: calc(100vh - 64px); overflow:auto; -webkit-overflow-scrolling: touch; }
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
      <h2 class="text-lg font-semibold">Crear Evento</h2>
      <button type="button" class="text-gray-400 hover:text-gray-600" onclick="closeEventoModal()">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <!-- Formulario Crear Evento (solo) -->
    <form id="form-nuevo-evento" class="space-y-4">
      <div>
        <label class="block text-sm font-medium mb-1">Nombre del evento *</label>
        <input id="evento-nombre" name="evento_nombre" type="text" class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Ej: Boda de María y Carlos" required>
      </div>
      <div class="flex gap-2">
        <div class="flex-1">
          <label class="block text-sm font-medium mb-1">Fecha del evento *</label>
          <div class="relative">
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

// Inicialmente mostrar crear evento
(function(){
  // When used in the dashboard we want to focus the create form and prepare helpers
  // Many of the modal helper functions are shared; we simply ensure the create form is visible
  try{
    document.getElementById('form-nuevo-evento').classList.remove('hidden');
  }catch(e){}
})();

// Local fallback alert/show created modal helpers (used when global helpers not available)
function _localShowEvifyAlert(message, title){
  try{
    if (window.showEvifyAlert) { window.showEvifyAlert(message, title); return; }
  }catch(e){}
  const m = document.getElementById('evify-alert-modal');
  if (!m) { alert(title ? title + '\n' + message : message); return; }
  const titleEl = document.getElementById('evify-alert-title');
  const msgEl = document.getElementById('evify-alert-message');
  if (titleEl) titleEl.textContent = title || 'Aviso';
  if (msgEl) msgEl.textContent = message || '';
  const backdrop = m.querySelector('.evify-backdrop');
  const panel = m.querySelector('.evify-modal-panel');
  m.classList.remove('hidden'); if (backdrop) backdrop.classList.remove('evify-show'); if (panel) panel.classList.remove('evify-show');
  requestAnimationFrame(()=>{ if (backdrop) backdrop.classList.add('evify-show'); if (panel) panel.classList.add('evify-show'); });
  const ok = document.getElementById('evify-alert-ok'); if (ok) ok.onclick = function(){ try{ panel && panel.classList.remove('evify-show'); backdrop && backdrop.classList.remove('evify-show'); setTimeout(()=>m.classList.add('hidden'),260); }catch(e){} };
}

function _localShowEventCreated(payload){
  try{ if (window.showEventCreatedModal) { return window.showEventCreatedModal(payload); } }catch(e){}
  const m = document.getElementById('evify-event-created-modal');
  if (!m) return Promise.resolve(false);
  const title = m.querySelector('.evify-created-title');
  const msg = m.querySelector('.evify-created-message');
  if (title && payload && payload.nombre_evento) title.textContent = payload.nombre_evento;
  if (msg){ const parts = []; if (payload && payload.fecha_evento) parts.push(payload.fecha_evento); if (payload && payload.hora_evento) parts.push(payload.hora_evento); msg.textContent = parts.join(' '); }
  const backdrop = m.querySelector('.evify-backdrop');
  const panel = m.querySelector('.evify-modal-panel');
  m.classList.remove('hidden'); if (backdrop) backdrop.classList.remove('evify-show'); if (panel) panel.classList.remove('evify-show');
  requestAnimationFrame(()=>{ if (backdrop) backdrop.classList.add('evify-show'); if (panel) panel.classList.add('evify-show'); });
  return new Promise((resolve)=>{
    const volver = m.querySelector('[data-evify-created-volver]');
    function cleanup(){ if (panel) panel.classList.remove('evify-show'); if (backdrop) backdrop.classList.remove('evify-show'); setTimeout(()=>{ try{ m.classList.add('hidden'); }catch(e){} },260); }
    if (volver){ volver.onclick = function(){ cleanup(); resolve('volver'); }; }
    // auto close after 4s
    const t = setTimeout(()=>{ cleanup(); resolve('timeout'); }, 4000);
    if (volver) volver.addEventListener('click', ()=> clearTimeout(t));
  });
}

// --- Custom helpers for dashboard modal: datepicker, timepicker and Geoapify autocomplete ---
(function(){
  // Datepicker
  const fechaInput = document.getElementById('evento-fecha');
  const fechaHidden = document.getElementById('evento-fecha-value');
  if (fechaInput && fechaHidden) {
    const cal = document.createElement('div');
    cal.className = 'bg-white rounded-lg shadow-lg p-2';
    cal.style.position = 'fixed';
    cal.style.display = 'none';
    cal.style.pointerEvents = 'none';
    window._evify_date_cal = cal; // expose so closeEventoModal can hide it
    const _wrap = document.getElementById('evento-modal') || document.body;
    cal.style.zIndex = '110001';
    _wrap.appendChild(cal);

    let current = new Date();
    function formatDisplayDate(d){ const dd=String(d.getDate()).padStart(2,'0'); const mm=String(d.getMonth()+1).padStart(2,'0'); const yyyy=d.getFullYear(); return `${dd}/${mm}/${yyyy}`; }
    function formatValueDate(d){ const dd=String(d.getDate()).padStart(2,'0'); const mm=String(d.getMonth()+1).padStart(2,'0'); const yyyy=d.getFullYear(); return `${yyyy}-${mm}-${dd}`; }

    function renderCalendar(date){
      const year = date.getFullYear(); const month = date.getMonth(); const firstDay = new Date(year, month, 1).getDay(); const days = new Date(year, month+1, 0).getDate();
      let html = `<div class="flex items-center justify-between px-2 mb-2"><button type="button" data-action="prev" class="px-2 py-1 rounded hover:bg-gray-100">‹</button><div class="font-semibold">${date.toLocaleString('es', {month:'long'})} ${year}</div><button type="button" data-action="next" class="px-2 py-1 rounded hover:bg-gray-100">›</button></div>`;
      html += `<div class="grid grid-cols-7 gap-1 text-xs text-gray-500 mb-1"><div class='text-center'>Lun</div><div class='text-center'>Mar</div><div class='text-center'>Mié</div><div class='text-center'>Jue</div><div class='text-center'>Vie</div><div class='text-center'>Sáb</div><div class='text-center'>Dom</div></div>`;
      html += `<div class="grid grid-cols-7 gap-1">`;
      const startIndex = (firstDay === 0) ? 6 : firstDay - 1; let day = 1;
      for(let i=0;i<42;i++){
        if(i<startIndex || day>days){ html += `<div></div>`; }
        else{ html += `<button type="button" data-day="${day}" class="px-2 py-1 rounded hover:bg-blue-100 text-center">${day}</button>`; day++; }
      }
      html += `</div>`;
      cal.innerHTML = html;
      cal.querySelectorAll('button[data-action]').forEach(b=> b.addEventListener('click', (e)=>{ e.stopPropagation(); if (b.getAttribute('data-action')==='prev') current = new Date(current.getFullYear(), current.getMonth()-1, 1); else current = new Date(current.getFullYear(), current.getMonth()+1, 1); renderCalendar(current); }));
      cal.querySelectorAll('button[data-day]').forEach(b=> b.addEventListener('click', (e)=>{ e.stopPropagation(); const d = Number(b.getAttribute('data-day')); const selected = new Date(current.getFullYear(), current.getMonth(), d); fechaInput.value = formatDisplayDate(selected); fechaHidden.value = formatValueDate(selected); hideCal(); }));
    }
    function position(el, dropdown){ const r = el.getBoundingClientRect(); dropdown.style.left = r.left + 'px'; dropdown.style.top = r.bottom + 'px'; dropdown.style.width = r.width + 'px'; }
    function showCal(){ cal.style.display = 'block'; cal.style.pointerEvents = 'auto'; position(fechaInput, cal); }
    function hideCal(){ cal.style.display = 'none'; cal.style.pointerEvents = 'none'; }
    fechaInput.addEventListener('click', (e)=>{ e.stopPropagation(); renderCalendar(current); showCal(); });
    document.addEventListener('click', (e)=>{ if(!cal.contains(e.target) && e.target !== fechaInput) hideCal(); });
    window.addEventListener('resize', ()=>{ if(cal.style.display==='block') position(fechaInput, cal); });
    window.addEventListener('scroll', ()=>{ if(cal.style.display==='block') position(fechaInput, cal); });
  }

  // Timepicker
  const horaInput = document.getElementById('evento-hora');
  const horaHidden = document.getElementById('evento-hora-hidden');
  if (horaInput && horaHidden) {
    const tdrop = document.createElement('div');
    tdrop.className = 'bg-white rounded-lg shadow-lg';
    tdrop.style.position = 'fixed'; tdrop.style.display = 'none'; tdrop.style.pointerEvents = 'none'; tdrop.style.maxHeight = '220px'; tdrop.style.overflowY = 'auto';
    window._evify_time_drop = tdrop;
    const _wrap2 = document.getElementById('evento-modal') || document.body; tdrop.style.zIndex = '110001'; _wrap2.appendChild(tdrop);
    const times = []; for(let h=8; h<=22; h++){ times.push(String(h).padStart(2,'0')+':00'); }
    function renderTimes(){ tdrop.innerHTML = times.map(t=>`<button type="button" class="block w-full text-left px-3 py-2 hover:bg-blue-50" data-time="${t}">${t}</button>`).join(''); }
    function posTime(el, dropdown){ const r = el.getBoundingClientRect(); dropdown.style.left = r.left + 'px'; dropdown.style.top = r.bottom + 'px'; dropdown.style.width = r.width + 'px'; }
    horaInput.addEventListener('click', (e)=>{ e.stopPropagation(); renderTimes(); tdrop.style.display = 'block'; tdrop.style.pointerEvents = 'auto'; posTime(horaInput, tdrop); });
    tdrop.addEventListener('click', (e)=>{ const btn = e.target.closest('button[data-time]'); if (!btn) return; const t = btn.getAttribute('data-time'); horaInput.value = t; if (horaHidden) horaHidden.value = t; tdrop.style.display = 'none'; tdrop.style.pointerEvents = 'none'; });
    document.addEventListener('click', (e)=>{ if(!tdrop.contains(e.target) && e.target !== horaInput) tdrop.style.display = 'none'; });
    window.addEventListener('resize', ()=>{ if(tdrop.style.display==='block') posTime(horaInput, tdrop); });
    window.addEventListener('scroll', ()=>{ if(tdrop.style.display==='block') posTime(horaInput, tdrop); });
  }

  // Geoapify autocomplete (uses free-form dropdown appended to modal)
  (function(){
    const direccionInput = document.getElementById('evento-direccion');
    if (!direccionInput) return;
    const dropdown = document.createElement('div'); dropdown.style.position = 'fixed'; dropdown.style.zIndex = '110001'; dropdown.style.background = '#fff'; dropdown.style.border = '1px solid #ccc'; dropdown.style.maxHeight = '200px'; dropdown.style.overflowY = 'auto'; dropdown.style.display = 'none'; dropdown.style.pointerEvents = 'none';
    const _wrap3 = document.getElementById('evento-modal') || document.body; _wrap3.appendChild(dropdown); window._evify_geo_drop = dropdown;
    function posicionar() { const rect = direccionInput.getBoundingClientRect(); dropdown.style.left = rect.left + 'px'; dropdown.style.top = rect.bottom + 'px'; dropdown.style.width = rect.width + 'px'; }
    let acTimeout;
    direccionInput.addEventListener('input', function(){ clearTimeout(acTimeout); const text = direccionInput.value; if (text.length < 3){ dropdown.style.display='none'; return; } acTimeout = setTimeout(()=>{ fetch(`https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(text)}&apiKey=5ff9f70c9cb54683937021a7d197668c&lang=es`).then(r=>r.json()).then(data=>{ dropdown.innerHTML = ''; if (data.features && data.features.length){ data.features.forEach(f=>{ const opt = document.createElement('div'); opt.textContent = f.properties.formatted; opt.style.padding = '6px 10px'; opt.style.cursor = 'pointer'; opt.addEventListener('mousedown', function(e){ e.preventDefault(); direccionInput.value = f.properties.formatted; const latInput = document.getElementById('evento-latitud'); const lngInput = document.getElementById('evento-longitud'); if (latInput) latInput.value = f.geometry.coordinates[1]; if (lngInput) lngInput.value = f.geometry.coordinates[0]; dropdown.style.display='none'; }); dropdown.appendChild(opt); }); posicionar(); dropdown.style.display = 'block'; dropdown.style.pointerEvents = 'auto'; } else { dropdown.style.display='none'; } }).catch(()=>{ dropdown.style.display='none'; }); }, 250); });
    direccionInput.addEventListener('blur', function(){ setTimeout(()=>{ dropdown.style.display='none'; }, 150); });
    document.addEventListener('click', function(e){ if (!dropdown.contains(e.target) && e.target !== direccionInput) dropdown.style.display='none'; });
    window.addEventListener('resize', posicionar); window.addEventListener('scroll', posicionar);
  })();
})();

// Autocomplete and floating helpers are handled by the shared `evify-modal.js` file.
// This dashboard modal intentionally avoids duplicating the Geoapify/date/time logic
// to prevent conflicts; ensure `evify-modal.js` is loaded and the modal exists in DOM
// before scripts run so the helpers can initialize correctly.
</script>
<script>
// Create event via AJAX; mirrors the submit handler but provides explicit validation and user feedback.
async function createEvento(){
  // Prevent double clicks / concurrent submissions
  if (window._evify_creating_evento) return;
  window._evify_creating_evento = true;
  const btnCrear = document.getElementById('btn-crear-evento');
  if (btnCrear) { btnCrear.disabled = true; btnCrear.classList.add('opacity-60','cursor-not-allowed'); }

  try{
    console.log('[Evify dashboard] createEvento called');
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
      try{ window.UI && window.UI.toast && window.UI.toast({ type: 'error', message: errors.join('\n') }); }catch(e){}
      _localShowEvifyAlert(errors.join('\n'), 'Error');
      return;
    }

    // Prevent selecting a past date (client-side guard). fecha is expected as YYYY-MM-DD
    function parseYMD(s){ if (!s) return null; const parts = s.split('-'); if (parts.length!==3) return null; const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2])); d.setHours(0,0,0,0); return d; }
    const selDate = parseYMD(fecha);
    const today = new Date(); today.setHours(0,0,0,0);
    if (!selDate || selDate < today){
      const msg = 'La fecha del evento no puede ser anterior a hoy.';
      try{ window.UI && window.UI.toast && window.UI.toast({ type:'error', message: msg }); }catch(e){}
      _localShowEvifyAlert(msg, 'Error');
      return;
    }

    const descripcion = document.getElementById('evento-descripcion')?.value || null;
    const latitud = document.getElementById('evento-latitud')?.value || null;
    const longitud = document.getElementById('evento-longitud')?.value || null;

    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
    const headers = { 'Content-Type': 'application/json' };
    if (!latitud || !longitud) {
      const msg = 'Dirección no válida, agrega una dirección válida';
      try{ window.UI && window.UI.toast && window.UI.toast({ type: 'error', message: msg }); }catch(e){}
      _localShowEvifyAlert(msg, 'Error');
      return;
    }
    if (tokenMeta) headers['X-CSRF-TOKEN'] = tokenMeta.content;

    try{
      if (btnCrear) { btnCrear.textContent = 'Procesando…'; }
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
    try{ await loadUserEventos(); }catch(e){ console.warn('Failed to refresh evento list in modal', e); }
    // Also refresh the anfitrión dashboard grid when available
    try{ if (window.loadAnfitrionEventos) await window.loadAnfitrionEventos(); }catch(e){ console.warn('Failed to refresh anfitrion eventos grid', e); }
    // Dispatch a custom event for other listeners to react (decoupled)
    try{ window.dispatchEvent(new CustomEvent('evify:eventoCreated', { detail: { nombre_evento: nombre, fecha_evento: fecha, hora_evento: hora, descripcion: descripcion } })); }catch(e){}
    try{ await _localShowEventCreated({ nombre_evento: nombre, fecha_evento: fecha, hora_evento: hora }); }catch(e){}
      } else if (res.status === 422){
  const json = await res.json();
  _localShowEvifyAlert('Errores: ' + JSON.stringify(json.errors || json), 'Errores');
      } else if (res.status === 401){
        window.location.href = '/login';
      } else {
  const txt = await res.text(); console.error('Crear evento error:', txt); _localShowEvifyAlert('No se pudo crear el evento','Error');
      }
  }catch(err){ console.error(err); _localShowEvifyAlert('No se pudo crear el evento (error de red)','Error'); }

  } finally {
    window._evify_creating_evento = false;
    if (btnCrear) { btnCrear.disabled = false; btnCrear.classList.remove('opacity-60','cursor-not-allowed'); btnCrear.textContent = 'Crear evento'; }
  }
}
</script>
<!-- In-app alert modal (reused from main evento modal) -->
<!-- Ensure this modal sits above the dashboard evento modal (which uses a very large z-index) -->
<div id="evify-alert-modal" class="hidden fixed inset-0 flex items-center justify-center" role="alert" aria-modal="true" style="z-index:110005;">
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

<!-- Evento creado modal (animated confirmation) -->
<!-- Ensure this modal sits above the dashboard evento modal -->
<div id="evify-event-created-modal" class="hidden fixed inset-0 flex items-center justify-center" role="dialog" aria-modal="true" style="z-index:110006;">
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
