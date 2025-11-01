/**
 * Proveedor Dashboard - Horizontal Tab Navigation
 * Uses Tailwind CSS for styling
 * Profile menu functionality is handled by layouts/app.blade.php
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Proveedor Dashboard initialized (Horizontal Tabs)');

    // ============================================
    // Horizontal Tab Navigation System
    // ============================================
    const tabButtons = document.querySelectorAll('.proveedor-tab[data-nav-target]');
    const sections = document.querySelectorAll('[data-section]');

    console.log(`📋 Found ${tabButtons.length} tab buttons`);
    console.log(`📄 Found ${sections.length} content sections`);

    if (tabButtons.length === 0) {
        console.warn('⚠️ No tab buttons found with [data-nav-target]');
        return;
    }

    if (sections.length === 0) {
        console.warn('⚠️ No content sections found with [data-section]');
        return;
    }

    // Install a single defensive document handler to close any open evify menus.
    // This avoids adding a per-card document listener which can immediately close the menu.
    (function installEvifyMenuCloser(){
        if (window.__evify_menu_closer_installed) return; window.__evify_menu_closer_installed = true;
        document.addEventListener('click', function(e){
            try{
                document.querySelectorAll('.evify-menu-popup').forEach(menu => {
                    try{
                        // Only consider popups that are open
                        if (!menu || !menu.classList.contains('evify-open')) return;
                        // If click is inside menu or on the trigger button, keep it open
                        const trigger = menu._evify_trigger;
                        if (e.target && (e.target.closest('.evify-menu-popup') || (trigger && (e.target === trigger || e.target.closest && e.target.closest('.evify-menu-btn-square'))))) return;
                        // Close it
                        menu.classList.remove('evify-open');
                        if (trigger && trigger.setAttribute) trigger.setAttribute('aria-expanded','false');
                    }catch(_){ }
                });
            }catch(_){ }
        });
        document.addEventListener('keydown', function(e){ if (e.key === 'Escape') { document.querySelectorAll('.evify-menu-popup.evify-open').forEach(m=>{ try{ m.classList.remove('evify-open'); const b = m._evify_trigger; if (b && b.setAttribute) b.setAttribute('aria-expanded','false'); }catch(e){} }); } });
    })();

    // Inject minimal runtime styles for evify menus/buttons if not present
    (function ensureEvifyStyles(){
        if (document.getElementById('evify-menu-styles')) return;
        const s = document.createElement('style'); s.id = 'evify-menu-styles';
        s.textContent = `
            .evify-action-btn{ transition: transform .12s ease, background .12s ease; cursor:pointer }
            .evify-menu-btn-square{ width:40px; height:36px; border-radius:8px; border:1px solid rgba(0,0,0,0.06); background:#fff; display:inline-flex; align-items:center; justify-content:center; }
            /* Popup is positioned absolutely in body; keep it hidden by default using visibility/opacity so size can be measured */
            .evify-menu-popup{ position: absolute; min-width:160px; background:#fff; border:1px solid rgba(0,0,0,0.06); border-radius:8px; box-shadow:0 10px 30px rgba(2,6,23,0.08); padding:6px; z-index:110060; overflow:hidden; visibility:hidden; opacity:0; transform:translateY(6px); transition:opacity .14s ease, transform .16s ease, visibility .14s; pointer-events:none; }
            .evify-menu-popup.evify-open{ visibility:visible; opacity:1; transform:translateY(0); pointer-events:auto; }
            .evify-menu-popup button{ background: transparent; border: none; padding:8px 10px; border-radius:6px; display:block; width:100%; text-align:left; color: #6d28d9; font-weight:600; }
            .evify-menu-popup button:hover{ background: rgba(109,40,217,0.06); }
            .evify-menu-accept{ color:#065f46; font-weight:700; }

            /* Modal action buttons */
            .evify-btn{ padding:8px 14px; border-radius:10px; font-weight:700; cursor:pointer; transition: transform .12s ease, box-shadow .12s ease, opacity .12s ease; min-width:92px; }
            .evify-btn:active{ transform: translateY(1px) scale(.998); }
            .evify-btn-primary{ background: linear-gradient(90deg,#6d28d9,#6366f1); color:#fff; border: none; box-shadow: 0 8px 28px rgba(99,102,241,0.10); }
            .evify-btn-primary:hover{ filter:brightness(.98); }
            .evify-btn-danger{ background:#fee2e2; color:#b91c1c; border: 1px solid rgba(185,28,28,0.06); }
            .evify-btn-ghost{ background:transparent; color:#374151; border:1px solid rgba(0,0,0,0.06); }
            .evify-btn-ghost:hover{ background: rgba(15,23,42,0.02); }
        `;
        document.head.appendChild(s);
    })();

    // Local persistence helpers: allow provider to 'hide' solicitudes from their view using localStorage
    function getHiddenSolicitudes(){
        try{
            const raw = localStorage.getItem('evify.hiddenSolicitudes');
            if (!raw) return [];
            const parsed = JSON.parse(raw);
            if (!Array.isArray(parsed)) return [];
            return parsed.map(String);
        }catch(e){ return []; }
    }

    function hideSolicitudInLocal(id){
        try{
            if (!id && id !== 0) return;
            const key = 'evify.hiddenSolicitudes';
            const current = getHiddenSolicitudes();
            const sid = String(id);
            if (!current.includes(sid)){
                current.push(sid);
                localStorage.setItem(key, JSON.stringify(current));
            }
        }catch(e){ console.warn('hideSolicitudInLocal failed', e); }
    }

    function clearHiddenSolicitudes(){
        try{ localStorage.removeItem('evify.hiddenSolicitudes'); }catch(e){}
    }

    // Active tab classes (underline style)
    const activeTextClasses = ['text-transparent', 'bg-gradient-to-r', 'bg-clip-text'];
    const activeBorderClass = 'border-purple-600'; // or border-indigo-600 for anfitrion
    const activeSvgClass = 'text-purple-600'; // or text-indigo-600 for anfitrion
    
    const inactiveTextClasses = ['text-gray-500', 'hover:text-purple-600'];
    const inactiveBorderClasses = ['border-transparent', 'hover:border-purple-300'];

    // Detectar el color según el contexto (proveedor o anfitrión)
    const isAnfitrion = document.querySelector('.proveedor-tab[data-nav-target]')?.classList.contains('from-indigo-600');
    const finalActiveBorder = isAnfitrion ? 'border-indigo-600' : 'border-purple-600';
    const finalActiveSvg = isAnfitrion ? 'text-indigo-600' : 'text-purple-600';
    const finalInactiveHover = isAnfitrion ? 'hover:text-indigo-600' : 'hover:text-purple-600';
    const finalInactiveBorderHover = isAnfitrion ? 'hover:border-indigo-300' : 'hover:border-purple-300';

    tabButtons.forEach((button, index) => {
        const targetSection = button.dataset.navTarget;
        console.log(`✓ Tab button ${index + 1}: ${targetSection}`);

        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const target = this.dataset.navTarget;
            console.log(`🎯 Switching to tab: ${target}`);

            // Update all tabs to inactive state
            tabButtons.forEach(btn => {
                // Remove active classes
                btn.classList.remove(...activeTextClasses, 'border-purple-600', 'border-indigo-600');
                btn.classList.add(...inactiveTextClasses, 'border-transparent');
                btn.setAttribute('aria-selected', 'false');
                
                // Update SVG color
                const svg = btn.querySelector('svg');
                if (svg) {
                    svg.classList.remove('text-purple-600', 'text-indigo-600');
                }
            });

            // Set clicked tab to active state
            this.classList.remove(...inactiveTextClasses, 'border-transparent');
            this.classList.add(...activeTextClasses, finalActiveBorder);
            this.setAttribute('aria-selected', 'true');
            
            // Update SVG color for active tab
            const activeSvg = this.querySelector('svg');
            if (activeSvg) {
                activeSvg.classList.add(finalActiveSvg);
            }

            // Show the corresponding section
            sections.forEach(section => {
                const sectionName = section.dataset.section;
                if (sectionName === target) {
                    section.classList.remove('hidden');
                    section.classList.add('is-active');
                    console.log(`✅ Showing section: ${target}`);
                } else {
                    section.classList.add('hidden');
                    section.classList.remove('is-active');
                }
            });

            // Smooth scroll to top of content
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    });

    console.log('✅ Proveedor Dashboard ready (Horizontal Navigation)');
    // On load: check for a query param to open a specific tab (e.g. ?open=mensajes)
    try {
        const params = new URLSearchParams(window.location.search);
        const openTab = params.get('open');
        if (openTab) {
            const targetBtn = Array.from(tabButtons).find(b => b.dataset.navTarget === openTab);
            if (targetBtn) {
                // programmatically trigger the click handler to open the tab
                targetBtn.click();
                console.log(`🔗 Opened tab from URL param: ${openTab}`);
            }
        }
    } catch (e) {
        console.warn('Could not parse open tab param', e);
    }

    // --- Eventos card rendering for anfitrión dashboard ---
    // Dynamically load Leaflet (CSS + JS) if the page doesn't include it
    async function loadLeafletIfNeeded(){
        if (window.L) return Promise.resolve();
        return new Promise((resolve, reject)=>{
            try{
                // inject CSS if missing
                if (!document.querySelector('link[data-evify-leaflet]')){
                    const link = document.createElement('link');
                    link.rel = 'stylesheet';
                    link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                    link.integrity = 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=';
                    link.crossOrigin = '';
                    link.setAttribute('data-evify-leaflet','1');
                    document.head.appendChild(link);
                }
                // inject script if missing
                if (!document.querySelector('script[data-evify-leaflet]')){
                    const script = document.createElement('script');
                    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                    script.integrity = 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=';
                    script.crossOrigin = '';
                    script.setAttribute('data-evify-leaflet','1');
                    script.onload = function(){
                        // small delay to ensure L is attached
                        setTimeout(()=>{ if (window.L) resolve(); else resolve(); }, 80);
                    };
                    script.onerror = function(){ reject(new Error('Leaflet load error')); };
                    document.body.appendChild(script);
                } else {
                    // already injected but maybe not ready yet
                    const waitForL = ()=>{ if (window.L) return resolve(); setTimeout(waitForL,80); };
                    waitForL();
                }
            }catch(err){ reject(err); }
        });
    }
    // Small UI helpers: custom modals for feedback (replace alert())
    function showModal(type, title, message, options = {}){
        // remove existing modal if present
        const existing = document.getElementById('evify-feedback-modal');
        if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.id = 'evify-feedback-modal';
    overlay.style.position = 'fixed';
    overlay.style.inset = '0';
    // Ensure feedback modal appears above floating menus
    overlay.style.zIndex = '111000';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';
        overlay.style.background = 'rgba(0,0,0,0.35)';

        const box = document.createElement('div');
        box.setAttribute('role','dialog');
        box.setAttribute('aria-modal','true');
        box.style.minWidth = '320px';
        box.style.maxWidth = '720px';
        box.style.margin = '0 16px';
        box.style.background = '#fff';
        box.style.borderRadius = '12px';
        box.style.boxShadow = '0 10px 30px rgba(0,0,0,0.12)';
        box.style.overflow = 'hidden';

        const header = document.createElement('div');
        header.style.display = 'flex';
        header.style.alignItems = 'center';
        header.style.gap = '12px';
        header.style.padding = '14px 16px';
        header.style.borderBottom = '1px solid rgba(0,0,0,0.04)';

        const icon = document.createElement('div');
        icon.style.width = '36px';
        icon.style.height = '36px';
        icon.style.display = 'flex';
        icon.style.alignItems = 'center';
        icon.style.justifyContent = 'center';
        icon.style.borderRadius = '9999px';
        if (type === 'success') { icon.style.background = '#dcfce7'; icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#166534" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'; }
        else { icon.style.background = '#fee2e2'; icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#991b1b" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>'; }

        const titleEl = document.createElement('div');
        titleEl.style.fontWeight = '600';
        titleEl.style.fontSize = '16px';
        titleEl.textContent = title || (type === 'success' ? 'Éxito' : 'Error');

        const closeBtn = document.createElement('button');
        closeBtn.setAttribute('aria-label','Cerrar');
        closeBtn.style.marginLeft = 'auto';
        closeBtn.style.background = 'transparent';
        closeBtn.style.border = 'none';
        closeBtn.style.cursor = 'pointer';
        closeBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" stroke="#6b7280" fill="none"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';

        header.appendChild(icon);
        header.appendChild(titleEl);
        header.appendChild(closeBtn);

        const body = document.createElement('div');
        body.style.padding = '16px';
        body.style.color = '#374151';
        body.style.fontSize = '14px';
        body.textContent = message || '';

        box.appendChild(header);
        box.appendChild(body);
        overlay.appendChild(box);
        document.body.appendChild(overlay);

        // Close handlers
        function closeModal(){
            overlay.remove();
            document.removeEventListener('keydown', onKey);
        }
        function onKey(e){ if (e.key === 'Escape') closeModal(); }
        closeBtn.addEventListener('click', closeModal);
        overlay.addEventListener('click', function(ev){ if (ev.target === overlay) closeModal(); });
        document.addEventListener('keydown', onKey);

        // Auto-close for success (default 2200ms) unless options.keepOpen
        if (type === 'success' && !options.keepOpen){
            setTimeout(() => { try { overlay.remove(); document.removeEventListener('keydown', onKey); } catch(e){} }, options.autoCloseMs || 2200);
        }
    }

    function showSuccessModal(message){ showModal('success', 'Portada actualizada', message || 'La portada se actualizó correctamente.'); }
    function showErrorModal(message){ showModal('error', 'Error al actualizar portada', message || 'No se pudo guardar la imagen.'); }

    // Promise-based confirm dialog used across the dashboard
    function showConfirmDialog(title, message, options = {}){
        return new Promise((resolve)=>{
            try{
                const existing = document.getElementById('evify-confirm-dialog'); if (existing) existing.remove();
                const overlay = document.createElement('div'); overlay.id = 'evify-confirm-dialog'; overlay.style.position='fixed'; overlay.style.inset='0'; overlay.style.zIndex='111000'; overlay.style.display='flex'; overlay.style.alignItems='center'; overlay.style.justifyContent='center'; overlay.style.background='rgba(0,0,0,0.36)';
                const panel = document.createElement('div'); panel.style.background='#fff'; panel.style.borderRadius='12px'; panel.style.width='min(560px,92%)'; panel.style.padding='18px'; panel.style.boxShadow='0 14px 48px rgba(2,6,23,0.12)'; panel.setAttribute('role','dialog'); panel.setAttribute('aria-modal','true');
                const hdr = document.createElement('div'); hdr.style.display='flex'; hdr.style.alignItems='center'; hdr.style.gap='12px'; hdr.style.marginBottom='8px';
                const titleEl = document.createElement('div'); titleEl.style.fontWeight='700'; titleEl.style.fontSize='16px'; titleEl.textContent = title || 'Confirmar';
                const body = document.createElement('div'); body.style.color='#374151'; body.style.marginBottom='14px'; body.style.fontSize='14px'; body.textContent = message || '';
                const actions = document.createElement('div'); actions.style.display='flex'; actions.style.justifyContent='flex-end'; actions.style.gap='8px';
                const btnCancel = document.createElement('button'); btnCancel.className = 'evify-btn evify-btn-ghost'; btnCancel.textContent = options.cancelText || 'Cancelar';
                const btnConfirm = document.createElement('button'); btnConfirm.className = (options.danger ? 'evify-btn evify-btn-danger' : 'evify-btn evify-btn-primary'); btnConfirm.textContent = options.confirmText || 'Confirmar';
                actions.appendChild(btnCancel); actions.appendChild(btnConfirm);
                panel.appendChild(hdr); hdr.appendChild(titleEl); panel.appendChild(body); panel.appendChild(actions); overlay.appendChild(panel); document.body.appendChild(overlay);

                function cleanup(){ try{ overlay.remove(); document.removeEventListener('keydown', onKey); }catch(e){} }
                function onKey(e){ if (e.key === 'Escape') { cleanup(); resolve(false); } }
                btnCancel.addEventListener('click', function(){ cleanup(); resolve(false); });
                btnConfirm.addEventListener('click', function(){ try{ btnConfirm.disabled = true; btnConfirm.textContent = options.pendingText || 'Confirmando…'; }catch(e){} cleanup(); resolve(true); });
                overlay.addEventListener('click', function(ev){ if (ev.target === overlay){ cleanup(); resolve(false); } });
                document.addEventListener('keydown', onKey);
            }catch(err){ console.error('showConfirmDialog failed', err); resolve(false); }
        });
    }

    // Fallback confirm-delete modal (used if the global confirm modal isn't present)
    async function fallbackConfirmDelete(id, nombre){
        return new Promise((resolve)=>{
            // create overlay
            const existing = document.getElementById('evify-fallback-confirm-delete');
            if (existing) existing.remove();
            const overlay = document.createElement('div');
            overlay.id = 'evify-fallback-confirm-delete';
            overlay.style.position = 'fixed'; overlay.style.inset = '0'; overlay.style.zIndex = '111000'; overlay.style.display = 'flex'; overlay.style.alignItems = 'center'; overlay.style.justifyContent = 'center'; overlay.style.background = 'rgba(0,0,0,0.4)';
            const panel = document.createElement('div'); panel.style.background = '#fff'; panel.style.borderRadius = '10px'; panel.style.maxWidth = '520px'; panel.style.width = '92%'; panel.style.padding = '18px'; panel.style.boxShadow = '0 12px 40px rgba(2,6,23,0.12)';
            const titleEl = document.createElement('div'); titleEl.style.fontWeight='700'; titleEl.style.marginBottom='8px'; titleEl.textContent = 'Confirmar eliminación';
            const msg = document.createElement('div'); msg.style.color='#374151'; msg.style.marginBottom='14px'; msg.textContent = `¿Deseas eliminar el evento "${nombre || ''}"? Esta acción no se puede deshacer.`;
            const actions = document.createElement('div'); actions.style.display='flex'; actions.style.gap='8px'; actions.style.justifyContent='flex-end';
            const btnCancel = document.createElement('button'); btnCancel.className='px-3 py-2 rounded border'; btnCancel.textContent='Cancelar';
            const btnYes = document.createElement('button'); btnYes.className='px-3 py-2 rounded bg-red-600 text-white'; btnYes.textContent='Eliminar';
            actions.appendChild(btnCancel); actions.appendChild(btnYes);
            panel.appendChild(titleEl); panel.appendChild(msg); panel.appendChild(actions); overlay.appendChild(panel); document.body.appendChild(overlay);

            function cleanup(){ try{ overlay.remove(); }catch(e){} }
            btnCancel.addEventListener('click', ()=>{ cleanup(); resolve(false); });
            btnYes.addEventListener('click', async ()=>{
                try{
                    btnYes.disabled = true; btnYes.textContent = 'Eliminando…';
                    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                    const headers = { 'Content-Type':'application/json' };
                    if (token) headers['X-CSRF-TOKEN'] = token;
                    const res = await fetch('/eventos/' + encodeURIComponent(id), { method: 'DELETE', headers });
                    if (res.status === 200 || res.status === 204){
                        cleanup();
                        try{ if (window.loadAnfitrionEventos) await window.loadAnfitrionEventos(); }catch(e){ console.warn('Could not refresh anfitrion grid after delete (fallback)', e); }
                        try{ window.dispatchEvent(new CustomEvent('evify:eventoDeleted', { detail: { id: id } })); }catch(e){}
                        resolve(true);
                        return;
                    } else if (res.status === 409){
                        const json = await res.json().catch(()=>null);
                        const reason = (json && json.message) ? json.message : 'Este evento tiene solicitudes en curso y no puede eliminarse.';
                        cleanup();
                        showModal('error','No se puede eliminar', reason);
                        resolve(false);
                        return;
                    } else if (res.status === 401){
                        window.location.href = '/login';
                        resolve(false);
                        return;
                    } else {
                        const txt = await res.text().catch(()=>null);
                        cleanup();
                        showModal('error','Error','No se pudo eliminar el evento. ' + (txt||''));
                        resolve(false);
                        return;
                    }
                }catch(err){ console.error('Fallback delete failed', err); cleanup(); showModal('error','Error','Error de red al eliminar el evento'); resolve(false); }
            });
        });
    }

    // Open event details modal (builds modal DOM on the fly and animates it)
    async function openEventDetailsModal(ev){
        try{
            // remove existing if present
            const existing = document.getElementById('evify-event-details-modal'); if (existing) existing.remove();
            const overlay = document.createElement('div');
            overlay.id = 'evify-event-details-modal';
            overlay.setAttribute('role','dialog'); overlay.setAttribute('aria-modal','true');
            overlay.style.position = 'fixed'; overlay.style.inset = '0'; overlay.style.zIndex = '111000'; overlay.style.display = 'flex'; overlay.style.alignItems = 'center'; overlay.style.justifyContent = 'center'; overlay.style.background = 'rgba(0,0,0,0.35)';

            const panel = document.createElement('div');
            panel.className = 'bg-white rounded-xl shadow-2xl w-full max-w-4xl overflow-hidden';
            panel.style.maxHeight = '90vh'; panel.style.display = 'flex'; panel.style.flexDirection = 'column';

            // Header with cover image
            const coverUrl = ev.ruta_imagen ? ('/storage/' + ev.ruta_imagen.replace(/^\//,'') ) : null;
            const header = document.createElement('div'); header.style.position = 'relative'; header.style.height = '180px'; header.style.minHeight = '140px'; header.style.overflow = 'hidden';
            if (coverUrl){ header.style.backgroundImage = `url(${coverUrl})`; header.style.backgroundSize = 'cover'; header.style.backgroundPosition = 'center'; } else { header.style.background = 'linear-gradient(90deg,#6366f1,#a78bfa)'; }
            // Title overlay
            const titleWrap = document.createElement('div'); titleWrap.style.position='absolute'; titleWrap.style.left='24px'; titleWrap.style.right='24px'; titleWrap.style.bottom='16px'; titleWrap.style.color='#fff';
            titleWrap.innerHTML = `<h2 style="font-weight:700; font-size:20px; margin:0; text-shadow:0 6px 18px rgba(0,0,0,0.45)">${ev.nombre_evento || ev.nombre || 'Evento'}</h2>`;
            header.appendChild(titleWrap);

            // Status badge in top-right (replaces the close 'X' icon)
            const estadoRawTop = (ev.estado || 'en curso').toString().toLowerCase();
            let statusBgTop = '#ecfdf5';
            let statusColorTop = '#065f46';
            let statusTitle = (ev.estado || 'En curso');
            if (estadoRawTop === 'finalizado'){
                statusBgTop = '#f3f4f6';
                statusColorTop = '#6b7280';
                statusTitle = 'Finalizado';
            }
            const statusEl = document.createElement('div');
            statusEl.setAttribute('aria-hidden','true');
            statusEl.title = statusTitle;
            statusEl.style.position = 'absolute';
            statusEl.style.right = '12px';
            statusEl.style.top = '12px';
            statusEl.style.background = statusBgTop;
            statusEl.style.borderRadius = '9999px';
            statusEl.style.display = 'inline-flex';
            statusEl.style.alignItems = 'center';
            statusEl.style.justifyContent = 'center';
            statusEl.style.boxShadow = '0 6px 18px rgba(0,0,0,0.12)';
            statusEl.style.padding = '6px 10px';
            statusEl.style.gap = '8px';
            statusEl.style.minHeight = '36px';
            statusEl.style.cursor = 'default';
            statusEl.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="${statusColorTop}" stroke-width="1.8" style="flex:0 0 auto"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span style="color:${statusColorTop};font-size:12px;font-weight:700;line-height:1">${statusTitle}</span>
            `;
            header.appendChild(statusEl);

            panel.appendChild(header);

            // Body: tabs + content
            const body = document.createElement('div'); body.style.padding = '20px'; body.style.overflow = 'auto'; body.style.flex = '1 1 auto';

            // Meta row (date, time, location, badge)
            const meta = document.createElement('div'); meta.style.display='flex'; meta.style.flexDirection='column'; meta.style.gap='8px';
            const dateLine = document.createElement('div'); dateLine.style.color='#6b7280'; dateLine.style.fontSize='14px'; dateLine.textContent = `${(ev.fecha_evento||ev.fecha||'')} ${ev.hora_evento||ev.hora||''}`;
            const loc = document.createElement('div'); loc.style.color='#6b7280'; loc.style.fontSize='14px'; loc.textContent = ev.direccion || '';
            meta.appendChild(dateLine); meta.appendChild(loc);
            // badge
            if ((ev.estado || '').toString().toLowerCase() === 'finalizado'){
                const badge = document.createElement('div'); badge.style.display='inline-block'; badge.style.marginTop='6px'; badge.style.padding='6px 10px'; badge.style.background='#f3f4f6'; badge.style.borderRadius='9999px'; badge.style.fontSize='12px'; badge.style.color='#374151'; badge.textContent='Evento finalizado'; meta.appendChild(badge);
            }

            body.appendChild(meta);

            // Tabs
            const tabs = document.createElement('div'); tabs.style.marginTop='14px';
            const nav = document.createElement('ul'); nav.style.display='flex'; nav.style.gap='12px'; nav.style.listStyle='none'; nav.style.padding='0'; nav.style.margin='0 0 12px 0';
            ['Resumen','Servicios','Costo','Detalles'].forEach((t,i)=>{
                const li = document.createElement('li'); li.textContent = t; li.style.cursor='pointer'; li.style.padding='8px 10px'; li.style.borderRadius='8px'; li.style.fontWeight = (i===0?700:500); li.style.color = (i===0? '#111827':'#6b7280'); li.dataset.tab = t.toLowerCase();
                li.addEventListener('click', ()=>{ setActiveTab(t.toLowerCase()); });
                nav.appendChild(li);
            });
            tabs.appendChild(nav);

            const contents = document.createElement('div'); contents.style.minHeight='160px';
            // Make nav container relative so the underline bar can be positioned inside it
            nav.style.position = 'relative';
            // Create stylized underline bar that moves under the active tab
            const underline = document.createElement('div');
            underline.style.position = 'absolute';
            underline.style.height = '3px';
            underline.style.borderRadius = '6px';
            underline.style.background = 'linear-gradient(90deg,#6d28d9,#6366f1)';
            underline.style.bottom = '-6px';
            underline.style.left = '0px';
            underline.style.width = '0px';
            underline.style.transition = 'left .22s cubic-bezier(.21,1,.21,1), width .22s cubic-bezier(.21,1,.21,1)';
            nav.appendChild(underline);
            let currentActiveTab = 'resumen';
            // Resumen content
            const resumen = document.createElement('div'); resumen.dataset.content = 'resumen';
            // Resumen widgets: Servicios cotizados, Confirmados, Rechazados (red), Costo del evento
            const solicitudesCount = (ev.stats && (ev.stats.solicitudes ?? ev.stats.servicios_cotizados ?? 0)) || 0;
            const confirmadasCount = (ev.stats && (ev.stats.confirmadas ?? 0)) || 0;
            const rechazadosCount = (ev.stats && (typeof ev.stats.rechazados !== 'undefined') ? ev.stats.rechazados : (ev.stats && (ev.stats.pendientes ?? 0))) || 0;
            const costoVal = (ev.stats && typeof ev.stats.presupuesto !== 'undefined') ? ev.stats.presupuesto : (ev.costo || 0);

            // Estado badge color: green when in-course (not finalizado), gray when finalizado
            const estadoRaw = (ev.estado || 'en curso').toString().toLowerCase();
            const estadoLabel = (ev.estado || 'En curso');
            const estadoBg = (estadoRaw === 'finalizado') ? '#f3f4f6' : '#ecfdf5';
            const estadoColor = (estadoRaw === 'finalizado') ? '#6b7280' : '#065f46';

            resumen.innerHTML = `
                <div style="display:flex;gap:12px;flex-wrap:wrap">
                    <div style="background:#eef2ff;padding:14px;border-radius:8px;min-width:160px;flex:1"> <div style="font-size:24px;font-weight:700;color:#1e3a8a">${solicitudesCount}</div><div style="font-size:12px;color:#6b7280">Servicios cotizados</div></div>
                    <div style="background:#ecfdf5;padding:14px;border-radius:8px;min-width:160px;flex:1"> <div style="font-size:24px;font-weight:700;color:#065f46">${confirmadasCount}</div><div style="font-size:12px;color:#6b7280">Confirmados</div></div>
                    <div style="background:#fee2e2;padding:14px;border-radius:8px;min-width:160px;flex:1"> <div style="font-size:24px;font-weight:700;color:#b91c1c">${rechazadosCount}</div><div style="font-size:12px;color:#6b7280">Rechazados</div></div>
                    <div style="background:#f5f3ff;padding:14px;border-radius:8px;min-width:160px;flex:1"> <div style="font-size:20px;font-weight:700;color:#6d28d9">$${costoVal}</div><div style="font-size:12px;color:#6b7280">Costo del evento</div></div>
                </div>
            `;
            // Servicios content
            const serviciosC = document.createElement('div'); serviciosC.dataset.content='servicios'; serviciosC.className='hidden';
            // Try to fetch authoritative solicitudes from server for this evento (solicitud_servicio rows)
            let allServices = ev.servicios || ev.services || ev.servicios_all || ev.servicios_confirmados || [];
            try{
                const eventId = ev.id_evento || ev.id || ev.id_evento;
                if (eventId) {
                    const resp = await fetch('/eventos/' + encodeURIComponent(eventId) + '/solicitudes');
                    if (resp.ok) {
                        const j = await resp.json();
                        const rows = j.solicitudes || [];
                        // Map solicitud rows into the shape used by the modal render
                        allServices = rows.map(s => ({
                            nombre: s.servicio_nombre || s.fk_id_servicio,
                            proveedor: s.provider_display || s.provider_name || '',
                            duracion: '-',
                            precio_total: Number(s.subtotal || 0),
                            fecha_cotizado: s.created_at || s.solicitud_created_at || '',
                            estado: s.estado || '',
                            tipo_cotizacion: s.tipo_cotizacion || '',
                            raw: s
                        }));

                        // attach stats to ev so the rest of the UI can pick them up
                        ev.stats = ev.stats || {};
                        ev.stats.confirmado_total = j.stats?.confirmed_total ?? j.stats?.confirmed_total ?? 0;
                        ev.stats.estimado = j.stats?.estimated_total ?? 0;
                        ev.proveedores_contactados = j.stats?.providers_contacted ?? 0;
                        ev.stats.solicitudes = j.stats?.solicitudes_count ?? (rows.length || 0);
                    }
                }
            }catch(err){ console.warn('No se pudieron cargar las solicitudes del evento', err); }
            let serviciosHtml = '';
            if (Array.isArray(allServices) && allServices.length){
                serviciosHtml = allServices.map(s=>{
                    const nombre = s.nombre || s.title || s.nombre_servicio || 'Servicio';
                    const proveedor = s.proveedor || '';
                    const duracion = s.duracion || s.duracion_horas || s.horas || '-';
                    const precioTot = (typeof s.precio_total !== 'undefined') ? s.precio_total : (s.precio || s.presupuesto || '€0');
                    const fechaCot = s.fecha_cotizado || s.fecha || s.cotizado_en || '';
                    const estadoS = (s.estado || s.status || '').toString().toLowerCase();
                    let badge = '';
                    if (estadoS === 'aceptado' || estadoS === 'confirmado' || estadoS === 'reservado'){ badge = '<span style="background:#ecfdf5;color:#065f46;padding:6px 10px;border-radius:9999px;font-size:12px">Confirmado</span>'; }
                    else if (estadoS === 'rechazado' || estadoS === 'rejected'){ badge = '<span style="background:#fee2e2;color:#b91c1c;padding:6px 10px;border-radius:9999px;font-size:12px">Rechazado</span>'; }
                    else { badge = '<span style="background:#fffbeb;color:#92400e;padding:6px 10px;border-radius:9999px;font-size:12px">Cotizando</span>'; }
                    return `<div style="padding:12px;border-radius:8px;background:#fff;border:1px solid #eef2ff;margin-bottom:10px;display:flex;justify-content:space-between;align-items:center">
                        <div style="flex:1">
                            <div style="display:flex;align-items:center;justify-content:space-between"><div><strong>${nombre}</strong><div style="font-size:12px;color:#6b7280">${s.categoria || s.tipo || ''} · <small>${proveedor}</small></div></div><div>${badge}</div></div>
                            <div style="margin-top:10px;display:flex;gap:18px;color:#374151;font-size:13px"><div><strong>Duración:</strong><div style="font-weight:700">${duracion}</div></div><div><strong>Precio total:</strong><div style="font-weight:700">${precioTot}</div></div><div><strong>Cotizado:</strong><div style="font-weight:700">${fechaCot}</div></div></div>
                        </div>
                    </div>`;
                }).join('');
            } else {
                serviciosHtml = '<div class="text-sm text-gray-500">No hay servicios ligados a este evento.</div>';
            }
            serviciosC.innerHTML = serviciosHtml;

            // Presupuesto content
            // Costo tab: show costo confirmado and estimado
            const presC = document.createElement('div'); presC.dataset.content='costo'; presC.className='hidden';
            // Compute confirmed and estimated
            const servicesForEst = Array.isArray(allServices) ? allServices : [];
            let confirmedSum = 0; let estimatedSum = 0;
            servicesForEst.forEach(s => {
                const estadoS = (s.estado || s.status || '').toString().toLowerCase();
                const tipo = (s.tipo_cotizacion || '').toString().toLowerCase();
                const val = Number(s.precio_total || s.precio || s.presupuesto || 0) || 0;
                // confirmed only when estado === 'aceptada' AND tipo_cotizacion === 'reservacion'
                if (estadoS === 'aceptada' && tipo === 'reservacion') confirmedSum += val;
                // estimated: estado === 'cotizando'
                else if (estadoS === 'cotizando') estimatedSum += val;
            });
            // fallback: if ev.stats has presupuesto estimado/confirmado
            if ((!confirmedSum || confirmedSum === 0) && ev.stats && ev.stats.confirmado_total) confirmedSum = Number(ev.stats.confirmado_total || 0);
            if ((!estimatedSum || estimatedSum === 0) && ev.stats && ev.stats_estimado) estimatedSum = Number(ev.stats_estimado || 0) || (ev.stats && ev.stats.estimado ? Number(ev.stats.estimado) : estimatedSum);
            presC.innerHTML = `
                <div style="display:flex;gap:12px;flex-wrap:wrap">
                    <div style="background:#ecfdf5;padding:14px;border-radius:8px;min-width:220px;flex:1"> <div style="font-size:18px;font-weight:700;color:#065f46">$${confirmedSum.toFixed(2)}</div><div style="font-size:12px;color:#6b7280">Costo confirmado</div></div>
                    <div style="background:#fff7ed;padding:14px;border-radius:8px;min-width:220px;flex:1"> <div style="font-size:18px;font-weight:700;color:#92400e">$${estimatedSum.toFixed(2)}</div><div style="font-size:12px;color:#6b7280">Estimado</div></div>
                </div>
                <div style="margin-top:12px;color:#6b7280;font-size:13px">El estimado incluye servicios que aún están en cotización; el confirmado contempla servicios aceptados/reservados.</div>
            `;

            // Detalles content
            const detC = document.createElement('div'); detC.dataset.content='detalles'; detC.className='hidden';
            // Layout two columns: left event info, right statistics, then description and map
            const leftInfo = `
                <div style="padding:10px 0"><div style="font-weight:700">Fecha</div><div style="color:#6b7280;margin-top:6px">${ev.fecha_evento||ev.fecha||''}</div></div>
                <div style="padding:10px 0"><div style="font-weight:700">Hora</div><div style="color:#6b7280;margin-top:6px">${ev.hora_evento||ev.hora||''}</div></div>
                <div style="padding:10px 0"><div style="font-weight:700">Ubicación</div><div style="color:#6b7280;margin-top:6px">${ev.direccion || ''}</div></div>
            `;
            const statsRight = `
                <div style="padding:10px 0"><div style="font-weight:700">ID del evento:</div><div style="color:#6b7280;margin-top:6px">${ev.id_evento||ev.id||''}</div></div>
                <div style="padding:10px 0"><div style="font-weight:700">Servicios cotizados:</div><div style="color:#6b7280;margin-top:6px">${solicitudesCount}</div></div>
                <div style="padding:10px 0"><div style="font-weight:700">Proveedores contactados:</div><div style="color:#6b7280;margin-top:6px">${(ev.stats && ev.stats.providers_contacted) || (ev.proveedores_contactados||0)}</div></div>
            `;
            // choose a description property from several fallbacks and ensure visibility
            const descripcionText = ev.descripcion || ev.descripcion_evento || ev.description || ev.detalle || '';
            detC.innerHTML = `
                <div style="display:flex;gap:20px;align-items:flex-start;">
                    <div style="flex:1">${leftInfo}</div>
                    <div style="width:260px">${statsRight}</div>
                </div>
                <div style="margin-top:12px;padding:12px;background:#f8fafc;border-radius:8px"> <strong>Descripción completa</strong><div style="margin-top:8px;color:#374151;white-space:pre-wrap;">${descripcionText || '<span style="color:#9ca3af">(Sin descripción)</span>'}</div></div>
                <div style="margin-top:12px"><strong>Ubicación del evento</strong>
                    <div id="evify-event-map" style="height:260px;margin-top:8px;border-radius:8px;overflow:hidden;background:#e5e7eb"></div>
                </div>
            `;

            contents.appendChild(resumen); contents.appendChild(serviciosC); contents.appendChild(presC); contents.appendChild(detC);
            tabs.appendChild(contents);
            body.appendChild(tabs);

            // Footer close button
            const footerBar = document.createElement('div'); footerBar.style.padding='14px'; footerBar.style.borderTop='1px solid #f1f5f9'; footerBar.style.display='flex'; footerBar.style.justifyContent='center';
            const btnClose = document.createElement('button'); btnClose.className='px-4 py-2 rounded-lg border'; btnClose.textContent='Cerrar'; btnClose.addEventListener('click', ()=>{ overlay.remove(); });
            footerBar.appendChild(btnClose);

            panel.appendChild(body); panel.appendChild(footerBar); overlay.appendChild(panel); document.body.appendChild(overlay);

            // helper to switch tabs
            function setActiveTab(name){
                // nav children - visual active state
                nav.querySelectorAll('li').forEach(li=>{ 
                    const isActive = (li.dataset.tab === name);
                    li.style.fontWeight = isActive ? 700 : 500;
                    li.style.color = isActive ? '#111827' : '#6b7280';
                });
                contents.querySelectorAll('[data-content]').forEach(c=>{ c.classList.toggle('hidden', c.getAttribute('data-content') !== name); });
                // move underline under active tab
                try{
                    const activeLi = nav.querySelector(`li[data-tab="${name}"]`);
                    if (activeLi) {
                        const rect = activeLi.getBoundingClientRect();
                        const parentRect = nav.getBoundingClientRect();
                        const left = rect.left - parentRect.left;
                        const width = rect.width;
                        // find underline (last child)
                        const u = nav.querySelector('div');
                        if (u) { u.style.left = `${left}px`; u.style.width = `${width}px`; }
                    }
                }catch(e){ /* ignore positioning errors */ }
                currentActiveTab = name;
            }

            // initialize
            setActiveTab('resumen');

            // reposition underline on window resize to keep it under the active tab
            window.addEventListener('resize', function(){
                try{ setActiveTab(currentActiveTab); }catch(e){}
            });

            // Initialize map in Detalles tab using Geoapify tiles (same key as categoria map)
            try{
                const lat = Number(ev.latitud_evento || ev.latitud || ev.latitude || 0) || null;
                const lng = Number(ev.longitud_evento || ev.longitud || ev.longitude || 0) || null;
                const mapEl = document.getElementById('evify-event-map');
                if (mapEl){
                    // Ensure Leaflet is loaded (dynamically load if needed)
                    try{
                        await loadLeafletIfNeeded();
                    }catch(err){
                        mapEl.innerHTML = '<div style="padding:20px;color:#6b7280">El mapa requiere Leaflet; no está disponible en esta página.</div>';
                        console.warn('Leaflet dynamic load failed', err);
                        return;
                    }

                    if (!lat || !lng) {
                        mapEl.innerHTML = '<div style="padding:20px;color:#6b7280">Coordenadas no disponibles para mostrar el mapa.</div>';
                    } else {
                        try{
                            const GEOAPIFY_KEY = '08d441a616494f2c9995ed31ca6e35bf';
                            const m = L.map(mapEl, { scrollWheelZoom: false }).setView([lat,lng], 13);
                            L.tileLayer(`https://maps.geoapify.com/v1/tile/osm-bright/{z}/{x}/{y}.png?apiKey=${GEOAPIFY_KEY}`, { maxZoom: 19, attribution: '© OpenStreetMap contributors, © Geoapify' }).addTo(m);
                            L.marker([lat,lng]).addTo(m);
                        }catch(errMap){
                            console.warn('Failed to init event map after Leaflet load', errMap);
                            mapEl.innerHTML = '<div style="padding:20px;color:#6b7280">No fue posible cargar el mapa.</div>';
                        }
                    }
                }
            }catch(e){ console.warn('Failed to init event map', e); }

            // close when clicking outside panel
            overlay.addEventListener('click', function(e){ if (e.target === overlay) overlay.remove(); });
            // escape key
            document.addEventListener('keydown', function escHandler(e){ if (e.key === 'Escape'){ overlay.remove(); document.removeEventListener('keydown', escHandler); } });
        }catch(err){ console.error('Could not open event details modal', err); }
    }

    async function loadAnfitrionEventos(){
        try{
            const res = await fetch('/eventos');
            if (!res.ok) throw new Error('network');
            const json = await res.json();
            const eventos = json.eventos || [];
            const grid = document.getElementById('anfitrion-eventos-grid');
            const empty = document.getElementById('anfitrion-eventos-empty');
            if (!grid) return;
            grid.innerHTML = '';
            if (!eventos.length){
                if (empty) empty.textContent = 'No tienes eventos aún. Crea uno desde "Crear Evento".';
                return;
            }
            if (empty) empty.textContent = '';

            eventos.forEach(ev => {
                const card = document.createElement('article');
                card.className = 'bg-white rounded-2xl shadow-md border border-gray-100 overflow-hidden flex flex-col';
                // mark card with solicitud id so it can be removed from view without touching backend
                try{ if (r.id_solicitud) card.setAttribute('data-solicitud-id', String(r.id_solicitud)); }catch(e){}

                // header image (show uploaded cover if present, otherwise placeholder gradient)
                const imgWrap = document.createElement('div'); imgWrap.className = 'h-40 relative overflow-hidden';
                const coverUrl = ev.ruta_imagen ? ('/storage/' + ev.ruta_imagen.replace(/^\//, '')) : null;
                if (coverUrl) {
                    imgWrap.innerHTML = `<div class="absolute inset-0 bg-cover bg-center" style="background-image: url('${coverUrl}')"></div>`;
                } else {
                    imgWrap.classList.add('bg-gradient-to-r', 'from-indigo-600', 'to-purple-600');
                    imgWrap.innerHTML = `<div class="absolute inset-0 opacity-20 bg-[url('/images/event-placeholder.jpg')] bg-cover bg-center"></div>`;
                }

                // pencil upload overlay (only visible to owner - UI assumes current user is owner of these eventos)
                const overlay = document.createElement('div');
                overlay.className = 'absolute top-3 right-3';
                overlay.innerHTML = `
                    <div class="evento-cover-label" style="position:absolute; right:3.5rem; top:0.125rem; height:40px; display:flex; align-items:center; overflow:hidden; width:0; white-space:nowrap; background:rgba(255,255,255,0.95); border-radius:9999px; padding-left:0px; padding-right:0px; transition: width 220ms cubic-bezier(.2,.9,.2,1), padding 180ms ease, opacity 200ms ease; box-shadow: 0 4px 10px rgba(0,0,0,0.06);">
                        <span class="evento-cover-label-text" style="display:inline-block; padding:0 12px; color:#374151; font-size:0.875rem;">Editar portada</span>
                    </div>
                    <button type="button" class="evento-cover-edit inline-flex items-center justify-center w-10 h-10 rounded-full bg-white bg-opacity-90 hover:bg-opacity-100 shadow" title="Editar portada" style="transition: transform 140ms ease">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                    </button>
                    <input type="file" accept="image/*" class="hidden evento-cover-input" />
                `;
                imgWrap.appendChild(overlay);
                // Delete overlay (top-left) — circular icon with hover/pop animation
                const deleteOverlay = document.createElement('div');
                deleteOverlay.className = 'absolute top-3 left-3';
                deleteOverlay.innerHTML = `
                    <button type="button" class="evento-delete-btn inline-flex items-center justify-center w-10 h-10 rounded-full bg-white bg-opacity-90 hover:bg-opacity-100 shadow transform transition-transform duration-150" title="Eliminar evento">
                        <!-- Trash icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6v12a2 2 0 002 2h4a2 2 0 002-2V6M10 6V4a2 2 0 012-2h0a2 2 0 012 2v2" />
                        </svg>
                    </button>
                `;
                imgWrap.appendChild(deleteOverlay);
                // Animation: scale on hover
                const delBtn = deleteOverlay.querySelector('.evento-delete-btn');
                if (delBtn){
                    // initial pop to draw attention
                    delBtn.classList.add('evify-pop');
                    setTimeout(()=>{ delBtn.classList.remove('evify-pop'); }, 520);
                    // hover/press animations
                    delBtn.addEventListener('mouseenter', ()=>{ delBtn.style.transform = 'scale(1.08) rotate(-6deg)'; });
                    delBtn.addEventListener('mouseleave', ()=>{ delBtn.style.transform = 'scale(1) rotate(0deg)'; });
                    delBtn.addEventListener('mousedown', ()=>{ delBtn.style.transform = 'scale(0.92) rotate(0deg)'; });
                    document.addEventListener('mouseup', ()=>{ try{ delBtn.style.transform = 'scale(1) rotate(0deg)'; }catch(e){} });
                    // Click handler: validate and show confirm/block modal
                    delBtn.addEventListener('click', async function(e){
                        e.preventDefault(); e.stopPropagation();
                        try{
                            const estado = (ev.estado || '').toString().toLowerCase();
                            const solicitudes = Number((ev.stats && ev.stats.solicitudes) || 0);
                            // Allowed to delete if finalizado OR no solicitudes
                            if (estado === 'finalizado' || solicitudes === 0){
                                // Use global confirm modal if available
                                try{ if (window.showConfirmDelete) { window.showConfirmDelete(ev.id_evento || ev.id || ev.id_evento, ev.nombre_evento || ev.nombre); return; } }catch(err){}
                                // fallback: use local confirm modal
                                try{ await fallbackConfirmDelete(ev.id_evento || ev.id || ev.id_evento, ev.nombre_evento || ev.nombre); return; }catch(e){ console.warn('fallbackConfirmDelete failed', e); }
                            } else {
                                // Not allowed: show blocked delete modal with explanation
                                const reason = 'No es posible eliminar el evento porque aún no ha finalizado.';
                                try{ if (window.showBlockedDelete) { window.showBlockedDelete(reason); return; } }catch(err){}
                                try{ showModal('error','No se puede eliminar', reason); }catch(e){ alert(reason); }
                            }
                        }catch(err){ console.error('Delete click handler failed', err); }
                    });
                }
                card.appendChild(imgWrap);

                const body = document.createElement('div'); body.className = 'p-4 flex-1 flex flex-col';
                const title = document.createElement('h3'); title.className = 'font-semibold text-lg text-gray-900'; title.textContent = ev.nombre_evento || 'Evento';
                body.appendChild(title);

                const when = document.createElement('div'); when.className = 'text-sm text-gray-500 mt-1';
                const fecha = ev.fecha_evento ? (new Date(ev.fecha_evento)).toLocaleDateString('es-ES', { weekday: 'long', year:'numeric', month:'long', day:'numeric' }) : '';
                when.textContent = (fecha || '') + (ev.hora_evento ? (' · ' + ev.hora_evento) : '');
                body.appendChild(when);

                const addr = document.createElement('div'); addr.className = 'text-sm text-gray-500 mt-2'; addr.textContent = ev.direccion || '';
                body.appendChild(addr);

                const desc = document.createElement('p'); desc.className = 'text-sm text-gray-600 mt-3 flex-1'; desc.textContent = ev.descripcion ? (ev.descripcion.length > 140 ? ev.descripcion.slice(0,140) + '…' : ev.descripcion) : '';
                body.appendChild(desc);

                const stats = document.createElement('div'); stats.className = 'mt-4 flex items-center justify-between gap-3';
                const leftStats = document.createElement('div'); leftStats.className='flex flex-col';
                const serviciosSpan = document.createElement('div'); serviciosSpan.className='text-sm text-gray-600'; serviciosSpan.innerHTML = `<strong>${(ev.stats && ev.stats.solicitudes)??0}</strong> cotizados`;
                leftStats.appendChild(serviciosSpan);
                const estadoBadge = document.createElement('div'); estadoBadge.className='text-sm mt-1'; estadoBadge.innerHTML = `<span class="inline-block px-2 py-1 text-xs bg-green-50 text-green-700 rounded">${(ev.stats && ev.stats.confirmadas) ? ev.stats.confirmadas + ' confirmados' : 'Sin confirmados'}</span>`;
                leftStats.appendChild(estadoBadge);
                stats.appendChild(leftStats);

                const rightStats = document.createElement('div'); rightStats.className='text-right';
                // Show label "Costo total del evento" and format as Mexican pesos ($)
                const presupuesto = ev.stats && typeof ev.stats.presupuesto !== 'undefined' ? Number(ev.stats.presupuesto || 0).toLocaleString('es-MX', { style:'currency', currency:'MXN' }) : '$0';
                rightStats.innerHTML = `<div class="text-sm text-gray-500">Costo total del evento</div><div class="text-lg font-semibold text-blue-600">${presupuesto}</div>`;
                stats.appendChild(rightStats);

                body.appendChild(stats);

                const footer = document.createElement('div'); footer.className = 'p-4 border-t border-gray-100 bg-white';
                const btn = document.createElement('a'); btn.className = 'block w-full text-center px-4 py-3 rounded-lg bg-indigo-50 text-indigo-700 font-semibold hover:bg-indigo-100';
                btn.href = '#';
                btn.textContent = 'Ver detalles del evento';
                // open modal with event details instead of navigating
                btn.addEventListener('click', function(e){ e.preventDefault(); e.stopPropagation(); openEventDetailsModal(ev); });
                footer.appendChild(btn);

                card.appendChild(body);
                card.appendChild(footer);

                grid.appendChild(card);

                // Attach upload handler for this card's pencil button
                (function(evItem, cardElem){
                    const editBtn = cardElem.querySelector('.evento-cover-edit');
                    const fileInput = cardElem.querySelector('.evento-cover-input');
                    if (!editBtn || !fileInput) return;

                    editBtn.addEventListener('click', function(e){
                        e.preventDefault();
                        fileInput.click();
                    });

                    fileInput.addEventListener('change', async function(evChange){
                        const file = fileInput.files && fileInput.files[0];
                        if (!file) return;
                        // Basic client-side validation
                        if (!file.type.startsWith('image/')) { alert('Por favor selecciona una imagen válida.'); return; }
                        if (file.size > 5 * 1024 * 1024) { alert('La imagen debe ser menor a 5MB.'); return; }

                        const form = new FormData();
                        form.append('cover', file);

                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                        try{
                            editBtn.setAttribute('disabled', 'disabled');
                            const res = await fetch('/eventos/' + encodeURIComponent(evItem.id_evento || evItem.id) + '/cover', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': csrf
                                },
                                body: form
                            });
                            if (!res.ok) {
                                const err = await res.json().catch(()=>({}));
                                throw new Error(err.error || 'upload_failed');
                            }
                            const j = await res.json();
                            // Update UI: set background image
                            const newUrl = j.url || ('/storage/' + (j.ruta_imagen || '').replace(/^\//, ''));
                            const bgDiv = cardElem.querySelector('.absolute.inset-0');
                            if (bgDiv) bgDiv.style.backgroundImage = `url('${newUrl}')`;
                            showSuccessModal('Portada actualizada');
                        }catch(err){
                            console.error('Cover upload failed', err);
                            const msg = (err && err.message) ? err.message : 'No se pudo subir la imagen. Intenta nuevamente.';
                            showErrorModal(msg);
                        }finally{
                            editBtn.removeAttribute('disabled');
                            fileInput.value = '';
                        }
                    });

                    // Hover/press animations for the edit button and animated label
                    const labelBox = cardElem.querySelector('.evento-cover-label');
                    const labelText = labelBox?.querySelector('.evento-cover-label-text');
                    if (labelBox && labelText) {
                        const computeWidth = () => (labelText.scrollWidth + 24) + 'px';
                        editBtn.addEventListener('mouseenter', () => {
                            const w = computeWidth();
                            labelBox.style.width = w;
                            labelBox.style.paddingLeft = '8px';
                            labelBox.style.paddingRight = '8px';
                            labelBox.style.opacity = '1';
                            editBtn.style.transform = 'scale(1.03)';
                        });
                        editBtn.addEventListener('mouseleave', () => {
                            labelBox.style.width = '0';
                            labelBox.style.paddingLeft = '0px';
                            labelBox.style.paddingRight = '0px';
                            labelBox.style.opacity = '0.98';
                            editBtn.style.transform = 'scale(1)';
                        });
                        editBtn.addEventListener('focus', () => { editBtn.dispatchEvent(new Event('mouseenter')); });
                        editBtn.addEventListener('blur', () => { editBtn.dispatchEvent(new Event('mouseleave')); });
                        editBtn.addEventListener('mousedown', () => { editBtn.style.transform = 'scale(0.96)'; });
                        document.addEventListener('mouseup', () => { editBtn.style.transform = 'scale(1.03)'; setTimeout(()=> editBtn.style.transform = 'scale(1)', 140); });
                    }
                })(ev, card);
            });

        }catch(e){ console.error('Failed loading anfitrion eventos', e); const empty = document.getElementById('anfitrion-eventos-empty'); if (empty) empty.textContent = 'No se pudieron cargar tus eventos.'; }
    }

    // Load events when the Eventos tab is opened (and on initial load if the eventos section is visible)
    document.querySelectorAll('.proveedor-tab[data-nav-target]').forEach(btn => {
        btn.addEventListener('click', function(){
            if (this.dataset.navTarget === 'eventos') {
                setTimeout(()=> loadAnfitrionEventos(), 80);
            }
        });
    });
    // Also try loading on page load if the eventos section is currently active
    if (document.querySelector('[data-section="eventos"]')?.classList.contains('is-active')) loadAnfitrionEventos();

    // Expose loader to other scripts so they can refresh the anfitrion eventos grid after actions
    try{ window.loadAnfitrionEventos = loadAnfitrionEventos; }catch(e){ console.warn('Could not expose loadAnfitrionEventos', e); }

    // Listen for custom event so other modules can trigger a refresh without coupling
    try{
        window.addEventListener && window.addEventListener('evify:eventoCreated', function(e){
            try{ loadAnfitrionEventos(); }catch(err){ console.warn('evify:eventoCreated handler failed', err); }
        });
    }catch(e){ /* non-fatal */ }

    // Open the evento modal in 'Crear nuevo evento' mode when the dashboard button is clicked
    try{
        const openBtn = document.getElementById('btn-open-crear-evento');
        if (openBtn) {
            openBtn.addEventListener('click', function(e){
                e.preventDefault();
                // ensure the modal partial exists on the page
                const evModal = document.getElementById('evento-modal');
                if (!evModal) {
                    console.warn('Evento modal not found in DOM. Make sure @include("partials.evento-modal") is present.');
                    return;
                }
                evModal.classList.remove('hidden');
                try{ showNuevoEvento(); }catch(err){ console.warn('showNuevoEvento not found', err); }
            });
        }
    }catch(e){ console.error('Failed to attach Crear Evento handler', e); }

    // --- Reservas loader for proveedor dashboard (reuses anfitrion card style) ---
    // Open solicitud details modal (similar style to event details)
    async function openSolicitudModal(solicitud){
        try{
            // remove existing
            const existing = document.getElementById('evify-solicitud-modal'); if (existing) existing.remove();
            const overlay = document.createElement('div');
            overlay.id = 'evify-solicitud-modal';
            overlay.setAttribute('role','dialog'); overlay.setAttribute('aria-modal','true');
            overlay.style.position = 'fixed'; overlay.style.inset = '0'; overlay.style.zIndex = '111000'; overlay.style.display = 'flex'; overlay.style.alignItems = 'center'; overlay.style.justifyContent = 'center'; overlay.style.background = 'rgba(0,0,0,0.35)';

            const panel = document.createElement('div'); panel.className = 'bg-white rounded-xl shadow-2xl w-full max-w-3xl overflow-hidden'; panel.style.maxHeight = '90vh'; panel.style.display = 'flex'; panel.style.flexDirection = 'column';

            // Header
            const header = document.createElement('div'); header.style.position='relative'; header.style.padding='18px 20px'; header.style.background = 'linear-gradient(90deg,#6366f1,#a78bfa)'; header.style.color = '#fff';
            const title = document.createElement('h3'); title.style.margin = '0'; title.style.fontSize = '18px'; title.style.fontWeight = '700'; title.textContent = solicitud.servicio_nombre || 'Solicitud';
            header.appendChild(title);
            const idLine = document.createElement('div'); idLine.style.marginTop = '6px'; idLine.style.fontSize = '13px'; idLine.style.opacity = '0.95'; idLine.textContent = 'ID: ' + (solicitud.id_solicitud || '—');
            header.appendChild(idLine);

            // status badge
            const estadoRaw = (solicitud.estado || '').toString().toLowerCase();
            let statusBg = '#fffbeb'; let statusColor = '#92400e'; let statusLabel = solicitud.estado || 'Cotizando';
            if (estadoRaw === 'aceptada') { statusBg = '#ecfdf5'; statusColor = '#065f46'; statusLabel = 'Aceptada'; }
            else if (estadoRaw === 'rechazada') { statusBg = '#fee2e2'; statusColor = '#991b1b'; statusLabel = 'Rechazada'; }
            const badge = document.createElement('div'); badge.style.position='absolute'; badge.style.right='18px'; badge.style.top='18px'; badge.style.padding='8px 12px'; badge.style.borderRadius='9999px'; badge.style.background = statusBg; badge.style.color = statusColor; badge.style.fontWeight = '700'; badge.style.fontSize = '13px'; badge.textContent = statusLabel;
            header.appendChild(badge);

            panel.appendChild(header);

            // Body
            const body = document.createElement('div'); body.style.padding = '18px'; body.style.overflow = 'auto'; body.style.flex = '1 1 auto';

            // Basic info grid
            const infoWrap = document.createElement('div'); infoWrap.style.display = 'grid'; infoWrap.style.gridTemplateColumns = '1fr 260px'; infoWrap.style.gap = '16px';

            const left = document.createElement('div');
            left.innerHTML = `
                <div style="margin-bottom:10px"><strong>Cantidad</strong><div style="color:#6b7280;margin-top:6px">${solicitud.cantidad ?? 1}</div></div>
                <div style="margin-bottom:10px"><strong>Tipo</strong><div style="color:#6b7280;margin-top:6px">${solicitud.tipo_cotizacion || '-'}</div></div>
                <div style="margin-bottom:10px"><strong>Subtotal</strong><div style="color:#6b7280;margin-top:6px">${(Number(solicitud.subtotal||0)).toLocaleString('es-MX',{style:'currency',currency:'MXN'})}</div></div>
            `;

            const right = document.createElement('div');
            right.innerHTML = `
                <div style="margin-bottom:10px"><strong>Evento</strong><div style="color:#6b7280;margin-top:6px">${solicitud.evento_nombre || '(no asociado)'}</div></div>
                <div style="margin-bottom:10px"><strong>Fecha / Hora</strong><div style="color:#6b7280;margin-top:6px">${solicitud.fecha_evento ? new Date(solicitud.fecha_evento).toLocaleString('es-ES',{year:'numeric',month:'short',day:'numeric'}) : '-'} ${solicitud.hora_evento?('· '+solicitud.hora_evento):''}</div></div>
                <div style="margin-bottom:6px"><strong>Dirección</strong><div style="color:#6b7280;margin-top:6px">${solicitud.evento_direccion || '-'}</div></div>
            `;

            infoWrap.appendChild(left); infoWrap.appendChild(right);
            body.appendChild(infoWrap);

            // Description placeholder (if servicio has description, but solicitud row doesn't) — keep space for map
            body.innerHTML += '<div style="margin-top:12px"><strong>Detalles</strong><div style="color:#374151;margin-top:8px">' + (solicitud.detalle || '(Sin detalles adicionales)') + '</div></div>';

            // Map area if coordinates provided (evento_latitud / evento_longitud)
            const lat = Number(solicitud.evento_latitud || solicitud.latitud || 0) || null;
            const lng = Number(solicitud.evento_longitud || solicitud.longitud || 0) || null;
            if (lat && lng) {
                const mapWrap = document.createElement('div'); mapWrap.style.marginTop = '12px'; mapWrap.style.borderRadius = '8px'; mapWrap.style.overflow = 'hidden'; mapWrap.style.background = '#e5e7eb'; mapWrap.style.height = '220px'; mapWrap.id = 'evify-solicitud-map';
                body.appendChild(mapWrap);
                try{
                    await loadLeafletIfNeeded();
                    const m = L.map(mapWrap, { scrollWheelZoom: false }).setView([lat,lng], 13);
                    const GEOAPIFY_KEY = '08d441a616494f2c9995ed31ca6e35bf';
                    L.tileLayer(`https://maps.geoapify.com/v1/tile/osm-bright/{z}/{x}/{y}.png?apiKey=${GEOAPIFY_KEY}`, { maxZoom: 19, attribution: '© OpenStreetMap contributors, © Geoapify' }).addTo(m);
                    L.marker([lat,lng]).addTo(m);
                }catch(e){ console.warn('Leaflet/init map failed for solicitud modal', e); }
            }

            panel.appendChild(body);

            // Footer with actions
            const footer = document.createElement('div'); footer.style.padding='14px'; footer.style.borderTop='1px solid #f1f5f9'; footer.style.display='flex'; footer.style.gap='8px'; footer.style.justifyContent='flex-end';

            const btnChat = document.createElement('button'); btnChat.className='evify-btn evify-btn-ghost'; btnChat.textContent='Abrir chat';
            btnChat.addEventListener('click', function(){ window.location.href = '/mensajes/solicitud/' + encodeURIComponent(solicitud.id_solicitud) + '/partner'; });

            const btnReject = document.createElement('button'); btnReject.className='evify-btn evify-btn-danger'; btnReject.textContent='Rechazar';
            btnReject.addEventListener('click', async function(){
                try{
                    const ok = await showConfirmDialog('Confirmar rechazo', '¿Confirmas que deseas rechazar esta solicitud?', { confirmText: 'Rechazar', cancelText: 'Cancelar', danger: true, pendingText: 'Rechazando…' });
                    if (!ok) return;
                    btnReject.disabled = true; btnReject.textContent = 'Rechazando…';
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                    const resp = await fetch('/solicitudes/' + encodeURIComponent(solicitud.id_solicitud) + '/reject', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
                    if (resp.ok) { try{ loadProveedorReservas(); }catch(e){} overlay.remove(); } else { alert('No fue posible rechazar la solicitud'); btnReject.disabled = false; btnReject.textContent = 'Rechazar'; }
                }catch(err){ console.error(err); alert('Error de red'); btnReject.disabled = false; btnReject.textContent = 'Rechazar'; }
            });

            const btnAccept = document.createElement('button'); btnAccept.className='evify-btn evify-btn-primary'; btnAccept.textContent='Aceptar';
            btnAccept.addEventListener('click', async function(){
                try{
                    const ok = await showConfirmDialog('Confirmar aceptación', '¿Confirmas que deseas aceptar esta solicitud?', { confirmText: 'Aceptar', cancelText: 'Cancelar', danger: false, pendingText: 'Aceptando…' });
                    if (!ok) return;
                    btnAccept.disabled = true; btnAccept.textContent = 'Aceptando…';
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                    const resp = await fetch('/solicitudes/' + encodeURIComponent(solicitud.id_solicitud) + '/accept', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
                    if (resp.ok) { try{ loadProveedorReservas(); }catch(e){} overlay.remove(); } else { alert('No fue posible aceptar la solicitud'); btnAccept.disabled = false; btnAccept.textContent = 'Aceptar'; }
                }catch(err){ console.error(err); alert('Error de red'); btnAccept.disabled = false; btnAccept.textContent = 'Aceptar'; }
            });

            const btnClose = document.createElement('button'); btnClose.className='evify-btn evify-btn-ghost'; btnClose.textContent='Cerrar'; btnClose.addEventListener('click', ()=> overlay.remove());
            // If solicitud is in terminal state, show Delete + Chat in modal; otherwise show Reject/Accept
            try{
                const terminalStatesModal = ['aceptada','aceptado','rechazada','rechazado','finalizado','cancelado'];
                const est = (solicitud.estado || '').toString().toLowerCase();
                footer.appendChild(btnChat);
                if (!terminalStatesModal.includes(est)) {
                    footer.appendChild(btnReject);
                    footer.appendChild(btnAccept);
                } else {
                    // add delete button for terminal states
                    const btnDelete = document.createElement('button'); btnDelete.className = 'evify-btn evify-btn-danger'; btnDelete.textContent = 'Eliminar solicitud';
                    btnDelete.addEventListener('click', async function(){
                        try{
                            const ok = await showConfirmDialog('Confirmar eliminación', '¿Deseas eliminar esta solicitud de tu vista? Esta acción no afectará la base de datos.', { confirmText: 'Eliminar', cancelText: 'Cancelar', danger: true, pendingText: 'Eliminando…' });
                            if (!ok) return;
                            btnDelete.disabled = true; btnDelete.textContent = 'Eliminando…';
                            // Remove card from DOM using data attribute
                            try{
                                // persist hidden id so it survives reloads
                                try{ hideSolicitudInLocal(solicitud.id_solicitud); }catch(e){}
                                const selector = '[data-solicitud-id="' + (solicitud.id_solicitud || '') + '"]';
                                const cardEl = document.querySelector(selector);
                                if (cardEl && cardEl.remove) cardEl.remove();
                                // update empty message if needed
                                try{ const gridEl = document.getElementById('proveedor-reservas-grid'); if (gridEl && gridEl.children && gridEl.children.length === 0){ const emptyEl = document.getElementById('proveedor-reservas-empty'); if (emptyEl) emptyEl.textContent = 'No tienes reservas aún.'; } }catch(e){}
                                try{ overlay.remove(); }catch(e){}
                                try{ showModal('success','Solicitud eliminada','La solicitud fue removida de tu vista.'); }catch(e){}
                            }catch(inner){ console.warn('Could not remove card from DOM (modal delete)', inner); }
                        }catch(err){ console.error('Eliminar solicitud modal failed', err); alert('Error interno'); }
                        finally { try{ btnDelete.disabled = false; btnDelete.textContent = 'Eliminar solicitud'; }catch(e){} }
                    });
                    footer.appendChild(btnDelete);
                }
                footer.appendChild(btnClose);
            }catch(e){
                // fallback: append all
                footer.appendChild(btnChat); footer.appendChild(btnReject); footer.appendChild(btnAccept); footer.appendChild(btnClose);
            }
            panel.appendChild(footer);

            overlay.appendChild(panel); document.body.appendChild(overlay);
            overlay.addEventListener('click', function(e){ if (e.target === overlay) overlay.remove(); });
            document.addEventListener('keydown', function escHandler(e){ if (e.key === 'Escape'){ overlay.remove(); document.removeEventListener('keydown', escHandler); } });
        }catch(err){ console.error('openSolicitudModal failed', err); }
    }

    async function loadProveedorReservas(){
        try{
            const res = await fetch('/proveedor/reservas');
            if (!res.ok) throw new Error('network');
            const json = await res.json();
            let reservas = json.reservas || [];
            try{
                const hidden = getHiddenSolicitudes();
                if (Array.isArray(hidden) && hidden.length){
                    reservas = reservas.filter(rr => { try{ return !(rr && rr.id_solicitud && hidden.includes(String(rr.id_solicitud))); }catch(e){ return true; } });
                }
            }catch(e){ /* ignore persistence errors */ }
            const grid = document.getElementById('proveedor-reservas-grid');
            const empty = document.getElementById('proveedor-reservas-empty');
            if (!grid) return;
            grid.innerHTML = '';
            if (!reservas.length){
                if (empty) empty.textContent = 'No tienes reservas aún.';
                return;
            }
            if (empty) empty.textContent = '';

            reservas.forEach(r => {
                const card = document.createElement('article');
                card.className = 'bg-white rounded-2xl shadow-md border border-gray-100 overflow-hidden flex flex-col';

                // header image placeholder (no cover stored here) — use servicio id to fetch later if needed
                const imgWrap = document.createElement('div'); imgWrap.className = 'h-40 relative overflow-hidden bg-gradient-to-r from-indigo-600 to-purple-600';
                imgWrap.innerHTML = `<div class="absolute inset-0 opacity-20 bg-[url('/images/event-placeholder.jpg')] bg-cover bg-center"></div>`;
                card.appendChild(imgWrap);

                const body = document.createElement('div'); body.className = 'p-4 flex-1 flex flex-col';
                const title = document.createElement('h3'); title.className = 'font-semibold text-lg text-gray-900'; title.textContent = r.servicio_nombre || 'Reserva';
                body.appendChild(title);

                const when = document.createElement('div'); when.className = 'text-sm text-gray-500 mt-1';
                const fecha = r.fecha_evento ? (new Date(r.fecha_evento)).toLocaleDateString('es-ES', { year:'numeric', month:'short', day:'numeric' }) : '';
                when.textContent = (fecha || '') + (r.hora_evento ? (' · ' + (r.hora_evento||'')) : '');
                body.appendChild(when);

                const addr = document.createElement('div'); addr.className = 'text-sm text-gray-500 mt-2'; addr.textContent = r.evento_direccion || '';
                body.appendChild(addr);

                const stats = document.createElement('div'); stats.className = 'mt-4 flex items-center justify-between gap-3';
                const leftStats = document.createElement('div'); leftStats.className='flex flex-col';
                const cantidadSpan = document.createElement('div'); cantidadSpan.className='text-sm text-gray-600'; cantidadSpan.innerHTML = `<strong>${r.cantidad??1}</strong> unidades`;
                leftStats.appendChild(cantidadSpan);
                const estadoBadge = document.createElement('div'); estadoBadge.className='text-sm mt-1';
                const estadoText = (r.estado || '').toString().toLowerCase();
                let badgeHtml = '<span class="inline-block px-2 py-1 text-xs bg-yellow-50 text-yellow-700 rounded">Cotizando</span>';
                if (estadoText === 'aceptada') badgeHtml = '<span class="inline-block px-2 py-1 text-xs bg-green-50 text-green-700 rounded">Confirmada</span>';
                else if (estadoText === 'rechazada') badgeHtml = '<span class="inline-block px-2 py-1 text-xs bg-red-50 text-red-700 rounded">Rechazada</span>';
                estadoBadge.innerHTML = badgeHtml;
                leftStats.appendChild(estadoBadge);
                stats.appendChild(leftStats);

                const rightStats = document.createElement('div'); rightStats.className='text-right';
                const subtotal = Number(r.subtotal || 0).toLocaleString('es-MX', { style:'currency', currency:'MXN' });
                rightStats.innerHTML = `<div class="text-sm text-gray-500">Total</div><div class="text-lg font-semibold text-blue-600">${subtotal}</div>`;
                stats.appendChild(rightStats);

                body.appendChild(stats);

                const footer = document.createElement('div'); footer.className = 'p-4 border-t border-gray-100 bg-white';
                const actionsWrap = document.createElement('div'); actionsWrap.className = 'flex gap-2 items-end';

                // Ver solicitud button
                const btnDetails = document.createElement('button');
                btnDetails.className = 'flex-1 text-center px-4 py-2 rounded-lg bg-indigo-50 text-indigo-700 font-semibold hover:bg-indigo-100';
                btnDetails.textContent = 'Ver solicitud';
                btnDetails.addEventListener('click', function(){
                    try{ openSolicitudModal(r); }catch(e){ console.warn('openSolicitudModal missing, navigating to chat', e); try{ const url = '/mensajes/solicitud/' + encodeURIComponent(r.id_solicitud) + '/partner'; window.location.href = url; }catch(e2){ window.location.href = '/mensajes'; } }
                });

                // Three-dots action menu (replaces per-card Accept button)
                const menuContainer = document.createElement('div');
                menuContainer.style.position = 'relative';
                menuContainer.style.display = 'inline-flex';
                menuContainer.style.alignItems = 'flex-end';

                const menuBtn = document.createElement('button');
                menuBtn.setAttribute('aria-haspopup','true');
                menuBtn.setAttribute('aria-expanded','false');
                menuBtn.className = 'evify-menu-btn-square evify-action-btn';
                menuBtn.title = 'Más acciones';
                menuBtn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-600" viewBox="0 0 20 20" fill="currentColor"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4z"/></svg>`;

                const menuPopup = document.createElement('div');
                menuPopup.className = 'evify-menu-popup';

                const mAccept = document.createElement('button'); mAccept.className = 'evify-action-btn evify-menu-accept w-full text-left px-3 py-2 rounded'; mAccept.textContent = 'Aceptar';
                const mReject = document.createElement('button'); mReject.className = 'evify-action-btn w-full text-left px-3 py-2 rounded'; mReject.textContent = 'Rechazar'; mReject.style.color = 'var(--evify-accent)';
                const mChat = document.createElement('button'); mChat.className = 'evify-action-btn w-full text-left px-3 py-2 rounded'; mChat.textContent = 'Ir al chat'; mChat.style.color = 'var(--evify-accent)';
                const mDelete = document.createElement('button'); mDelete.className = 'evify-action-btn w-full text-left px-3 py-2 rounded'; mDelete.textContent = 'Eliminar solicitud'; mDelete.style.color = '#b91c1c';

                // If the solicitud is already in a terminal/handled state, hide Aceptar/Rechazar
                try{
                    const terminalStates = ['aceptada','aceptado','rechazada','rechazado','finalizado','cancelado'];
                    const rs = (r.estado || '').toString().toLowerCase();
                    if (terminalStates.includes(rs)) {
                        // For terminal states show Delete + Chat
                        menuPopup.appendChild(mDelete);
                        menuPopup.appendChild(mChat);
                    } else {
                        menuPopup.appendChild(mAccept);
                        menuPopup.appendChild(mReject);
                        menuPopup.appendChild(mChat);
                    }
                }catch(err){
                    // fallback: show all
                    menuPopup.appendChild(mAccept); menuPopup.appendChild(mReject); menuPopup.appendChild(mChat);
                }
                // append popup to body so it can float above card (avoid clipping from overflow:hidden)
                document.body.appendChild(menuPopup);
                // link popup and trigger for later reference (closing handler uses this)
                menuBtn._evify_popup = menuPopup;
                menuPopup._evify_trigger = menuBtn;
                menuContainer.appendChild(menuBtn);

                // Toggle menu (position as floating popup above the button)
                menuBtn.addEventListener('click', function(e){
                    e.stopPropagation();
                    const isOpen = menuPopup.classList.contains('evify-open');
                    if (!isOpen){
                        // position then show
                        // allow DOM paint
                        requestAnimationFrame(()=>{
                            try{
                                const rect = menuBtn.getBoundingClientRect();
                                // compute left so popup right aligns with button right
                                const popupW = menuPopup.offsetWidth || 180;
                                const left = Math.max(8, rect.left + window.scrollX + rect.width - popupW);
                                const top = rect.top + window.scrollY - (menuPopup.offsetHeight || 120) - 8;
                                menuPopup.style.left = left + 'px';
                                menuPopup.style.top = top + 'px';
                                menuPopup.classList.add('evify-open');
                                menuBtn.setAttribute('aria-expanded','true');
                            }catch(err){ console.warn('Could not position evify menu popup', err); }
                        });
                    } else {
                        menuPopup.classList.remove('evify-open');
                        menuBtn.setAttribute('aria-expanded','false');
                    }
                });

                // Accept action (with confirmation)
                mAccept.addEventListener('click', async function(e){
                    e.stopPropagation();
                    try{
                        const ok = await showConfirmDialog('Confirmar aceptación', '¿Confirmas que deseas aceptar esta solicitud?', { confirmText: 'Aceptar', cancelText: 'Cancelar', danger: false, pendingText: 'Aceptando…' });
                        if (!ok) return;
                        mAccept.disabled = true; mAccept.textContent = 'Aceptando…';
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                        const resp = await fetch('/solicitudes/' + encodeURIComponent(r.id_solicitud) + '/accept', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
                        if (resp.ok) {
                            try{ if (estadoBadge) estadoBadge.innerHTML = '<span class="inline-block px-2 py-1 text-xs bg-green-50 text-green-700 rounded">Confirmada</span>'; }catch(e){}
                            try{ menuPopup.innerHTML = ''; menuPopup.appendChild(mChat); menuPopup.classList.remove('evify-open'); if (menuPopup._evify_trigger) menuPopup._evify_trigger.setAttribute('aria-expanded','false'); }catch(e){}
                            try{ loadProveedorReservas(); }catch(e){}
                        } else {
                            const text = await resp.text().catch(()=>null);
                            alert('No se pudo aceptar la solicitud' + (text ? (': ' + text) : ''));
                        }
                    }catch(err){ console.error(err); alert('Error de red'); }
                    finally { try{ mAccept.disabled = false; mAccept.textContent = 'Aceptar'; }catch(e){} }
                });

                // Reject action (with confirmation)
                mReject.addEventListener('click', async function(e){
                    e.stopPropagation();
                    try{
                        const ok = await showConfirmDialog('Confirmar rechazo', '¿Confirmas que deseas rechazar esta solicitud?', { confirmText: 'Rechazar', cancelText: 'Cancelar', danger: true, pendingText: 'Rechazando…' });
                        if (!ok) return;
                        mReject.disabled = true; mReject.textContent = 'Rechazando…';
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                        const resp = await fetch('/solicitudes/' + encodeURIComponent(r.id_solicitud) + '/reject', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
                        if (resp.ok) {
                            try{ if (estadoBadge) estadoBadge.innerHTML = '<span class="inline-block px-2 py-1 text-xs bg-red-50 text-red-700 rounded">Rechazada</span>'; }catch(e){}
                            try{ menuPopup.innerHTML = ''; menuPopup.appendChild(mChat); menuPopup.classList.remove('evify-open'); if (menuPopup._evify_trigger) menuPopup._evify_trigger.setAttribute('aria-expanded','false'); }catch(e){}
                            try{ loadProveedorReservas(); }catch(e){}
                        } else {
                            const text = await resp.text().catch(()=>null);
                            alert('No fue posible rechazar la solicitud' + (text ? (': ' + text) : ''));
                        }
                    }catch(err){ console.error(err); alert('Error de red'); }
                    finally { try{ mReject.disabled = false; mReject.textContent = 'Rechazar'; }catch(e){} }
                });

                // Delete action (only removes from provider's view)
                mDelete.addEventListener('click', async function(e){
                    e.stopPropagation();
                    try{
                        const ok = await showConfirmDialog('Confirmar eliminación', '¿Deseas eliminar esta solicitud de tu vista? Esta acción no afectará la base de datos.', { confirmText: 'Eliminar', cancelText: 'Cancelar', danger: true, pendingText: 'Eliminando…' });
                        if (!ok) return;
                        mDelete.disabled = true; mDelete.textContent = 'Eliminando…';
                        // Remove the card element from the DOM (only client-side)
                        try{
                            // persist hidden id so it survives reloads
                            try{ hideSolicitudInLocal(r.id_solicitud); }catch(e){}
                            if (card && card.remove) card.remove();
                            // if grid is now empty, show empty message
                            try{ const gridEl = document.getElementById('proveedor-reservas-grid'); if (gridEl && gridEl.children && gridEl.children.length === 0){ const emptyEl = document.getElementById('proveedor-reservas-empty'); if (emptyEl) emptyEl.textContent = 'No tienes reservas aún.'; } }catch(e){}
                            try{ menuPopup.classList.remove('evify-open'); if (menuPopup._evify_trigger) menuPopup._evify_trigger.setAttribute('aria-expanded','false'); }catch(e){}
                            try{ showModal('success','Solicitud eliminada','La solicitud fue removida de tu vista.'); }catch(e){}
                        }catch(errInner){ console.warn('Could not remove card from DOM', errInner); }
                    }catch(err){ console.error('Eliminar solicitud (vista) failed', err); alert('Error interno'); }
                    finally { try{ mDelete.disabled = false; mDelete.textContent = 'Eliminar solicitud'; }catch(e){} }
                });

                // Chat action
                mChat.addEventListener('click', function(e){ e.stopPropagation(); window.location.href = '/mensajes/solicitud/' + encodeURIComponent(r.id_solicitud) + '/partner'; });

                actionsWrap.appendChild(btnDetails);
                actionsWrap.appendChild(menuContainer);
                footer.appendChild(actionsWrap);

                card.appendChild(body);
                card.appendChild(footer);

                grid.appendChild(card);
            });

        }catch(e){ console.error('Failed loading proveedor reservas', e); const empty = document.getElementById('proveedor-reservas-empty'); if (empty) empty.textContent = 'No se pudieron cargar tus reservas.'; }
    }

    // Load reservas when Reservas tab is opened
    document.querySelectorAll('.proveedor-tab[data-nav-target]').forEach(btn => {
        btn.addEventListener('click', function(){
            if (this.dataset.navTarget === 'reservas') {
                setTimeout(()=> loadProveedorReservas(), 80);
            }
        });
    });
    // Expose loader
    try{ window.loadProveedorReservas = loadProveedorReservas; }catch(e){ console.warn('Could not expose loadProveedorReservas', e); }

    // --- Dashboard widgets: servicios activos, reservas pendientes, ganancias, mensajes nuevos ---
    function formatCurrencyMXN(amount){
        try{ return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(Number(amount || 0)); }catch(e){ return '$' + (Number(amount||0).toFixed(2)); }
    }

    function isAcceptedState(text){
        if (!text) return false;
        const s = String(text).toLowerCase();
        return s.includes('acept') || s.includes('confirm') || s.includes('reserv');
    }

    async function updateDashboardWidgets(){
        try{
            // Servicios activos: count server-rendered service cards that show Activo badge
            try{
                const badges = document.querySelectorAll('[data-servicio-id] [data-status-badge]');
                let active = 0;
                badges.forEach(b => { try{ if ((b.textContent||'').toLowerCase().includes('activo')) active++; }catch(e){} });
                const elServicios = document.getElementById('widget-servicios-activos'); if (elServicios) elServicios.textContent = String(active);
            }catch(e){ /* ignore */ }

            // Fetch reservas stats for pending + compute earnings
            try{
                const res = await fetch('/proveedor/reservas');
                if (res.ok){
                    const j = await res.json();
                    const stats = j.stats || {};
                    // Pending (prefer server-provided stat)
                    const pending = (typeof stats.pending !== 'undefined') ? Number(stats.pending||0) : (Array.isArray(j.reservas) ? j.reservas.filter(r=> (r.estado||'').toString().toLowerCase().includes('cotiz')).length : 0);
                    const elPend = document.getElementById('widget-reservas-pendientes'); if (elPend) elPend.textContent = String(pending);

                    // Earnings: sum subtotal for accepted/confirmed/reserved states
                    let earned = 0;
                    if (Array.isArray(j.reservas)){
                        j.reservas.forEach(rr => { try{ const st = rr.estado || ''; if (isAcceptedState(st)){ const v = Number(rr.subtotal || rr.precio || 0) || 0; earned += v; } }catch(e){} });
                    }
                    const elG = document.getElementById('widget-ganancias'); if (elG) elG.textContent = formatCurrencyMXN(earned);
                }
            }catch(e){ console.warn('updateDashboardWidgets: reservas fetch failed', e); }

            // Mensajes nuevos: use notification unread-count endpoint (layout already uses it)
            try{
                const r2 = await fetch('/notificaciones/unread-count', { credentials: 'same-origin' });
                if (r2.ok){ const j2 = await r2.json(); const n = Number(j2.unread || 0); const elM = document.getElementById('widget-mensajes-nuevos'); if (elM) elM.textContent = n > 99 ? '99+' : String(n); }
            }catch(e){ /* ignore transient */ }

        }catch(err){ console.error('updateDashboardWidgets failed', err); }
    }

    // Run once on load and periodically refresh
    try{ updateDashboardWidgets(); setInterval(updateDashboardWidgets, 20000); }catch(e){ console.warn('Could not init dashboard widgets updater', e); }

    // --- Dashboard sub-containers: notificaciones y listas de solicitudes ---
    function formatDateShort(iso){ try{ if(!iso) return ''; const d = new Date(iso); return d.toLocaleDateString('es-ES', { year:'numeric', month:'short', day:'numeric' }) + (iso.indexOf('T')>-1 && d.getHours() ? (' · ' + d.toLocaleTimeString('es-ES',{hour:'2-digit',minute:'2-digit'})) : ''); }catch(e){ return iso || ''; } }

    function renderNotificationsList(containerId, items){
        const container = document.getElementById(containerId);
        if (!container) return;
        container.innerHTML = '';
        if (!Array.isArray(items) || items.length === 0){ container.innerHTML = '<div class="text-gray-500">No hay notificaciones recientes.</div>'; return; }
        items.slice(0,6).forEach(it => {
            const el = document.createElement('div'); el.className = 'flex items-start gap-3 p-2 rounded hover:bg-gray-50';
            const left = document.createElement('div'); left.className = 'flex-1';
            const title = document.createElement('div'); title.className = (it.leido ? 'text-sm text-gray-700' : 'text-sm font-semibold text-gray-900');
            title.textContent = it.mensaje || (it.title || 'Notificación');
            const preview = document.createElement('div'); preview.className = 'text-xs text-gray-500 mt-1'; preview.textContent = (it.datos && it.datos.preview) ? it.datos.preview : (it.preview || '');
            left.appendChild(title); left.appendChild(preview);

            const actions = document.createElement('div'); actions.className = 'flex-shrink-0 text-right';
            const date = document.createElement('div'); date.className = 'text-xs text-gray-400'; date.textContent = formatDateShort(it.created_at || it.fecha || it.fecha_creado || '');
            const open = document.createElement('a'); open.href = it.url_destino || '/mensajes'; open.className = 'text-xs text-indigo-600 hover:underline block mt-1'; open.textContent = 'Abrir';
            actions.appendChild(date); actions.appendChild(open);

            el.appendChild(left); el.appendChild(actions);
            container.appendChild(el);
        });
    }

    function renderSolicitudesCotizando(containerId, reservas){
        const container = document.getElementById(containerId);
        if (!container) return;
        container.innerHTML = '';
        const cotizando = (Array.isArray(reservas) ? reservas.filter(r => (r.estado||'').toString().toLowerCase() === 'cotizando') : []);
        if (!cotizando.length) { container.innerHTML = '<div class="text-gray-500">No hay solicitudes en cotización.</div>'; return; }
        cotizando.slice(0,6).forEach(r => {
            const item = document.createElement('div'); item.className = 'p-2 rounded hover:bg-gray-50 flex items-center justify-between';
            const left = document.createElement('div'); left.className = 'flex-1';
            const title = document.createElement('div'); title.className = 'text-sm font-medium text-gray-900'; title.textContent = r.servicio_nombre || 'Servicio';
            const meta = document.createElement('div'); meta.className = 'text-xs text-gray-500 mt-1'; meta.textContent = `${r.cantidad ?? 1} · ${formatDateShort(r.solicitud_created_at || r.created_at || r.createdAt || '')}`;
            left.appendChild(title); left.appendChild(meta);
            const actions = document.createElement('div'); actions.className = 'flex-shrink-0 text-right';
            const ver = document.createElement('button'); ver.className = 'text-xs text-indigo-600 hover:underline'; ver.textContent = 'Ver';
            ver.addEventListener('click', function(){ try{ openSolicitudModal(r); }catch(e){ window.location.href = '/mensajes/solicitud/' + encodeURIComponent(r.id_solicitud) + '/partner'; } });
            actions.appendChild(ver);
            item.appendChild(left); item.appendChild(actions);
            container.appendChild(item);
        });
    }

    function renderSolicitudesProximas(containerId, reservas){
        const container = document.getElementById(containerId);
        if (!container) return;
        container.innerHTML = '';
        const accepted = (Array.isArray(reservas) ? reservas.filter(r => isAcceptedState(r.estado || '') && (r.fecha_evento || r.fecha)) : []);
        if (!accepted.length){ container.innerHTML = '<div class="text-gray-500">No hay solicitudes aceptadas próximas.</div>'; return; }
        accepted.sort((a,b)=>{ const da = new Date(a.fecha_evento || a.fecha || 0); const db = new Date(b.fecha_evento || b.fecha || 0); return da - db; });
        accepted.slice(0,6).forEach(r => {
            const item = document.createElement('div'); item.className = 'p-2 rounded hover:bg-gray-50 flex items-center justify-between';
            const left = document.createElement('div'); left.className = 'flex-1';
            const title = document.createElement('div'); title.className = 'text-sm font-medium text-gray-900'; title.textContent = r.servicio_nombre || 'Servicio';
            const meta = document.createElement('div'); meta.className = 'text-xs text-gray-500 mt-1'; meta.textContent = `${formatDateShort(r.fecha_evento || r.fecha || '')} · ${r.evento_direccion || ''}`;
            left.appendChild(title); left.appendChild(meta);
            const actions = document.createElement('div'); actions.className = 'flex-shrink-0 text-right';
            const ver = document.createElement('button'); ver.className = 'text-xs text-indigo-600 hover:underline'; ver.textContent = 'Detalles';
            ver.addEventListener('click', function(){ try{ openSolicitudModal(r); }catch(e){ window.location.href = '/mensajes/solicitud/' + encodeURIComponent(r.id_solicitud) + '/partner'; } });
            actions.appendChild(ver);
            item.appendChild(left); item.appendChild(actions);
            container.appendChild(item);
        });
    }

    async function loadDashboardContainers(){
        try{
            // fetch reservas once and reuse
            let reservas = [];
            try{
                const res = await fetch('/proveedor/reservas');
                if (res.ok){ const j = await res.json(); reservas = j.reservas || []; try{ const hidden = getHiddenSolicitudes(); if (Array.isArray(hidden) && hidden.length) reservas = reservas.filter(rr => !(rr && rr.id_solicitud && hidden.includes(String(rr.id_solicitud)))); }catch(e){} }
            }catch(e){ console.warn('Could not fetch reservas for dashboard containers', e); }

            // render cotizando and proximas
            renderSolicitudesCotizando('proveedor-solicitudes-cotizando', reservas);
            renderSolicitudesProximas('proveedor-solicitudes-proximas', reservas);

            // fetch notifications
            try{
                const r = await fetch('/notificaciones');
                if (r.ok){ const j = await r.json(); const items = j.notificaciones || j.notifications || []; renderNotificationsList('proveedor-notificaciones', items); }
                else { const cont = document.getElementById('proveedor-notificaciones'); if (cont) cont.innerHTML = '<div class="text-gray-500">No fue posible cargar notificaciones.</div>'; }
            }catch(e){ console.warn('Could not fetch notificaciones', e); const cont = document.getElementById('proveedor-notificaciones'); if (cont) cont.innerHTML = '<div class="text-gray-500">No fue posible cargar notificaciones.</div>'; }
        }catch(err){ console.error('loadDashboardContainers failed', err); }
    }

    // wire refresh button and run once
    try{ document.getElementById('btn-refresh-notificaciones')?.addEventListener('click', function(e){ e.preventDefault(); loadDashboardContainers(); }); loadDashboardContainers(); setInterval(loadDashboardContainers, 30000); }catch(e){ console.warn('Could not init dashboard containers loader', e); }
});
