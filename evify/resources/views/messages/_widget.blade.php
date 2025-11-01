<div class="space-y-6" data-mensajes-role="{{ $role ?? 'proveedor' }}">
    <header class="space-y-2">
        <h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-purple-600 to-pink-600 bg-clip-text text-transparent">Mensajes</h1>
        <p class="text-gray-600 text-base lg:text-lg">Comunícate con tus clientes y proveedores.</p>
    </header>
    <div class="bg-white rounded-2xl shadow-lg p-4 lg:p-6 border border-gray-100">
      <div class="grid grid-cols-12 gap-4">
        <!-- Contacts column (mobile: full width; desktop: left column) -->
        <div id="mensajes-contacts-wrapper" class="col-span-12 lg:col-span-4">
          <div class="bg-white rounded shadow p-4 h-full">
            <h3 class="font-semibold mb-3">Contactos</h3>
            <div id="mensajes-contacts" class="space-y-2 text-sm text-gray-700">Cargando contactos...</div>
          </div>
        </div>

        <!-- Thread column (mobile: hidden until contact selected; desktop: right column) -->
        <div id="mensajes-thread-wrapper" class="col-span-12 lg:col-span-8">
          <div class="bg-white rounded shadow p-0 flex flex-col" style="height:520px">
            <!-- Mobile header: static user card with back button (visible only on small screens) -->
            <div id="mensajes-thread-header" class="flex items-center gap-3 p-3 border-b lg:hidden">
              <button id="mensajes-back-btn" class="p-2 rounded-md text-gray-600 hover:bg-gray-100">←</button>
              <div id="mensajes-thread-header-avatar" class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center text-sm font-semibold text-gray-700">U</div>
              <div class="flex-1">
                <div id="mensajes-thread-header-name" class="font-medium text-gray-900">Usuario</div>
                <div id="mensajes-thread-header-sub" class="text-xs text-gray-500">Última actividad</div>
              </div>
            </div>

            <div class="flex-1 overflow-auto p-4" id="mensajes-thread" style="max-height:420px">Selecciona un contacto para ver la conversación</div>

            <div id="mensajes-composer" class="mt-3 p-3">
              <div class="flex items-center gap-2">
                <textarea id="mensajes-input" class="flex-1 border rounded-lg p-2 h-10 leading-tight resize-none" rows="1" placeholder="Escribe tu mensaje..."></textarea>
                <input id="mensajes-image" type="file" accept="image/*" class="hidden" />
                <div id="mensajes-image-box" class="h-10 w-10 rounded-lg bg-gray-50 border border-dashed border-gray-200 flex items-center justify-center cursor-pointer" title="Adjuntar imagen">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7a4 4 0 0 1 8 0" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 14l2.5-3 2 2.5L16 11l4 5H6z" />
                  </svg>
                </div>
                <button id="mensajes-send" class="inline-flex items-center justify-center px-3 py-2 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-lg" aria-label="Enviar mensaje" title="Enviar mensaje">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 2L11 13" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 2L15 22l-4-9-9-4 18-7z" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
</div>

