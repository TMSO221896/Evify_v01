// Uses global Leaflet `L` provided by CDN (categoria view / index view load it).
// If you prefer bundling Leaflet with Vite, move the import to the top: `import L from 'leaflet'`.

function formatCurrency(v){ return '$' + Number(v||0).toFixed(2); }
function qs(sel, ctx=document){ return ctx.querySelector(sel); }

// Global custom alert modal helper. Uses the DOM modal with id 'evify-alert-modal' if present.
function _evify_showAlert(title, message){
    try{
        const m = document.getElementById('evify-alert-modal');
        if (!m) {
            // If the in-DOM modal isn't present, try other global modal helpers.
            console.warn('evify-alert-modal not found, attempting global modal helpers');
            try { if (window.showAlertModal) { window.showAlertModal({ title: 'Aviso', message: message }); return; } } catch(e){}
            try { if (window.showEvifyAlert) { window.showEvifyAlert(message, 'Aviso'); return; } } catch(e){}
            // No modal helpers available; log and return (avoid native alert to respect UX requirement)
            console.warn('No in-app alert modal available — message:', message);
            return;
        }
        const titleEl = document.getElementById('evify-alert-title');
        const msgEl = document.getElementById('evify-alert-message');
        if (titleEl) titleEl.textContent = title || 'Aviso';
        if (msgEl) msgEl.textContent = message || '';
        const backdrop = m.querySelector('.evify-backdrop');
        const panel = m.querySelector('.evify-modal-panel');
        // show container
        m.classList.remove('hidden');
        if (backdrop) backdrop.classList.remove('evify-show');
        if (panel) panel.classList.remove('evify-show');
        requestAnimationFrame(()=>{ if (backdrop) backdrop.classList.add('evify-show'); if (panel) panel.classList.add('evify-show'); });
        // wire ok button
        const ok = document.getElementById('evify-alert-ok');
        if (ok){ ok.onclick = function(){ _evify_hideAlert(); }; }
    }catch(e){
        console.error('showAlert error', e);
        try {
            if (window.showAlertModal) { window.showAlertModal({ title: 'Aviso', message: message, type: 'error' }); return; }
            if (window.showEvifyAlert) { window.showEvifyAlert(message, 'Aviso'); return; }
            console.error('Alert fallback: no modal helper available —', message);
        } catch(err){ console.error('Alert fallback failed', err); }
    }
}
function _evify_hideAlert(){
    try{
        const m = document.getElementById('evify-alert-modal'); if (!m) return;
        const backdrop = m.querySelector('.evify-backdrop');
        const panel = m.querySelector('.evify-modal-panel');
        if (panel) panel.classList.remove('evify-show');
        if (backdrop) backdrop.classList.remove('evify-show');
        setTimeout(()=>{ try{ m.classList.add('hidden'); }catch(e){} }, 260);
    }catch(e){ console.error('hideAlert error', e); }
}
// expose
try{ window.showEvifyAlert = function(msg, title){ return _evify_showAlert(title||'Aviso', msg||''); }; window.hideEvifyAlert = _evify_hideAlert; }catch(e){ }

let modal, carousel, thumbsContainer, dialog;
let servicioNombre, servicioCategoria, servicioDescripcion;
let selectedServicio = null; // last-loaded servicio object (used by cotizacion flow)
// provider elements (card)
let provEmpresaEl, provFotoEl, provTelefonoEl, provEmailEl, provWebEl;
let mapInst = null;
let currentImages = [];
let currentIndex = 0;

function openModal(){
    // show overlay
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    // animate dialog: remove hidden/enter-from classes so CSS transition runs
    if (dialog){
        // ensure starting state
        dialog.classList.remove('opacity-100','translate-y-0','scale-100');
        dialog.classList.add('opacity-0','translate-y-4','scale-95');
        // next frame, start transition to visible
        requestAnimationFrame(()=>{
            dialog.classList.remove('opacity-0','translate-y-4','scale-95');
            dialog.classList.add('opacity-100','translate-y-0','scale-100');
        });
    }
    try{ _evify_trapFocus(modal); }catch(e){}
}
function closeModal(){
    if (dialog){
        // animate out
        dialog.classList.remove('opacity-100','translate-y-0','scale-100');
        dialog.classList.add('opacity-0','translate-y-4','scale-95');
        // after transition, hide overlay
        setTimeout(()=>{
            modal.classList.add('hidden');
            // log cierre modal servicio (solo si corresponde al modal de servicio)
            try{ if (modal && modal.id === 'servicio-modal') console.log('[Evify] servicio-modal closed'); }catch(e){}
            document.body.classList.remove('overflow-hidden');
            if (mapInst){ mapInst.remove(); mapInst = null; }
            try{ _evify_releaseFocus(modal); }catch(e){}
        }, 320);
    } else {
        modal.classList.add('hidden');
        try{ if (modal && modal.id === 'servicio-modal') console.log('[Evify] servicio-modal closed'); }catch(e){}
        document.body.classList.remove('overflow-hidden');
        if (mapInst){ mapInst.remove(); mapInst = null; }
        try{ _evify_releaseFocus(modal); }catch(e){}
    }
}

// Focus trap helpers to keep keyboard navigation inside opened modal
function _evify_trapFocus(modalEl){
    if (!modalEl) return;
    // save previously focused element
    modalEl._previouslyFocused = document.activeElement;
    const focusables = modalEl.querySelectorAll('a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])');
    const first = focusables[0];
    const last = focusables[focusables.length-1];
    if (first) try{ first.focus(); }catch(e){}

    modalEl._evify_keydown = function(e){
        if (e.key === 'Tab'){
            if (focusables.length === 0){ e.preventDefault(); return; }
            if (e.shiftKey){ // backward
                if (document.activeElement === first){ e.preventDefault(); last.focus(); }
            } else { // forward
                if (document.activeElement === last){ e.preventDefault(); first.focus(); }
            }
        }
        if (e.key === 'Escape'){
            // let existing handlers manage Escape, but ensure modal closes
            try{ closeModal(); }catch(err){}
        }
    };
    document.addEventListener('keydown', modalEl._evify_keydown);
}

function _evify_releaseFocus(modalEl){
    if (!modalEl) return;
    if (modalEl._evify_keydown) document.removeEventListener('keydown', modalEl._evify_keydown);
    try{ if (modalEl._previouslyFocused) modalEl._previouslyFocused.focus(); }catch(e){}
    modalEl._evify_keydown = null;
    modalEl._previouslyFocused = null;
}

function renderMainImage(url){
    carousel.innerHTML = '';
    if (!url) {
        carousel.innerHTML = '<div class="h-full w-full flex items-center justify-center text-gray-400">Sin imágenes</div>';
        return;
    }
    const img = document.createElement('img');
    img.src = url;
    img.loading = 'lazy';
    img.decoding = 'async';
    img.className = 'h-80 w-full object-cover rounded-lg';
    carousel.appendChild(img);
}

function populateCarousel(images){
    currentImages = images || [];
    thumbsContainer.innerHTML = '';
    if (!currentImages.length){ renderMainImage(null); return; }
    currentIndex = 0;
    renderMainImage(currentImages[0]);
    currentImages.forEach((url, idx)=>{
        const btn = document.createElement('button');
        btn.className = 'rounded overflow-hidden border mr-2';
        btn.style.width = '72px';
        btn.style.height = '56px';
        const im = document.createElement('img');
        im.src = url;
        im.loading = 'lazy';
        im.decoding = 'async';
        im.className = 'h-full w-full object-cover';
        btn.appendChild(im);
        btn.addEventListener('click', ()=>{ currentIndex = idx; renderMainImage(url); });
        thumbsContainer.appendChild(btn);
    });

    // add pointer/touch swipe handling to modal carousel for mobile
    (function(){
        const el = carousel;
        if (!el) return;
        let startX = 0; let currentX = 0; let isDown = false;
        const threshold = 40;
        function onPointerDown(e){ isDown = true; startX = e.clientX || (e.touches && e.touches[0].clientX) || 0; }
        function onPointerMove(e){ if(!isDown) return; currentX = e.clientX || (e.touches && e.touches[0].clientX) || 0; }
        function onPointerUp(e){ if(!isDown) return; isDown = false; const dx = (currentX || startX) - startX; if (Math.abs(dx) < threshold) return; if (dx > 0) prevImage(); else nextImage(); }
        // pointer events with passive listeners where appropriate
        el.addEventListener('pointerdown', onPointerDown);
        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', onPointerUp);
        // touch fallback
        el.addEventListener('touchstart', onPointerDown, {passive:true});
        el.addEventListener('touchmove', onPointerMove, {passive:true});
        el.addEventListener('touchend', onPointerUp);
    })();
}

