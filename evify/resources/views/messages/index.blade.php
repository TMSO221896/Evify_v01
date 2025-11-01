@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto p-6">
  <div class="grid grid-cols-12 gap-4">
    <div class="col-span-4">
      <div class="bg-white rounded shadow p-4">
        <h3 class="font-semibold mb-3">Contactos</h3>
        <div id="mensajes-contacts" class="space-y-2 text-sm text-gray-700">Cargando contactos...</div>
      </div>
    </div>
    <div class="col-span-8">
      <div class="bg-white rounded shadow p-4 flex flex-col" style="height:600px">
        <div class="flex-1 overflow-auto" id="mensajes-thread" style="max-height:520px">Selecciona un contacto para ver la conversación</div>
        <div class="mt-3">
          <div class="flex items-center gap-2">
            <textarea id="mensajes-input" class="flex-1 border rounded-lg p-2 h-10 leading-tight resize-none" rows="1" placeholder="Escribe tu mensaje..."></textarea>
            <button id="mensajes-send" class="inline-flex items-center justify-center px-3 py-2 bg-blue-600 text-white rounded-lg" aria-label="Enviar mensaje" title="Enviar mensaje">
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

<script>
(function(){
  let selectedUser = null;
  const MESSAGES_ROLE = '{{ session('active_role') ?? 'proveedor' }}';
  async function loadContacts(){
    const root = document.getElementById('mensajes-contacts');
    root.textContent = 'Cargando...';
    try{
      const res = await fetch('/mensajes/contacts?rol=' + encodeURIComponent(MESSAGES_ROLE));
      if (!res.ok) throw new Error('no users');
      const users = await res.json();
      root.innerHTML = '';
      users.forEach(u=>{
        const el = document.createElement('button');
        el.className = 'w-full text-left p-2 rounded hover:bg-gray-50 flex items-center gap-3';
        const avatar = document.createElement('div'); avatar.className='h-8 w-8 rounded-full bg-gray-200 flex items-center justify-center text-xs font-semibold text-gray-700 flex-shrink-0';
        const initials = (u.name || '').split(' ').slice(0,2).map(s=>s.charAt(0).toUpperCase()).join('');
        avatar.textContent = initials || 'U';
        const meta = document.createElement('div'); meta.className='flex-1';
        const nameDiv = document.createElement('div'); nameDiv.className='text-sm font-medium text-gray-900'; nameDiv.textContent = u.name;
        const emailDiv = document.createElement('div'); emailDiv.className='text-xs text-gray-500'; emailDiv.textContent = u.email || '';
        meta.appendChild(nameDiv); meta.appendChild(emailDiv);
        el.appendChild(avatar); el.appendChild(meta);
        el.dataset.userId = u.id;
        el.addEventListener('click', ()=>{ selectContact(u.id, u.name); });
        root.appendChild(el);
      });
    }catch(e){
      root.textContent = 'No fue posible cargar contactos';
    }
  }

  async function selectContact(id, name){
    selectedUser = id;
    document.getElementById('mensajes-thread').innerHTML = '<div class="p-4 text-sm text-gray-600">Cargando conversación con '+name+'...</div>';
    try{
      const res = await fetch('/mensajes/'+id+'/conversation');
      if (!res.ok) throw new Error('conv fail');
      const msgs = await res.json();
      renderThread(msgs);
    }catch(e){
      document.getElementById('mensajes-thread').innerHTML = '<div class="p-4 text-sm text-red-600">No fue posible cargar la conversación.</div>';
    }
  }

      function renderThread(msgs){
    const root = document.getElementById('mensajes-thread');
    root.innerHTML = '';
    msgs.forEach(m=>{
      const el = document.createElement('div');
      el.className = 'p-2 mb-2';
      el.innerHTML = `<div class="text-xs text-gray-500">${m.fk_id_emisor==` + {{ auth()->id() }} + ` ? 'Tú' : 'Otro'} • ${new Date(m.created_at).toLocaleString()}</div><div class="mt-1">${escapeHtml(m.contenido)}</div>`;
      root.appendChild(el);
    });
    root.scrollTop = root.scrollHeight;
  }

  function escapeHtml(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

  document.getElementById('mensajes-send').addEventListener('click', async ()=>{
    const txt = document.getElementById('mensajes-input').value.trim();
    if (!txt) return;
    if (!selectedUser) { alert('Selecciona un contacto'); return; }
    document.getElementById('mensajes-send').disabled = true;
    try{
      const csrf = (document.querySelector('meta[name="csrf-token"]')||{}).content || '';
      const res = await fetch('/mensajes', { method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrf, 'X-Requested-With':'XMLHttpRequest'}, body: JSON.stringify({ fk_id_receptor: selectedUser, contenido: txt }) });
      const json = await res.json();
      if (json && json.mensaje){
        const thread = document.getElementById('mensajes-thread');
        const el = document.createElement('div'); el.className='p-2 mb-2'; el.innerHTML = `<div class="text-xs text-gray-500">Tú • ${new Date(json.mensaje.created_at).toLocaleString()}</div><div class="mt-1">${escapeHtml(json.mensaje.contenido)}</div>`;
        thread.appendChild(el); thread.scrollTop = thread.scrollHeight;
        document.getElementById('mensajes-input').value = '';
      } else {
        alert('No fue posible enviar el mensaje');
      }
    }catch(e){ console.error(e); alert('Error al enviar'); }
    finally{ document.getElementById('mensajes-send').disabled = false; }
  });

  // Initial
  loadContacts();
})();
</script>
@endsection