<script>
(function(){
  let selectedUser = null;
  const MESSAGES_ROLE = '{{ $role ?? 'proveedor' }}';
  const contactsWrapper = document.getElementById('mensajes-contacts-wrapper');
  const threadWrapper = document.getElementById('mensajes-thread-wrapper');
  const threadHeader = document.getElementById('mensajes-thread-header');
  const backBtn = document.getElementById('mensajes-back-btn');
  const composer = document.getElementById('mensajes-composer');

  function isMobileViewport(){
    // Tailwind 'lg' breakpoint is 1024px. Consider mobile < 1024px.
    return window.matchMedia('(max-width:1023px)').matches;
  }

  function showContactsMobile(){
    if (!contactsWrapper || !threadWrapper) return;
    contactsWrapper.classList.remove('hidden');
    contactsWrapper.classList.add('block');
    threadWrapper.classList.add('hidden');
    if (composer) composer.classList.add('hidden');
    if (threadHeader) { threadHeader.classList.add('hidden'); threadHeader.classList.remove('flex'); }
  }

  function showConversationMobile(){
    if (!contactsWrapper || !threadWrapper) return;
    contactsWrapper.classList.add('hidden');
    threadWrapper.classList.remove('hidden');
    threadWrapper.classList.add('block');
    if (composer) composer.classList.remove('hidden');
    if (threadHeader) { threadHeader.classList.remove('hidden'); threadHeader.classList.add('flex'); }
  }

  // Back button on mobile
  if (backBtn) backBtn.addEventListener('click', function(e){ e.preventDefault(); showContactsMobile(); });
  // Resize handler: when switching to desktop, reveal both panes; when switching to mobile, show contacts by default
  window.addEventListener('resize', function(){
    if (!contactsWrapper || !threadWrapper) return;
    if (!isMobileViewport()){
      contactsWrapper.classList.remove('hidden'); contactsWrapper.classList.add('block');
      threadWrapper.classList.remove('hidden'); threadWrapper.classList.add('block');
      if (composer) composer.classList.remove('hidden');
      if (threadHeader) { threadHeader.classList.add('hidden'); threadHeader.classList.remove('flex'); }
    } else {
      // mobile: default to contacts view
      showContactsMobile();
    }
  });
  async function loadContacts(){
    const root = document.getElementById('mensajes-contacts');
    root.textContent = 'Cargando...';
    try{
      const res = await fetch('/mensajes/contacts?rol=' + encodeURIComponent(MESSAGES_ROLE));
      if (!res.ok) throw new Error('no users');
      const users = await res.json();
      root.innerHTML = '';
      // keep a lookup of contacts for later auto-selection
      window._mensajes_contacts = users || [];
      users.forEach(u=>{
        const el = document.createElement('button');
        el.className = 'w-full flex items-center gap-3 text-left p-2 rounded hover:bg-gray-50';
        el.dataset.userId = u.id;
        // avatar: initials
        const avatar = document.createElement('div');
        avatar.className = 'h-9 w-9 rounded-full bg-gray-200 flex items-center justify-center text-xs font-semibold text-gray-700 flex-shrink-0';
        const initials = (u.name || '').split(' ').slice(0,2).map(s=>s.charAt(0).toUpperCase()).join('');
        avatar.textContent = initials || 'U';
        const meta = document.createElement('div'); meta.className = 'flex-1';
        const nameDiv = document.createElement('div'); nameDiv.className='text-sm font-medium text-gray-900'; nameDiv.textContent = u.name;
        const emailDiv = document.createElement('div'); emailDiv.className='text-xs text-gray-500'; emailDiv.textContent = u.email || '';
        meta.appendChild(nameDiv); meta.appendChild(emailDiv);
        el.appendChild(avatar); el.appendChild(meta);
        el.addEventListener('click', ()=>{ selectContact(u.id, u.name); });
        root.appendChild(el);
      });

      // If the page was opened with a solicitud id (from email/modal), try to auto-open the corresponding conversation
      try {
        const params = new URLSearchParams(window.location.search);
        const solicitudId = params.get('solicitud');
        if (solicitudId) {
          // ask server who is the partner for this solicitud in this role
          const pres = await fetch('/mensajes/solicitud/' + encodeURIComponent(solicitudId) + '/partner?rol=' + encodeURIComponent(MESSAGES_ROLE));
          if (pres.ok) {
            const pj = await pres.json();
            const partnerId = pj.partner_id;
            if (partnerId) {
              // try to find existing contact button
              const btn = root.querySelector('[data-user-id="'+partnerId+'"]');
              if (btn) {
                btn.click();
              } else {
                // add a temporary contact entry and open it
                const tmp = document.createElement('button');
                tmp.className = 'w-full text-left p-2 rounded hover:bg-gray-50';
                tmp.dataset.userId = partnerId;
                tmp.textContent = 'Contacto — ' + partnerId;
                tmp.addEventListener('click', ()=>{ selectContact(partnerId, 'Contacto'); });
                root.prepend(tmp);
                tmp.click();
              }
            }
          }
        }
        } catch(e) { console.warn('Auto-select solicitud failed', e); }

        // On small viewports ensure contacts list is visible initially
        if (isMobileViewport()) {
          showContactsMobile();
        }
    }catch(e){
      root.textContent = 'No fue posible cargar contactos';
    }
  }

  async function selectContact(id, name){
    selectedUser = id;
    document.getElementById('mensajes-thread').innerHTML = '<div class="p-4 text-sm text-gray-600">Cargando conversación con '+name+'...</div>';
    try{
      const res = await fetch('/mensajes/'+id+'/conversation?rol=' + encodeURIComponent(MESSAGES_ROLE));
      if (!res.ok) throw new Error('conv fail');
      const msgs = await res.json();
      renderThread(msgs);

      // Update mobile thread header info
      try {
        const headerName = document.getElementById('mensajes-thread-header-name');
        const headerAvatar = document.getElementById('mensajes-thread-header-avatar');
        const headerSub = document.getElementById('mensajes-thread-header-sub');
        if (headerName) headerName.textContent = name || 'Usuario';
        if (headerAvatar) headerAvatar.textContent = (name || 'U').split(' ').slice(0,2).map(s=>s.charAt(0).toUpperCase()).join('');
        if (headerSub) headerSub.textContent = '';
      } catch(e){ }

      // On mobile, switch to conversation view
      if (isMobileViewport()) {
        showConversationMobile();
      }
    }catch(e){
      document.getElementById('mensajes-thread').innerHTML = '<div class="p-4 text-sm text-red-600">No fue posible cargar la conversación.</div>';
    }
  }

  function renderThread(msgs){
    const root = document.getElementById('mensajes-thread');
    root.innerHTML = '';
    msgs.forEach(m=>{
      const isMine = (m.fk_id_emisor == {{ auth()->id() }});
      const wrapper = document.createElement('div');
      wrapper.className = 'p-2 mb-2 flex ' + (isMine ? 'justify-end' : 'justify-start');

      const bubble = document.createElement('div');
      bubble.className = 'max-w-[75%] rounded-lg p-3';
      // use system brand gradient for sent messages to match app colors
      if (isMine) bubble.classList.add('bg-gradient-to-r','from-purple-600','to-pink-600','text-white'); else bubble.classList.add('bg-gray-100','text-gray-900');

      const meta = document.createElement('div'); meta.className = 'text-xs ' + (isMine ? 'text-white/80' : 'text-gray-500');
      meta.textContent = (isMine ? 'Tú' : 'Otro') + ' • ' + new Date(m.created_at).toLocaleString();
      bubble.appendChild(meta);

      // Try to parse structured JSON (tickets, images)
      let parsed = null;
      try { parsed = JSON.parse(m.contenido); } catch(e) { parsed = null; }

      if (parsed && parsed.type === 'ticket') {
        const title = document.createElement('div'); title.className = (isMine ? 'font-semibold text-white' : 'font-semibold'); title.classList.add('mb-1');
        title.textContent = 'Solicitud #' + (parsed.solicitud_id || '');
        bubble.appendChild(title);

        const svc = document.createElement('div'); svc.className='text-sm'; svc.innerHTML = '<strong>Servicio:</strong> ' + escapeHtml(parsed.servicio?.nombre || '');
        const qty = document.createElement('div'); qty.className='text-sm'; qty.innerHTML = '<strong>Cantidad:</strong> ' + escapeHtml(String(parsed.cantidad || ''));
        const subtotal = document.createElement('div'); subtotal.className='text-sm'; subtotal.innerHTML = '<strong>Subtotal:</strong> ' + escapeHtml(String(parsed.subtotal || ''));
        const tipo = document.createElement('div'); tipo.className='text-sm'; tipo.innerHTML = '<strong>Tipo:</strong> ' + escapeHtml(parsed.tipo || '');
        const evento = document.createElement('div'); evento.className='text-sm mt-2';
        const eventoText = (parsed.evento?.nombre || '') + (parsed.evento?.fecha ? (' — ' + parsed.evento.fecha) : '') + (parsed.evento?.hora ? (' ' + parsed.evento.hora) : '') + (parsed.evento?.direccion ? (' — ' + parsed.evento.direccion) : '');
        evento.innerHTML = '<strong>Evento:</strong> ' + escapeHtml(eventoText);

        [svc, qty, subtotal, tipo, evento].forEach(n => bubble.appendChild(n));

        // actions for provider
        if (MESSAGES_ROLE === 'proveedor' && parsed.solicitud_id) {
          const actions = document.createElement('div'); actions.className='mt-3 flex gap-2';
          const acceptBtn = document.createElement('button'); acceptBtn.className='px-3 py-1 rounded bg-green-600 text-white text-sm'; acceptBtn.textContent='Aceptar';
          const rejectBtn = document.createElement('button'); rejectBtn.className='px-3 py-1 rounded bg-red-50 text-red-600 text-sm border border-red-200'; rejectBtn.textContent='Rechazar';

          acceptBtn.addEventListener('click', function(){
            showConfirm('Aceptar solicitud', '¿Confirmar aceptar la solicitud #'+parsed.solicitud_id+'?', async function(){
              try {
                const csrf = (document.querySelector('meta[name="csrf-token"]')||{}).content || '';
                const res = await fetch('/solicitudes/'+encodeURIComponent(parsed.solicitud_id)+'/accept', { method:'POST', headers:{ 'Content-Type':'application/json','X-CSRF-TOKEN': csrf }, body: JSON.stringify({}) });
                const j = await res.json();
                if (j && j.success) {
                  const actionEl = document.createElement('div'); actionEl.className='mt-3 text-sm text-green-700 font-semibold'; actionEl.textContent = 'Solicitud aceptada';
                  bubble.appendChild(actionEl);
                  acceptBtn.disabled = true; rejectBtn.disabled = true;
                } else {
                  alert('No se pudo aceptar la solicitud');
                }
              } catch(e){ console.error(e); alert('Error al aceptar'); }
            });
          });

          rejectBtn.addEventListener('click', function(){
            showConfirm('Rechazar solicitud', '¿Confirmar rechazar la solicitud #'+parsed.solicitud_id+'?', async function(){
              try {
                const csrf = (document.querySelector('meta[name="csrf-token"]')||{}).content || '';
                const res = await fetch('/solicitudes/'+encodeURIComponent(parsed.solicitud_id)+'/reject', { method:'POST', headers:{ 'Content-Type':'application/json','X-CSRF-TOKEN': csrf }, body: JSON.stringify({}) });
                const j = await res.json();
                if (j && j.success) {
                  const actionEl = document.createElement('div'); actionEl.className='mt-3 text-sm text-red-700 font-semibold'; actionEl.textContent = 'Solicitud rechazada';
                  bubble.appendChild(actionEl);
                  acceptBtn.disabled = true; rejectBtn.disabled = true;
                } else {
                  alert('No se pudo rechazar la solicitud');
                }
              } catch(e){ console.error(e); alert('Error al rechazar'); }
            });
          });

          actions.appendChild(acceptBtn); actions.appendChild(rejectBtn);
          bubble.appendChild(actions);
        }

      } else if (parsed && parsed.type === 'image') {
        const img = document.createElement('img'); img.src = parsed.url; img.alt = parsed.filename || 'Imagen'; img.className = 'rounded-md max-w-full h-auto mt-2';
        bubble.appendChild(img);
      } else {
        const body = document.createElement('div'); body.className = 'mt-1'; body.textContent = m.contenido;
        bubble.appendChild(body);
      }

      wrapper.appendChild(bubble);
      root.appendChild(wrapper);
    });
    root.scrollTop = root.scrollHeight;
  }

  function showConfirm(title, message, onConfirm){
    let modal = document.getElementById('mensajes-confirm-modal');
    if (!modal){
      modal = document.createElement('div'); modal.id = 'mensajes-confirm-modal';
      modal.innerHTML = `
        <div class="fixed inset-0 flex items-center justify-center z-50">
          <div class="absolute inset-0 bg-black opacity-50"></div>
          <div class="bg-white rounded-lg p-4 z-10 max-w-lg w-full mx-4">
            <div id="mensajes-confirm-title" class="font-semibold text-lg mb-2"></div>
            <div id="mensajes-confirm-message" class="text-sm text-gray-700 mb-4"></div>
            <div class="flex justify-end gap-2">
              <button id="mensajes-confirm-cancel" class="px-3 py-1 rounded bg-gray-100">Cancelar</button>
              <button id="mensajes-confirm-ok" class="px-3 py-1 rounded bg-blue-600 text-white">Confirmar</button>
            </div>
          </div>
        </div>
      `;
      document.body.appendChild(modal);
      document.getElementById('mensajes-confirm-cancel').addEventListener('click', hideConfirm);
    }
    document.getElementById('mensajes-confirm-title').textContent = title;
    document.getElementById('mensajes-confirm-message').textContent = message;
    modal.style.display = 'block';
    const ok = document.getElementById('mensajes-confirm-ok');
    const handler = async function(){
      try{ hideConfirm(); ok.removeEventListener('click', handler); await onConfirm(); }catch(e){ console.error(e); }
    };
    ok.addEventListener('click', handler);
  }

  function hideConfirm(){
    const modal = document.getElementById('mensajes-confirm-modal');
    if (modal) modal.style.display = 'none';
  }

  function escapeHtml(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

  document.addEventListener('click', function(e){
    if (e.target && e.target.matches && e.target.matches('#mensajes-send')) return; // handled below
  });

  document.getElementById('mensajes-send').addEventListener('click', async ()=>{
    const txt = document.getElementById('mensajes-input').value.trim();
    const fileInput = document.getElementById('mensajes-image');
    const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
    if (!txt && !hasFile) return;
    if (!selectedUser) { alert('Selecciona un contacto'); return; }
    document.getElementById('mensajes-send').disabled = true;
    try{
      const csrf = (document.querySelector('meta[name="csrf-token"]')||{}).content || '';
      let res, json = {};
      if (hasFile) {
        const fd = new FormData();
        fd.append('imagen', fileInput.files[0]);
        if (txt) fd.append('contenido', txt);
        fd.append('fk_id_receptor', selectedUser);
        fd.append('rol', MESSAGES_ROLE);
        // allow optional solicitud linkage if needed
        const solicitudId = new URLSearchParams(window.location.search).get('solicitud');
        if (solicitudId) fd.append('fk_id_solicitud', solicitudId);
        res = await fetch('/mensajes', { method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'X-Requested-With':'XMLHttpRequest'}, body: fd });
      } else {
        res = await fetch('/mensajes', { method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrf, 'X-Requested-With':'XMLHttpRequest'}, body: JSON.stringify({ fk_id_receptor: selectedUser, contenido: txt, rol: MESSAGES_ROLE }) });
      }

      try { json = await res.json(); } catch(e){ json = {}; }
      if (res.ok && json && json.mensaje){
        // re-render by appending sender bubble to thread
        const thread = document.getElementById('mensajes-thread');
        // reload conversation for correctness instead of manual append
        await selectContact(selectedUser, '');
        document.getElementById('mensajes-input').value = '';
        if (fileInput) fileInput.value = '';
      } else {
        const errMsg = (json && (json.error || json.message)) ? (json.error || json.message) : 'No fue posible enviar el mensaje';
        alert(errMsg);
      }
    }catch(e){ console.error(e); alert('Error al enviar'); }
    finally{ document.getElementById('mensajes-send').disabled = false; }
  });

  // Image box click / preview handling
  const imgBox = document.getElementById('mensajes-image-box');
  const imgInput = document.getElementById('mensajes-image');
  imgBox && imgBox.addEventListener('click', ()=> imgInput.click());
  imgInput && imgInput.addEventListener('change', function(){
    const f = this.files && this.files[0];
    if (!f) {
      // reset to placeholder
      imgBox.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7" /><path stroke-linecap="round" stroke-linejoin="round" d="M8 7a4 4 0 0 1 8 0" /><path stroke-linecap="round" stroke-linejoin="round" d="M8 14l2.5-3 2 2.5L16 11l4 5H6z" /></svg>`;
      return;
    }
    const reader = new FileReader();
    reader.onload = function(ev){
      imgBox.innerHTML = '';
      const img = document.createElement('img'); img.src = ev.target.result; img.className = 'h-10 w-10 rounded-md object-cover';
      imgBox.appendChild(img);
    };
    reader.readAsDataURL(f);
  });

  // Initial
  loadContacts();

  // Typing indicator: send typing ping when user types and poll for partner typing
  let typingTimer = null;
  const typingInterval = 2500; // how often to send ping while typing
  document.getElementById('mensajes-input').addEventListener('input', function(){
    if (!selectedUser) return;
    // send typing ping (debounced)
    if (typingTimer) clearTimeout(typingTimer);
    typingTimer = setTimeout(async function(){
      try{
        const csrf = (document.querySelector('meta[name="csrf-token"]')||{}).content || '';
        await fetch('/mensajes/typing', { method:'POST', headers:{ 'Content-Type':'application/json','X-CSRF-TOKEN': csrf }, body: JSON.stringify({ partner_id: selectedUser, rol: MESSAGES_ROLE }) });
      }catch(e){/* ignore */}
    }, 300);
  });

  // Poll partner typing status every 2s and show indicator in thread header
  setInterval(async function(){
    if (!selectedUser) return;
    try{
      const res = await fetch('/mensajes/typing?partner='+encodeURIComponent(selectedUser)+'&rol='+encodeURIComponent(MESSAGES_ROLE));
      if (res.ok){ const j = await res.json();
        const thread = document.getElementById('mensajes-thread');
        let indicator = document.getElementById('mensajes-typing-indicator');
        if (!indicator){ indicator = document.createElement('div'); indicator.id='mensajes-typing-indicator'; indicator.className='text-sm text-gray-500 p-2'; }
        if (j.typing){
          indicator.textContent = 'Escribiendo...';
          if (!thread.prependCalled) { thread.prepend(indicator); thread.prependCalled = true; }
        } else {
          if (indicator.parentElement) indicator.parentElement.removeChild(indicator);
          thread.prependCalled = false;
        }
      }
    }catch(e){ }
  }, 2000);
})();
</script>