function nextImage(){ if (!currentImages.length) return; currentIndex = (currentIndex + 1) % currentImages.length; renderMainImage(currentImages[currentIndex]); }
function prevImage(){ if (!currentImages.length) return; currentIndex = (currentIndex - 1 + currentImages.length) % currentImages.length; renderMainImage(currentImages[currentIndex]); }

function populateOpinions(opiniones){
    const wrap = qs('#modal-opiniones'); wrap.innerHTML='';
    if (!opiniones || opiniones.length===0){ wrap.innerHTML='<div class="text-sm text-gray-500">Sin opiniones aún.</div>'; return; }
    opiniones.forEach(o => {
        const d = document.createElement('div'); d.className='p-3 bg-gray-50 rounded mb-2';
        d.innerHTML = `<div class="font-semibold text-gray-800">${o.user_name}</div><div class="text-sm text-gray-600 mt-1">${o.comentario || ''}</div><div class="text-xs text-indigo-700 font-medium mt-1">Calificación: ${o.calificacion}</div>`;
        wrap.appendChild(d);
    });
}

function initMiniMap(lat,lng){
    const el = qs('#modal-mini-map');
    if (!lat || !lng) { if (el) el.style.display='none'; return; }
    if (!el) return;
    el.style.display='block';
    if (mapInst){ mapInst.remove(); mapInst = null; }
    try{
        mapInst = L.map(el, { scrollWheelZoom: false }).setView([lat,lng], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(mapInst);
        L.marker([lat,lng]).addTo(mapInst);
    }catch(e){ console.warn('Leaflet init failed (maybe CDN not loaded yet)', e); }
}

function setupCalculator(servicio){
    const tipo = servicio.tipo_cotizacion || 'por_invitados';
    const price = Number(servicio.precio || 0);
    const invitadosInput = qs('#calc-invitados');
    const horasInput = qs('#calc-horas');
    const subtotalEl = qs('#calc-subtotal');
    const commissionEl = qs('#calc-commission');
    const totalEl = qs('#calc-total');
    const priceBig = qs('#modal-price-big');
    const priceNote = qs('#modal-price-note-text');

    if (tipo === 'por_invitados'){
        qs('[data-when="por_invitados"]').classList.remove('hidden');
        qs('[data-when="por_horas"]').classList.add('hidden');
    if (priceNote) priceNote.textContent = 'por invitado';
        if (invitadosInput){ invitadosInput.value = servicio.invitados_min || 1; invitadosInput.min = servicio.invitados_min || 1; invitadosInput.max = servicio.invitados_max || ''; }
    } else {
        qs('[data-when="por_invitados"]').classList.add('hidden');
        qs('[data-when="por_horas"]').classList.remove('hidden');
    if (priceNote) priceNote.textContent = 'por hora';
        if (horasInput){ horasInput.value = servicio.duracion_fija_horas || servicio.duracion_min_horas || 1; horasInput.min = servicio.duracion_min_horas || 1; horasInput.max = servicio.duracion_max_horas || 24; }
    }
    if (priceBig) priceBig.textContent = formatCurrency(price);

    function recalc(){
        let units = 1;
        if (tipo === 'por_invitados') units = Number(invitadosInput?.value || 1);
        else units = Number(horasInput?.value || 1);
        const subtotal = price * units;
        const commission = subtotal * 0.10;
        const total = subtotal + commission;
        if (subtotalEl) subtotalEl.textContent = formatCurrency(subtotal);
        if (commissionEl) commissionEl.textContent = formatCurrency(commission);
        if (totalEl) totalEl.textContent = formatCurrency(total);
    }

    invitadosInput?.addEventListener('input', recalc);
    horasInput?.addEventListener('input', recalc);
    recalc();
    // ensure the cotizar button has the correct handler (attach if present)
    attachCotizarHandler();
}

// Helper: espera hasta que un modal tenga la clase 'hidden' o hasta timeout
function waitForModalHidden(id, timeout){
    return new Promise((resolve)=>{
        const start = Date.now();
        function check(){
            const el = document.getElementById(id);
            if (!el || el.classList.contains('hidden')) return resolve(true);
            if (Date.now() - start > timeout) return resolve(false);
            setTimeout(check, 50);
        }
        check();
    });
}

function openEventoModal(){
    const eventoModal = document.getElementById('evento-modal');
    if (!eventoModal) {
        window.UI?.showModal ? window.UI.showModal({type:'error', title:'Error', message:'No se encontró el modal de evento.'}) : (window.showEvifyAlert && window.showEvifyAlert('No se encontró el modal de evento','Error'));
        return;
    }
    // show modal and prevent body scroll
    eventoModal.classList.remove('hidden');
    // ensure the evento modal sits above the servicio modal if both are visible
    try{
        eventoModal.style.zIndex = '60';
    }catch(e){}
    // log apertura modal evento
    try{ console.log('[Evify] evento-modal opened'); }catch(e){}
    try{ document.body.classList.add('overflow-hidden'); }catch(e){}
    // move floating helpers inside the modal so they are visible above overlays
    try{ if (window._evify_date_cal) eventoModal.appendChild(window._evify_date_cal); }catch(e){}
    try{ if (window._evify_time_drop) eventoModal.appendChild(window._evify_time_drop); }catch(e){}
    try{ if (window._evify_geo_drop) eventoModal.appendChild(window._evify_geo_drop); }catch(e){}
    if (typeof showNuevoEvento === 'function') showNuevoEvento();
}

// Attach the handler for the 'Cotizar servicio' button (single-source of truth)
function attachCotizarHandler(){
    const btn = document.getElementById('btn-cotizar') || qs('#btn-cotizar');
    if (!btn) return;
    if (btn._evify_attached) return;
    const handler = function(e){
        try{ e?.preventDefault?.(); e?.stopPropagation?.(); e?.stopImmediatePropagation?.(); }catch(err){}
        try{ console.log('[Evify] btn-cotizar clicked'); }catch(e){}
        if (!window.EvifyAuth) {
            const redirect = encodeURIComponent(window.location.pathname + window.location.search);
            window.location.href = '/login?redirect=' + redirect;
            return;
        }
        // Client-side defense: prevent owners or users acting as 'proveedor' from cotizing
        try{
            const svc = window._evify_selected_servicio || selectedServicio || null;
            const meta = svc && svc.meta ? svc.meta : {};
            if (meta.is_owner) {
                try{ window.showEvifyAlert && window.showEvifyAlert('No puedes cotizar tu propio servicio', 'Aviso'); }catch(e){}
                return;
            }
            if (meta.active_role === 'proveedor') {
                if (meta.viewer && meta.viewer.has_anfitrion) {
                    // prompt switch to anfitrion
                    attemptSwitchToAnfitrion();
                    return;
                } else {
                    // request role activation (go through activation flow)
                    requestRoleActivation();
                    return;
                }
            }
        }catch(e){ console.warn('cotizar precheck failed', e); }
        // guard short window to suppress global handlers
        try{ window._evify_suppress_global_clicks = Date.now() + 700; }catch(e){}
        // Instead of closing the servicio modal, open the evento modal on top so the
        // servicio modal remains visible underneath.
        try{ console.log('[Evify] opening evento modal on top of servicio'); }catch(e){}
        openEventoModal();
    };
    // Attach in capture so this handler runs before most bubble-phase global listeners.
    // Use a small debug log to trace activation in the browser console.
    btn.addEventListener('click', handler, true);
    btn._evify_attached = true;
}

function switchTab(tab){
    const tabs = qs('#modal-tabs'); if (!tabs) return;
    tabs.querySelectorAll('li').forEach(li=>{
        if (li.getAttribute('data-tab')===tab){
            li.classList.add('text-indigo-700','font-semibold');
            li.style.borderBottomWidth='2px';
            li.classList.add('border-indigo-600');
        } else {
            li.classList.remove('text-indigo-700','font-semibold','border-indigo-600');
            li.style.borderBottomWidth='0';
        }
    });
    const contents = qs('#tab-contents'); if (!contents) return;
    contents.querySelectorAll('[data-content]').forEach(c=> c.classList.toggle('hidden', c.getAttribute('data-content')!==tab));
    // when showing disponibilidad, ensure calendar is loaded for the currently selected servicio
    try{
        if (tab === 'disponibilidad') {
            // use the global selectedServicio if available
            const svc = window._evify_selected_servicio || selectedServicio || null;
            if (svc) loadAvailabilityForServicio(svc);
        }
    }catch(e){ console.warn('availability init error', e); }
}

// Fetch availability for the provided servicio and render a month calendar into the disponibilidad tab
/**
 * Load availability for a servicio and a specific month.
 * If year/month are omitted, uses current month or stored month on the root element.
 */
async function loadAvailabilityForServicio(svc, year, month){
    if (!svc) return;
    const container = qs('[data-content="disponibilidad"]');
    if (!container) return;
    // create calendar root if not present
    let calRoot = container.querySelector('#availability-calendar-root');
    if (!calRoot){
        calRoot = document.createElement('div');
        calRoot.id = 'availability-calendar-root';
        calRoot.className = 'mt-2';
        container.innerHTML = '';
        container.appendChild(calRoot);
    }

    const now = new Date();
    // prefer explicit params, else previously stored, else current month
    if (typeof year === 'undefined' || typeof month === 'undefined'){
        if (calRoot.dataset.year && calRoot.dataset.month){
            year = parseInt(calRoot.dataset.year, 10);
            month = parseInt(calRoot.dataset.month, 10);
        } else {
            year = now.getFullYear();
            month = now.getMonth();
        }
    }

    // compute start/end for the month
    const start = new Date(year, month, 1).toISOString().slice(0,10);
    const end = new Date(year, month+1, 0).toISOString().slice(0,10);

    // show a small loading state
    calRoot.innerHTML = '<div class="text-sm text-gray-500">Cargando disponibilidad...</div>';

    try{
        const res = await fetch(`/servicios/${svc.id}/availability?start=${start}&end=${end}`);
        if (!res.ok) throw new Error('network');
        const json = await res.json();
        const availability = json.availability || {};
        // store current month/year on the root for navigation persistence
        calRoot.dataset.year = year;
        calRoot.dataset.month = month;
        renderAvailabilityCalendar(calRoot, year, month, availability, svc);
    }catch(err){
        console.error('Failed to load availability', err);
        calRoot.innerHTML = '<div class="text-sm text-gray-500">No se pudo cargar la disponibilidad.</div>';
    }
}

// Render a simple month grid into the provided root. availability is a map date-> {count,status}
function renderAvailabilityCalendar(root, year, month, availability, svc){
    root.innerHTML = '';

    // header with prev/next
    const header = document.createElement('div');
    header.className = 'flex items-center justify-between mb-2';
    const btnPrev = document.createElement('button');
    btnPrev.type = 'button';
    btnPrev.className = 'px-2 py-1 rounded hover:bg-gray-100';
    btnPrev.textContent = '‹';
    const title = document.createElement('div');
    title.className = 'font-semibold';
    const monthName = new Date(year, month, 1).toLocaleString('es', { month: 'long' });
    title.textContent = `${monthName} ${year}`;
    const btnNext = document.createElement('button');
    btnNext.type = 'button';
    btnNext.className = 'px-2 py-1 rounded hover:bg-gray-100';
    btnNext.textContent = '›';
    header.appendChild(btnPrev);
    header.appendChild(title);
    header.appendChild(btnNext);
    root.appendChild(header);

    const weekDays = document.createElement('div');
    weekDays.className = 'grid grid-cols-7 gap-1 text-xs text-gray-500 mb-1';
    ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'].forEach(d=>{ const el=document.createElement('div'); el.className='text-center'; el.textContent=d; weekDays.appendChild(el); });
    root.appendChild(weekDays);

    const grid = document.createElement('div');
    grid.className = 'grid grid-cols-7 gap-1';

    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month+1, 0).getDate();
    const startIndex = (firstDay === 0) ? 6 : firstDay - 1; // convert Sun(0) to end

    // fill leading empty cells
    for(let i=0;i<startIndex;i++){ const e=document.createElement('div'); grid.appendChild(e); }

    for(let d=1; d<=daysInMonth; d++){
        const date = new Date(year, month, d);
        const ds = date.toISOString().slice(0,10);
        const info = availability[ds] || { count: 0, status: 'available' };
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'px-2 py-1 rounded text-sm text-center w-full flex flex-col items-center';
        const dayLabel = document.createElement('div'); dayLabel.textContent = d; btn.appendChild(dayLabel);

        // color by status
        if (info.status === 'full' || info.status === 'blocked_by_recovery' || info.status === 'too_soon'){
            btn.classList.add('bg-gray-200','text-gray-500');
            btn.disabled = true;
        } else if (info.status === 'partial'){
            btn.classList.add('bg-yellow-200','text-yellow-800');
        } else {
            btn.classList.add('bg-green-200','text-green-800');
        }

        // if selectable, clicking selects this date into the evento form
        if (!btn.disabled){
            btn.addEventListener('click', ()=>{
                // set evento date fields if present
                const fechaHidden = document.getElementById('evento-fecha-value');
                const fechaInput = document.getElementById('evento-fecha');
                if (fechaHidden) fechaHidden.value = ds;
                if (fechaInput){
                    const parts = ds.split('-'); // yyyy-mm-dd
                    fechaInput.value = `${parts[2]}/${parts[1]}/${parts[0]}`;
                }
                // open evento modal on top so user can continue
                try{ openEventoModal(); }catch(e){}
            });
        }

        // show small capacity note
        if (info.count && info.count > 0){
            const badge = document.createElement('div'); badge.className = 'text-xs'; badge.style.fontSize='10px'; badge.textContent = info.count + '/' + (svc.eventos_simultaneos || 1);
            btn.appendChild(badge);
        }

        grid.appendChild(btn);
    }

    // fill trailing cells
    const totalCells = startIndex + daysInMonth;
    const trailing = (7 * Math.ceil(totalCells / 7)) - totalCells;
    for(let i=0;i<trailing;i++){ const e=document.createElement('div'); grid.appendChild(e); }

    root.appendChild(grid);

    // legend
    const legend = document.createElement('div'); legend.className = 'mt-3 text-xs text-gray-600';
    legend.innerHTML = '<span class="inline-block w-3 h-3 bg-green-200 rounded-full mr-1 align-middle"></span> Disponible &nbsp; <span class="inline-block w-3 h-3 bg-yellow-200 rounded-full mr-1 align-middle"></span> Cupo parcial &nbsp; <span class="inline-block w-3 h-3 bg-gray-200 rounded-full mr-1 align-middle"></span> No disponible';
    root.appendChild(legend);

    // wire prev/next buttons
    btnPrev.addEventListener('click', ()=>{
        const prev = new Date(year, month-1, 1);
        loadAvailabilityForServicio(svc, prev.getFullYear(), prev.getMonth());
    });
    btnNext.addEventListener('click', ()=>{
        const next = new Date(year, month+1, 1);
        loadAvailabilityForServicio(svc, next.getFullYear(), next.getMonth());
    });
}

function bindCards(){
    document.addEventListener('click', (ev) => {
        const card = ev.target.closest('[data-service-id]');
        if (!card) return;
        const id = card.getAttribute('data-service-id');
        if (!id) return;
        fetch(`/servicios/${id}.json`).then(r=>r.json()).then(data=>{
            const svc = data.servicio || {};
            // keep a reference to the currently opened servicio so other flows (cotizar) can use it
            // Attach zonas data returned by the API so downstream flows can access coverage zones
            svc.zonas = data.zonas || [];
            selectedServicio = svc;
            window._evify_selected_servicio = svc;
            servicioNombre.textContent = svc.nombre || '';
            servicioCategoria.textContent = svc.categoria || '';
            servicioDescripcion.textContent = svc.descripcion || '';
            qs('#modal-price-big').textContent = formatCurrency(svc.precio || 0);
qs('#modal-price-note-text').textContent = svc.tipo_cotizacion === 'por_horas' ? 'por hora' : (svc.tipo_cotizacion === 'por_invitados' ? 'por invitado' : '');
            // provider block (card) values
            // empresa element in card and profile photo
            const provEmpresaElLocal = qs('#modal-provider-empresa'); if (provEmpresaElLocal) provEmpresaElLocal.textContent = data.provider?.perfil?.empresa || data.provider?.name || '';
            const provFotoElLocal = qs('#modal-provider-foto'); if (provFotoElLocal) {
                const foto = data.provider?.perfil?.foto_empresa || '';
                // build placeholder data URI from inline SVG (encode at runtime)
                const svg = window._evify_provider_placeholder_svg || '';
                const placeholderData = svg ? ('data:image/svg+xml;utf8,' + encodeURIComponent(svg)) : '';
                const srcToUse = foto || placeholderData;
                provFotoElLocal.src = srcToUse;
                provFotoElLocal.alt = data.provider?.perfil?.empresa || data.provider?.name || 'Proveedor';
                provFotoElLocal.style.display = 'block';
                try{ provFotoElLocal.loading = 'lazy'; provFotoElLocal.decoding = 'async'; }catch(e){}
                // start hidden (opacity 0) and fade in when loaded
                try{ provFotoElLocal.style.opacity = '0'; }catch(e){}
                provFotoElLocal.onload = function(){ try{ provFotoElLocal.style.opacity = '1'; }catch(e){} };
                // fallback in case onload doesn't fire (cached images)
                setTimeout(()=>{ try{ provFotoElLocal.style.opacity = '1'; }catch(e){} }, 250);
            }
            const provTelefonoEl = qs('#modal-provider-telefono'); if (provTelefonoEl) provTelefonoEl.textContent = data.provider?.telefono || data.provider?.perfil?.contacto_telefono || '';
            const provEmailEl = qs('#modal-provider-email'); if (provEmailEl) provEmailEl.textContent = data.provider?.email || '';
            const provWebEl = qs('#modal-provider-web'); if (provWebEl) { provWebEl.href = data.provider?.perfil?.sitio_web || '#'; provWebEl.textContent = data.provider?.perfil?.sitio_web || ''; }

                // Características tab
                const caracteristicasEl = qs('#modal-caracteristicas');
                if (caracteristicasEl) {
                    let html = '';
                    // Límite mínimo y máximo (horas o invitados)
                    if (svc.tipo_cotizacion === 'por_horas') {
                        html += `<div><strong>Límite de horas:</strong> ${svc.duracion_min_horas ?? '-'} a ${svc.duracion_max_horas ?? '-'} horas</div>`;
                    } else if (svc.tipo_cotizacion === 'por_invitados') {
                        html += `<div><strong>Límite de invitados:</strong> ${svc.invitados_min ?? '-'} a ${svc.invitados_max ?? '-'} invitados</div>`;
                    }

                    // Anticipación para reservas
                    if (svc.anticipacion_valor && svc.anticipacion_unidad) {
                        html += `<div><strong>Anticipación requerida:</strong> ${svc.anticipacion_valor} ${svc.anticipacion_unidad}</div>`;
                    }

                    // Recuperación entre eventos
                    if (svc.recuperacion_valor && svc.recuperacion_unidad) {
                        html += `<div><strong>Recuperación entre eventos:</strong> ${svc.recuperacion_valor} ${svc.recuperacion_unidad}</div>`;
                    }


                    // Estado del servicio
                    if (svc.estado) {
                        html += `<div><strong>Estado:</strong> ${svc.estado}</div>`;
                    }

                    // Nota: se omiten campos de calificación, total de reservas y eventos simultáneos

                    // Incluye transporte
                    html += `<div><strong>Incluye transporte:</strong> ${svc.incluye_transporte ? 'Sí' : 'No'}</div>`;

                    // Si el servicio es por invitados, mostrar duración fija del evento
                    if (svc.tipo_cotizacion === 'por_invitados' && svc.duracion_fija_horas) {
                        html += `<div><strong>Duración fija del evento:</strong> ${svc.duracion_fija_horas} horas</div>`;
                    }

                    // Zonas de cobertura: mostrar direcciones separadas por coma
                    try {
                        console.log('[Evify] zonas for servicio', data.zonas);
                        if (data.zonas && data.zonas.length) {
                            const addresses = data.zonas.map(z => z.direccion).filter(Boolean);
                            if (addresses.length) {
                                html += `<div><strong>Zonas de cobertura:</strong> ${addresses.join(', ')}</div>`;
                            } else {
                                html += `<div><strong>Zonas de cobertura:</strong> No hay direcciones registradas.</div>`;
                            }
                        } else {
                            html += `<div><strong>Zonas de cobertura:</strong> No hay zonas registradas.</div>`;
                        }
                    } catch (e) {
                        // if something goes wrong, don't break the rest of the details
                        console.warn('Error mostrando zonas de cobertura', e);
                        html += `<div><strong>Zonas de cobertura:</strong> No disponibles.</div>`;
                    }

                    caracteristicasEl.innerHTML = html;
                }
            populateCarousel(data.images || []);
            populateOpinions(data.opiniones || []);
            // Se eliminó la calculadora dinámica, no llamar a setupCalculator
            const zona = (data.zonas && data.zonas.length) ? data.zonas[0] : null;
            if (zona) initMiniMap(zona.lat, zona.lng);
            switchTab('proveedor');
            openModal();

            // Ensure cotizar button has its handler attached
            attachCotizarHandler();
            // attach meta from server so client can decide owner/role behavior
            try{
                svc.meta = data.meta || {};
                // Update Cotizar button state based on server-provided meta (owner / active role)
                const meta = svc.meta || {};
                const btn = document.getElementById('btn-cotizar');
                const ex = document.getElementById('modal-cotizar-exception');
                function setDisabled(message){ if (btn){ btn.disabled = true; btn.classList.add('opacity-60','cursor-not-allowed'); } if (ex) ex.textContent = message || ''; }
                function setEnabled(){ if (btn){ btn.disabled = false; btn.classList.remove('opacity-60','cursor-not-allowed'); btn.textContent = 'Cotizar servicio'; } if (ex) ex.textContent = ''; }

                if (meta.is_owner) {
                    setDisabled('No puedes cotizar tu propio servicio.');
                    if (btn) btn.textContent = 'No puedes cotizar';
                } else if (window.EvifyAuth && meta.active_role === 'proveedor') {
                    if (meta.viewer && meta.viewer.has_anfitrion) {
                        setDisabled('Estás en modo proveedor. Cambia a anfitrión para cotizar.');
                        if (btn) btn.textContent = 'Cambiar a anfitrión para cotizar';
                        if (ex) ex.innerHTML = '<div class="mt-2"><button id="modal-switch-role" class="w-full px-3 py-2 rounded-md border text-sm">Cambiar a anfitrión</button></div>';
                        const sw = document.getElementById('modal-switch-role'); if (sw) sw.addEventListener('click', function(e){ e.preventDefault(); attemptSwitchToAnfitrion(); });
                    } else {
                        setDisabled('Debes activar modo anfitrión para cotizar.');
                        if (btn) btn.textContent = 'Activar modo anfitrión';
                        if (ex) ex.innerHTML = '<div class="mt-2"><button id="modal-activate-role" class="w-full px-3 py-2 rounded-md border text-sm">Activar modo anfitrión</button></div>';
                        const act = document.getElementById('modal-activate-role'); if (act) act.addEventListener('click', function(e){ e.preventDefault(); requestRoleActivation(); });
                    }
                } else {
                    setEnabled();
                }
            }catch(e){ console.warn('Failed updating cotizar button state', e); }
    }).catch(err=>{ console.error(err); window.showEvifyAlert && window.showEvifyAlert('No se pudo cargar el servicio','Error'); });
    });
}

document.addEventListener('DOMContentLoaded', () => {

    // Scoped listener helper (shared between servicio-modal and evento-modal)
    function attachModalScopedListener(modalEl, closeFn){
        if (!modalEl || modalEl._evify_scoped) return;
        const handler = function(e){
            try{
                if (e.target === modalEl || e.target.closest('[data-modal-close]')){
                    e.stopImmediatePropagation();
                    e.preventDefault && e.preventDefault();
                    closeFn();
                    return;
                }
            }catch(err){ /* ignore */ }
        };
        modalEl.addEventListener('click', handler, true);
        modalEl._evify_scoped = true;
    }

    const servicioModalEl = document.getElementById('servicio-modal');
    if (servicioModalEl) {
        modal = servicioModalEl;
        dialog = document.getElementById('servicio-modal-dialog');
        carousel = document.getElementById('modal-carousel');
        servicioNombre = document.getElementById('modal-servicio-nombre');
        servicioCategoria = document.getElementById('modal-servicio-categoria');
        servicioDescripcion = document.getElementById('modal-servicio-descripcion');
        // new provider card elements
        provEmpresaEl = document.getElementById('modal-provider-empresa');
        provFotoEl = document.getElementById('modal-provider-foto');
        // Inline SVG placeholder (small gray avatar). We'll encode at runtime so it's safe as a data URI.
        window._evify_provider_placeholder_svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' width='80' height='80'>" +
            "<rect fill='%23e5e7eb' width='24' height='24'/>" +
            "<path fill='%239ca3af' d='M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4 0-8 2-8 4v2h16v-2c0-2-4-4-8-4z'/>" +
            "</svg>";
        provTelefonoEl = document.getElementById('modal-provider-telefono');
        provEmailEl = document.getElementById('modal-provider-email');
        provWebEl = document.getElementById('modal-provider-web');
        thumbsContainer = document.getElementById('modal-thumbs');

        // close handlers (buttons/overlays inside the modal)
        modal.querySelectorAll('[data-modal-close]').forEach(b => b.addEventListener('click', closeModal));

        // Attach the shared scoped listener for this servicio modal
        attachModalScopedListener(modal, closeModal);
        // Capturing listener to suppress global click handlers briefly when opening the evento modal.
        // Some parts of the app attach document-level click handlers that may close modals; to avoid a
        // race where the same click that opens the evento modal causes another handler to run and
        // close it immediately, we add a capture-phase guard. Set
        // window._evify_suppress_global_clicks = timestamp_until_when to enable suppression.
        document.addEventListener('click', function(e){
            try{
                if (window._evify_suppress_global_clicks && Date.now() < window._evify_suppress_global_clicks){
                    // prevent other listeners from seeing this click
                    e.stopImmediatePropagation();
                }
            }catch(err){}
        }, true); // use capture so we run before other listeners
        // keyboard escape
        document.addEventListener('keydown', (e)=>{ if (e.key==='Escape') closeModal(); });

        // carousel next/prev
        qs('#carousel-next')?.addEventListener('click', nextImage);
        qs('#carousel-prev')?.addEventListener('click', prevImage);

        // tabs
        qs('#modal-tabs')?.querySelectorAll('li')?.forEach(li=> li.addEventListener('click', ()=> switchTab(li.getAttribute('data-tab'))));

        bindCards();

        // Ensure the cotizar handler is attached even when modal is rendered statically
        // or opened by other flows. This prevents cases where the button exists but
        // no one bound the click (timing/race conditions).
        try{ attachCotizarHandler(); }catch(e){ /* non-fatal */ }
    }

    // --- Mobile niceties: use native date/time inputs on touch devices ---
    (function(){
        const isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints && navigator.maxTouchPoints > 0);
        if (!isTouch) return;
        // Replace visible date input with native date picker and keep hidden value in sync
        try{
            const fechaInput = document.getElementById('evento-fecha');
            const fechaHidden = document.getElementById('evento-fecha-value');
            if (fechaInput && fechaHidden) {
                const nativeDate = document.createElement('input');
                nativeDate.type = 'date';
                nativeDate.id = 'evento-fecha-native';
                nativeDate.className = fechaInput.className;
                // initialize if we have a value
                if (fechaHidden.value) nativeDate.value = fechaHidden.value;
                nativeDate.addEventListener('change', (e)=>{
                    fechaHidden.value = e.target.value;
                    // update the visible formatted text for any remaining UI
                    const parts = (e.target.value || '').split('-');
                    if (parts.length===3) fechaInput.value = `${parts[2]}/${parts[1]}/${parts[0]}`;
                });
                fechaInput.parentNode.replaceChild(nativeDate, fechaInput);
            }
        }catch(e){}
        try{
            const horaInput = document.getElementById('evento-hora');
            const horaHidden = document.getElementById('evento-hora-hidden');
            if (horaInput && horaHidden) {
                const nativeTime = document.createElement('input');
                nativeTime.type = 'time';
                nativeTime.id = 'evento-hora-native';
                nativeTime.className = horaInput.className;
                nativeTime.addEventListener('change', (e)=>{ if (horaHidden) horaHidden.value = e.target.value; if (horaInput) horaInput.value = e.target.value; });
                horaInput.parentNode.replaceChild(nativeTime, horaInput);
            }
        }catch(e){}
    })();

    // Attach scoped listener for evento-modal as well (if present in DOM)
    const eventoModalEl = document.getElementById('evento-modal');
    if (eventoModalEl) attachModalScopedListener(eventoModalEl, function(){
        try{ closeEventoModal(); }catch(e){ eventoModalEl.classList.add('hidden'); }
    });

    // Load user's existing eventos into the seleccionar tab
    async function loadUserEventos(){
        try{
            const res = await fetch('/eventos');
            if (!res.ok) return;
            const data = await res.json();
            const lista = document.getElementById('eventos-lista');
            if (!lista) return;
            lista.innerHTML = '';
            // Filter: only show events with estado === 'encurso'
            const eventos = (data.eventos || []).filter(ev => (ev.estado || '').toString() === 'encurso');

            // If many events (>5) enable a scrollbar inside the list to avoid modal growing indefinitely
            if (eventos.length > 5){
                lista.style.maxHeight = '40vh';
                lista.style.overflowY = 'auto';
                lista.style.paddingRight = '8px';
            } else {
                lista.style.maxHeight = '';
                lista.style.overflowY = '';
                lista.style.paddingRight = '';
            }

            eventos.forEach(ev => {
                const addr = ev.direccion ? (' · ' + ev.direccion) : '';
                const item = document.createElement('div');
                item.className = 'w-full flex items-center justify-between px-3 py-2 rounded-lg border bg-gray-50 hover:bg-blue-50';

                const infoBtn = document.createElement('button');
                infoBtn.type = 'button';
                infoBtn.className = 'text-left flex-1';
                infoBtn.innerHTML = `<div class="font-semibold">${escapeHtml(ev.nombre_evento)}</div><div class="text-xs text-gray-500">${ev.fecha_evento} ${ev.hora_evento || ''}${addr}</div>`;
                infoBtn.addEventListener('click', ()=>{
                    // Seleccionar este evento y abrir modal de cotización
                    try{ document.getElementById('evento-modal').classList.add('hidden'); }catch(e){}
                    const servicio = window._evify_selected_servicio || selectedServicio || null;
                    if (!servicio) {
                        console.warn('[Evify] no servicio selected for cotizacion - falling back to sample');
                        const fallback = { nombre: 'Servicio no seleccionado', categoria: '-', precio: 0, tipo_cotizacion: 'por_invitados' };
                        if (typeof mostrarCotizacionModal === 'function') mostrarCotizacionModal({ id_evento: ev.id_evento || ev.id, nombre: ev.nombre_evento, fecha: ev.fecha_evento }, fallback);
                        return;
                    }
                    const evento = {
                        id_evento: ev.id_evento || ev.id || null,
                        nombre: ev.nombre_evento,
                        fecha: ev.fecha_evento,
                        hora: ev.hora_evento,
                        direccion: ev.direccion,
                        latitud: ev.latitud_evento || ev.latitud || null,
                        longitud: ev.longitud_evento || ev.longitud || null
                    };
                    if (typeof mostrarCotizacionModal === 'function') {
                        mostrarCotizacionModal(evento, servicio);
                    }
                });

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'ml-3 text-red-500 hover:text-red-700 evento-delete';
                delBtn.title = 'Eliminar evento';
                delBtn.setAttribute('data-evento-id', ev.id_evento || ev.id);
                // replace trash icon with a simpler red X-in-circle icon
                delBtn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9" stroke="currentColor" fill="rgba(239,68,68,0.06)"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6M9 9l6 6" stroke="currentColor"/></svg>`;
                delBtn.addEventListener('click', (e)=>{
                    e.stopPropagation();
                    const id = delBtn.getAttribute('data-evento-id');
                    showConfirmDelete(id, ev.nombre_evento);
                });

                item.appendChild(infoBtn);
                item.appendChild(delBtn);
                lista.appendChild(item);
            });
        }catch(e){ console.error('No se pudieron cargar eventos', e); }
    }

    // expose loader so other inline scripts can refresh the eventos list
    try{ window.loadUserEventos = loadUserEventos; }catch(e){ console.warn('Could not expose loadUserEventos', e); }

    /**
     * showEventCreatedModal
     * If a DOM element with id 'evify-event-created-modal' exists, show it with animation and
     * return a Promise that resolves when the user closes the modal (or after a short timeout).
     * Accepts an optional payload with { nombre_evento, fecha_evento, hora_evento } to display.
     */
    function showEventCreatedModal(payload){
        return new Promise((resolve)=>{
            const m = document.getElementById('evify-event-created-modal');
            if (!m) return resolve(false);
            const title = m.querySelector('.evify-created-title');
            const msg = m.querySelector('.evify-created-message');
            if (title && payload && payload.nombre_evento) title.textContent = payload.nombre_evento;
            if (msg){
                const parts = [];
                if (payload && payload.fecha_evento) parts.push(payload.fecha_evento);
                if (payload && payload.hora_evento) parts.push(payload.hora_evento);
                msg.textContent = parts.join(' ');
            }
            const backdrop = m.querySelector('.evify-backdrop');
            const panel = m.querySelector('.evify-modal-panel');
            m.classList.remove('hidden');
            if (backdrop) backdrop.classList.remove('evify-show');
            if (panel) panel.classList.remove('evify-show');
            requestAnimationFrame(()=>{ if (backdrop) backdrop.classList.add('evify-show'); if (panel) panel.classList.add('evify-show'); });
            // wire the single action button (volver) — modal will auto-close after timeout if user doesn't act
            const volver = m.querySelector('[data-evify-created-volver]');
            function cleanup(){
                if (panel) panel.classList.remove('evify-show');
                if (backdrop) backdrop.classList.remove('evify-show');
                setTimeout(()=>{ try{ m.classList.add('hidden'); }catch(e){} }, 260);
            }
            if (volver){
                volver.onclick = function(){ cleanup(); try{ if (typeof showSeleccionarEvento === 'function') showSeleccionarEvento(); }catch(e){} resolve('volver'); };
            } else {
                // if button not present, just auto-resolve after timeout
                console.warn('showEventCreatedModal: volver button not found');
            }
            // auto resolve after 4s to avoid blocking if user doesn't interact
            const auto = setTimeout(()=>{ cleanup(); resolve('timeout'); }, 4000);
            // clear auto when user interacts
            if (volver) volver.addEventListener('click', ()=>{ clearTimeout(auto); });
        });
    }
    try{ window.showEventCreatedModal = showEventCreatedModal; }catch(e){ console.warn('Could not expose showEventCreatedModal', e); }

    // Show confirm delete modal and store selected id (animated)
    function showConfirmDelete(id, nombre){
        const m = document.getElementById('confirm-delete-modal');
        if (!m) return;
        m.dataset.eventId = id;
    const txt = document.getElementById('confirm-delete-text');
    const nameSpan = document.getElementById('confirm-delete-name');
    if (nameSpan) nameSpan.textContent = nombre || 'este evento';
    if (txt && !nameSpan) txt.textContent = `¿Deseas eliminar el evento "${nombre}"? Esta acción no se puede deshacer.`;
        const backdrop = m.querySelector('.evify-backdrop');
        const panel = m.querySelector('.evify-modal-panel');
        const icon = document.getElementById('confirm-delete-icon');
        // show container
        m.classList.remove('hidden');
        // ensure start state
        if (backdrop) backdrop.classList.remove('evify-show');
        if (panel) panel.classList.remove('evify-show');
        if (icon) icon.classList.remove('evify-pop');
        // trigger animation next frame
        requestAnimationFrame(()=>{
            if (backdrop) backdrop.classList.add('evify-show');
            if (panel) panel.classList.add('evify-show');
            if (icon) {
                // small pop after panel begins
                setTimeout(()=>{ try{ icon.classList.add('evify-pop'); }catch(e){} }, 50);
            }
        });
    }

    function hideConfirmDelete(){
        const m = document.getElementById('confirm-delete-modal'); if (!m) return; 
        const backdrop = m.querySelector('.evify-backdrop');
        const panel = m.querySelector('.evify-modal-panel');
        const icon = document.getElementById('confirm-delete-icon');
        if (panel) panel.classList.remove('evify-show');
        if (backdrop) backdrop.classList.remove('evify-show');
        if (icon) icon.classList.remove('evify-pop');
        // wait for transition to finish before hiding
        setTimeout(()=>{ try{ m.classList.add('hidden'); m.dataset.eventId = ''; }catch(e){} }, 260);
    }

    function showBlockedDelete(reason){
        const m = document.getElementById('blocked-delete-modal'); if (!m) return; 
        const t = document.getElementById('blocked-delete-text'); if (t && reason) t.textContent = reason;
        const backdrop = m.querySelector('.evify-backdrop');
        const panel = m.querySelector('.evify-modal-panel');
        const icon = document.getElementById('blocked-delete-icon');
        m.classList.remove('hidden');
        if (backdrop) backdrop.classList.remove('evify-show');
        if (panel) panel.classList.remove('evify-show');
        if (icon) icon.classList.remove('evify-pop');
        requestAnimationFrame(()=>{
            if (backdrop) backdrop.classList.add('evify-show');
            if (panel) panel.classList.add('evify-show');
            if (icon) setTimeout(()=>{ try{ icon.classList.add('evify-pop'); }catch(e){} }, 50);
        });
    }

    function hideBlockedDelete(){
        const m = document.getElementById('blocked-delete-modal'); if (!m) return;
        const backdrop = m.querySelector('.evify-backdrop');
        const panel = m.querySelector('.evify-modal-panel');
        const icon = document.getElementById('blocked-delete-icon');
        if (panel) panel.classList.remove('evify-show');
        if (backdrop) backdrop.classList.remove('evify-show');
        if (icon) icon.classList.remove('evify-pop');
        setTimeout(()=>{ try{ m.classList.add('hidden'); }catch(e){} }, 260);
    }

    // Wire confirm delete button (delegate to the modal's yes button)
    const confirmYes = document.getElementById('confirm-delete-yes');
    if (confirmYes){
        confirmYes.addEventListener('click', async function(){
            const m = document.getElementById('confirm-delete-modal');
            if (!m) return;
            const id = m.dataset.eventId;
            if (!id) return hideConfirmDelete();
            // CSRF
            const tokenMeta = document.querySelector('meta[name="csrf-token"]');
            const headers = { 'Content-Type': 'application/json' };
            if (tokenMeta) headers['X-CSRF-TOKEN'] = tokenMeta.content;
            try{
                const res = await fetch('/eventos/' + encodeURIComponent(id), { method: 'DELETE', headers });
                if (res.status === 200 || res.status === 204){
                    hideConfirmDelete();
                    try{ await loadUserEventos(); }catch(e){}
                    // Also refresh anfitrión dashboard grid if present and notify listeners
                    try{ if (window.loadAnfitrionEventos) await window.loadAnfitrionEventos(); }catch(e){ console.warn('Could not refresh anfitrion grid after delete', e); }
                    try{ window.dispatchEvent(new CustomEvent('evify:eventoDeleted', { detail: { id: id } })); }catch(e){}
                } else if (res.status === 409){
                    // blocked by solicitudes
                    hideConfirmDelete();
                    const json = await res.json().catch(()=>null);
                    const reason = (json && json.message) ? json.message : 'Este evento tiene solicitudes en curso y no puede eliminarse.';
                    showBlockedDelete(reason);
                } else if (res.status === 401){
                    window.location.href = '/login';
                } else {
                    const txt = await res.text().catch(()=>null);
                    console.error('Delete evento failed', res.status, txt);
                    hideConfirmDelete();
                    showBlockedDelete('No se pudo eliminar el evento. Inténtalo nuevamente.');
                }
            }catch(err){ console.error('Network error deleting evento', err); hideConfirmDelete(); showBlockedDelete('Error de red al eliminar el evento'); }
        });
    }
    // expose helpers to global scope so inline onclick handlers in the Blade template can call them
    try{ window.showConfirmDelete = showConfirmDelete; window.hideConfirmDelete = hideConfirmDelete; window.showBlockedDelete = showBlockedDelete; window.hideBlockedDelete = hideBlockedDelete; }catch(e){}

    // helper
    function escapeHtml(unsafe){ return String(unsafe||'').replace(/[&<>"]/g, c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;' }[c])); }

    // Bind create event form submit
    const eventoForm = document.getElementById('form-nuevo-evento');
    if (eventoForm){
        eventoForm.addEventListener('submit', async function(e){
            e.preventDefault();
            // Guard against duplicate submit handlers firing or double submissions
            if (eventoForm._evify_submitting) return;
            eventoForm._evify_submitting = true;
            const btnCrear = document.getElementById('btn-crear-evento');
            if (btnCrear) { btnCrear.disabled = true; btnCrear.classList.add('opacity-60','cursor-not-allowed'); }
            const nombre = document.getElementById('evento-nombre')?.value;
            const descripcion = document.getElementById('evento-descripcion')?.value;
            const fecha = document.getElementById('evento-fecha-value')?.value;
            const hora = document.getElementById('evento-hora-hidden')?.value;
            const direccion = document.getElementById('evento-direccion')?.value;
            const latitud = document.getElementById('evento-latitud')?.value;
            const longitud = document.getElementById('evento-longitud')?.value;
            // Client-side guard: prevent creating events with a past date
            function parseYMD(s){ if (!s) return null; const parts = s.split('-'); if (parts.length!==3) return null; const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2])); d.setHours(0,0,0,0); return d; }
            const selDate = parseYMD(fecha);
            const today = new Date(); today.setHours(0,0,0,0);
            if (!selDate || selDate < today){
                const msg = 'La fecha del evento no puede ser anterior a hoy.';
                try{ window.UI && window.UI.toast && window.UI.toast({ type:'error', message: msg }); }catch(e){}
                window.showEvifyAlert && window.showEvifyAlert(msg, 'Aviso');
                return;
            }

            const tokenMeta = document.querySelector('meta[name="csrf-token"]');
            const headers = { 'Content-Type':'application/json' };
            if (tokenMeta) headers['X-CSRF-TOKEN'] = tokenMeta.content;
            // If lat/lng are not available (address not resolved), show friendly alert and abort
            if (!latitud || !longitud){
                const msg = 'Dirección no válida, agrega una dirección válida';
                try{ window.UI && window.UI.toast && window.UI.toast({ type:'error', message: msg }); }catch(e){}
                window.showEvifyAlert && window.showEvifyAlert(msg, 'Error');
                return;
            }
            try{
                const res = await fetch('/eventos', {
                    method:'POST',
                    headers,
                    body: JSON.stringify({
                        nombre_evento:nombre,
                        descripcion,
                        fecha_evento:fecha,
                        hora_evento:hora,
                        direccion,
                        latitud_evento: latitud,
                        longitud_evento: longitud
                    })
                });
                if (res.status===201){
                    const data = await res.json();
                    // refresh list and show seleccionar tab
                    await loadUserEventos();
                    // show animated created confirmation if available
                    try{ if (window.showEventCreatedModal) await window.showEventCreatedModal(data.evento || {}); }catch(e){}
                    // switch to seleccionar tab if available
                    try{ showSeleccionarEvento(); }catch(e){}
                } else if (res.status===422){
                    const json = await res.json();
                    window.showEvifyAlert && window.showEvifyAlert('Errores: ' + JSON.stringify(json.errors || json), 'Errores');
                } else if (res.status===401){
                    window.location.href = '/login';
                } else {
                    const text = await res.text();
                    console.error('error creating evento', text);
                }
            }catch(err){ console.error(err); window.showEvifyAlert && window.showEvifyAlert('No se pudo crear el evento','Error'); }
            finally {
                eventoForm._evify_submitting = false;
                if (btnCrear) { btnCrear.disabled = false; btnCrear.classList.remove('opacity-60','cursor-not-allowed'); }
            }
        });
    }

    // initial load
    loadUserEventos();

    // FAVORITES: delegated handler for favorite (heart) buttons on service cards
    // Behavior: optimistic toggle UI, POST to /favoritos/toggle with { service_id }
    document.addEventListener('click', async function(e){
        const btn = e.target.closest('[data-fav-btn]');
        if (!btn) return;
        e.stopPropagation();
        e.preventDefault && e.preventDefault();
        // Find service id container
        const card = btn.closest('[data-service-id]');
        if (!card) return;
        const serviceId = card.getAttribute('data-service-id');
        if (!serviceId) return;

        // If not authenticated, redirect to login
        if (!window.EvifyAuth) {
            const redirect = encodeURIComponent(window.location.pathname + window.location.search);
            window.location.href = '/login?redirect=' + redirect;
            return;
        }

        // Toggle UI optimistically
        const wasFav = btn.classList.contains('text-red-500') || btn.dataset.favorito === '1';
        // apply visual state (optimistic)
        if (wasFav){
            btn.classList.remove('text-red-500');
            btn.classList.add('text-gray-400');
            btn.dataset.favorito = '0';
            btn.classList.remove('is-fav');
        } else {
            btn.classList.remove('text-gray-400');
            btn.classList.add('text-red-500');
            btn.dataset.favorito = '1';
            // mark as fav and play pop animation
            btn.classList.add('is-fav');
            // restart animation
            try{ btn.classList.remove('pop'); void btn.offsetWidth; btn.classList.add('pop'); setTimeout(()=>btn.classList.remove('pop'), 420); }catch(e){}
        }

        // Send request to server (assumption: POST /favoritos/toggle returns JSON { favorito: true|false })
        try{
            const tokenMeta = document.querySelector('meta[name="csrf-token"]');
            const headers = { 'Content-Type':'application/json' };
            if (tokenMeta) headers['X-CSRF-TOKEN'] = tokenMeta.content;
            const res = await fetch('/favoritos/toggle', { method: 'POST', headers, body: JSON.stringify({ service_id: serviceId }) });
            if (!res.ok) {
                // revert UI and show feedback
                if (wasFav){ btn.classList.remove('text-gray-400'); btn.classList.add('text-red-500'); btn.dataset.favorito = '1'; }
                else { btn.classList.remove('text-red-500'); btn.classList.add('text-gray-400'); btn.dataset.favorito = '0'; }
                const txt = await res.text().catch(()=>null);
                console.error('Error toggling favorito', res.status, txt);
                window.UI?.toast?.({ type:'error', message: 'No se pudo actualizar favoritos' }) || (window.showEvifyAlert && window.showEvifyAlert('No se pudo actualizar favoritos','Error'));
                return;
            }
            const json = await res.json().catch(()=>null);
            // If backend indicates final state, apply it (keeps in sync)
            if (json && typeof json.favorito !== 'undefined'){
                if (json.favorito){ btn.classList.add('text-red-500'); btn.classList.remove('text-gray-400'); btn.dataset.favorito = '1'; btn.classList.add('is-fav'); }
                else { btn.classList.remove('text-red-500'); btn.classList.add('text-gray-400'); btn.dataset.favorito = '0'; btn.classList.remove('is-fav'); }
            }
        }catch(err){
            // network error: revert visual
            if (wasFav){ btn.classList.remove('text-gray-400'); btn.classList.add('text-red-500'); btn.dataset.favorito = '1'; btn.classList.add('is-fav'); }
            else { btn.classList.remove('text-red-500'); btn.classList.add('text-gray-400'); btn.dataset.favorito = '0'; btn.classList.remove('is-fav'); }
            console.error('Network error toggling favorito', err);
            window.UI?.toast?.({ type:'error', message: 'Error de red al actualizar favoritos' }) || (window.showEvifyAlert && window.showEvifyAlert('Error de red al actualizar favoritos','Error'));
        }
    }, true);
    // --- Custom datepicker (no external libs) ---
    (function(){
        const fechaInput = document.getElementById('evento-fecha');
        const fechaHidden = document.getElementById('evento-fecha-value');
        if (fechaInput && fechaHidden) {
            const cal = document.createElement('div');
            cal.className = 'bg-white rounded-lg shadow-lg p-2 z-50';
            // position fixed so coordinates are always viewport-based and don't get affected by parent stacking
            cal.style.position = 'fixed';
            cal.style.display = 'none';
            cal.style.pointerEvents = 'none';
            // expose for modal close cleanup
            window._evify_date_cal = cal;
            // append into the evento modal container when possible to avoid covering modal controls
            const _evify_modal_wrap = document.getElementById('evento-modal') || document.body;
            cal.style.zIndex = '60';
            _evify_modal_wrap.appendChild(cal);

            let current = new Date();

            function formatDisplayDate(d){
                const dd = String(d.getDate()).padStart(2,'0');
                const mm = String(d.getMonth()+1).padStart(2,'0');
                const yyyy = d.getFullYear();
                return `${dd}/${mm}/${yyyy}`;
            }
            function formatValueDate(d){
                const dd = String(d.getDate()).padStart(2,'0');
                const mm = String(d.getMonth()+1).padStart(2,'0');
                const yyyy = d.getFullYear();
                return `${yyyy}-${mm}-${dd}`;
            }

            function renderCalendar(date){
                const year = date.getFullYear();
                const month = date.getMonth();
                const firstDay = new Date(year, month, 1).getDay();
                const days = new Date(year, month+1, 0).getDate();
                let html = `<div class="flex items-center justify-between px-2 mb-2">
                    <button type="button" data-action="prev" class="px-2 py-1 rounded hover:bg-gray-100">‹</button>
                    <div class="font-semibold">${date.toLocaleString('es', {month:'long'})} ${year}</div>
                    <button type="button" data-action="next" class="px-2 py-1 rounded hover:bg-gray-100">›</button>
                </div>`;
                html += `<div class="grid grid-cols-7 gap-1 text-xs text-gray-500 mb-1"><div class='text-center'>Lun</div><div class='text-center'>Mar</div><div class='text-center'>Mié</div><div class='text-center'>Jue</div><div class='text-center'>Vie</div><div class='text-center'>Sáb</div><div class='text-center'>Dom</div></div>`;
                html += `<div class="grid grid-cols-7 gap-1">`;
                const startIndex = (firstDay === 0) ? 6 : firstDay - 1; // convert Sun(0) to end
                let day = 1;
                for(let i=0;i<42;i++){
                    if(i<startIndex || day>days){ html += `<div></div>`; }
                    else{
                        html += `<button type="button" data-day="${day}" class="px-2 py-1 rounded hover:bg-blue-100 text-center">${day}</button>`;
                        day++;
                    }
                }
                html += `</div>`;
                cal.innerHTML = html;

                cal.querySelectorAll('button[data-action]').forEach(b=> b.addEventListener('click', (e)=>{
                    e.stopPropagation();
                    if (b.getAttribute('data-action')==='prev') current = new Date(current.getFullYear(), current.getMonth()-1, 1);
                    else current = new Date(current.getFullYear(), current.getMonth()+1, 1);
                    renderCalendar(current);
                }));
                cal.querySelectorAll('button[data-day]').forEach(b=> b.addEventListener('click', (e)=>{
                    e.stopPropagation();
                    const d = Number(b.getAttribute('data-day'));
                    const selected = new Date(current.getFullYear(), current.getMonth(), d);
                    fechaInput.value = formatDisplayDate(selected);
                    fechaHidden.value = formatValueDate(selected);
                    hideCal();
                }));

                        // Helper: attempt to switch current session role to 'anfitrion' (user must already have that role)
                        async function attemptSwitchToAnfitrion(){
                            try{
                                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                                const headers = { 'Content-Type': 'application/json' };
                                if (token) headers['X-CSRF-TOKEN'] = token;
                                const res = await fetch('/rol/cambiar', { method: 'POST', headers, body: JSON.stringify({ role: 'anfitrion' }) });
                                if (res.redirected) {
                                    window.location.href = res.url;
                                    return;
                                }
                                if (res.ok) {
                                    // reload so session active_role takes effect
                                    window.location.reload();
                                    return;
                                }
                                const txt = await res.text().catch(()=>null);
                                window.showEvifyAlert && window.showEvifyAlert('No se pudo cambiar a anfitrión. ' + (txt || ''), 'Error');
                            }catch(e){ console.error('Switch role failed', e); window.showEvifyAlert && window.showEvifyAlert('No se pudo cambiar de rol','Error'); }
                        }

                        // Helper: request role activation (submit a POST to /rol/activar). Uses a form submit to follow server redirects.
                        function requestRoleActivation(){
                            try{
                                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                                const form = document.createElement('form');
                                form.method = 'POST';
                                form.action = '/rol/activar';
                                form.style.display = 'none';
                                const inputRole = document.createElement('input'); inputRole.type = 'hidden'; inputRole.name = 'role'; inputRole.value = 'anfitrion'; form.appendChild(inputRole);
                                if (token) { const t = document.createElement('input'); t.type = 'hidden'; t.name = '_token'; t.value = token; form.appendChild(t); }
                                document.body.appendChild(form);
                                form.submit();
                            }catch(e){ console.error('requestRoleActivation failed', e); window.location.href = '/login'; }
                        }
            }

            function position(el, dropdown){
                const r = el.getBoundingClientRect();
                // when dropdown is fixed, use viewport coordinates directly
                dropdown.style.left = r.left + 'px';
                dropdown.style.top = r.bottom + 'px';
                dropdown.style.width = r.width + 'px';
            }
            function showCal(){ cal.style.display = 'block'; cal.style.pointerEvents = 'auto'; position(fechaInput, cal); }
            function hideCal(){ cal.style.display = 'none'; cal.style.pointerEvents = 'none'; }

            fechaInput.addEventListener('click', (e)=>{ e.stopPropagation(); renderCalendar(current); showCal(); });
            document.addEventListener('click', (e)=>{ if(!cal.contains(e.target) && e.target !== fechaInput) hideCal(); });
            window.addEventListener('resize', ()=>{ if(cal.style.display==='block') position(fechaInput, cal); });
            window.addEventListener('scroll', ()=>{ if(cal.style.display==='block') position(fechaInput, cal); });
        }
    })();

    // --- Custom timepicker ---
    (function(){
        const horaInput = document.getElementById('evento-hora');
        const horaHidden = document.getElementById('evento-hora-hidden');
        if (horaInput && horaHidden) {
            const tdrop = document.createElement('div');
            tdrop.className = 'bg-white rounded-lg shadow-lg z-50';
            tdrop.style.position = 'fixed';
            tdrop.style.display = 'none';
            tdrop.style.pointerEvents = 'none';
            tdrop.style.maxHeight = '220px';
            tdrop.style.overflowY = 'auto';
            window._evify_time_drop = tdrop;
            // append into modal container to keep dropdown scoped and avoid blocking modal buttons
            const _evify_modal_wrap_time = document.getElementById('evento-modal') || document.body;
            tdrop.style.zIndex = '60';
            _evify_modal_wrap_time.appendChild(tdrop);

            const times = [];
            for(let h=8; h<=22; h++){ times.push(String(h).padStart(2,'0')+':00'); }

            function renderTimes(){
                tdrop.innerHTML = times.map(t=>`<button type="button" class="block w-full text-left px-3 py-2 hover:bg-blue-50" data-time="${t}">${t}</button>`).join('');
            }
            function position(el, dropdown){
                const r = el.getBoundingClientRect();
                dropdown.style.left = r.left + 'px';
                dropdown.style.top = r.bottom + 'px';
                dropdown.style.width = r.width + 'px';
            }

            horaInput.addEventListener('click', (e)=>{
                e.stopPropagation();
                renderTimes();
                tdrop.style.display = 'block';
                tdrop.style.pointerEvents = 'auto';
                position(horaInput, tdrop);
            });
            tdrop.addEventListener('click', (e)=>{
                const btn = e.target.closest('button[data-time]');
                if (!btn) return;
                const t = btn.getAttribute('data-time');
                horaInput.value = t;
                // set hidden select value if present
                if (horaHidden) horaHidden.value = t;
                tdrop.style.display = 'none';
                tdrop.style.pointerEvents = 'none';
            });
            document.addEventListener('click', (e)=>{ if(!tdrop.contains(e.target) && e.target !== horaInput) tdrop.style.display = 'none'; });
            window.addEventListener('resize', ()=>{ if(tdrop.style.display==='block') position(horaInput, tdrop); });
            window.addEventListener('scroll', ()=>{ if(tdrop.style.display==='block') position(horaInput, tdrop); });
        }
    })();

    // Autocompletado manual Geoapify para campo de dirección
    (function(){
        const direccionInput = document.getElementById('evento-direccion');
        if (!direccionInput) return;
            const dropdown = document.createElement('div');
    dropdown.style.position = 'fixed';
        dropdown.style.zIndex = '9999';
        dropdown.style.background = '#fff';
        dropdown.style.border = '1px solid #ccc';
        dropdown.style.maxHeight = '200px';
        dropdown.style.overflowY = 'auto';
        dropdown.style.display = 'none';
    dropdown.style.pointerEvents = 'none';
    // append into modal wrapper if present so it doesn't float above modal actions
    const _evify_modal_wrap_geo = document.getElementById('evento-modal') || document.body;
    dropdown.style.zIndex = '60';
    _evify_modal_wrap_geo.appendChild(dropdown);
    window._evify_geo_drop = dropdown;

        function posicionar() {
            const rect = direccionInput.getBoundingClientRect();
            // dropdown is fixed so use viewport coordinates
            dropdown.style.left = rect.left + 'px';
            dropdown.style.top = rect.bottom + 'px';
            dropdown.style.width = rect.width + 'px';
        }

        let acTimeout;
        direccionInput.addEventListener('input', function(){
            clearTimeout(acTimeout);
            const text = direccionInput.value;
            if (text.length < 3){ dropdown.style.display='none'; return; }
            acTimeout = setTimeout(()=>{
                fetch(`https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(text)}&apiKey=5ff9f70c9cb54683937021a7d197668c&lang=es`)
                .then(r=>r.json()).then(data=>{
                    dropdown.innerHTML = '';
                    if (data.features && data.features.length){
                        data.features.forEach(f=>{
                            const opt = document.createElement('div');
                            opt.textContent = f.properties.formatted;
                            opt.style.padding = '6px 10px';
                            opt.style.cursor = 'pointer';
                            opt.addEventListener('mousedown', function(e){
                                e.preventDefault();
                                direccionInput.value = f.properties.formatted;
                                // Guardar lat/lng en los campos ocultos
                                const latInput = document.getElementById('evento-latitud');
                                const lngInput = document.getElementById('evento-longitud');
                                if (latInput) latInput.value = f.geometry.coordinates[1];
                                if (lngInput) lngInput.value = f.geometry.coordinates[0];
                                dropdown.style.display='none';
                            });
                            dropdown.appendChild(opt);
                        });
                        posicionar(); dropdown.style.display = 'block'; dropdown.style.pointerEvents = 'auto';
                    } else { dropdown.style.display='none'; }
                }).catch(()=>{ dropdown.style.display='none'; });
            }, 250);
        });
        direccionInput.addEventListener('blur', function(){ setTimeout(()=>{ dropdown.style.display='none'; }, 150); });
        document.addEventListener('click', function(e){ if (!dropdown.contains(e.target) && e.target !== direccionInput) dropdown.style.display='none'; });
        window.addEventListener('resize', posicionar);
        window.addEventListener('scroll', posicionar);
    })();
});

export default {};

