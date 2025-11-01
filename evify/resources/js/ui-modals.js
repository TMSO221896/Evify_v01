// Simple modal/confirm utility used across dashboard
(function(){
  function ensureContainer(){
    let el = document.getElementById('ui-modal');
    if (el) return el;
    el = document.createElement('div');
    el.id = 'ui-modal';
    el.innerHTML = `
    <div class="fixed inset-0 z-[80] hidden" data-modal-root>
      <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" data-modal-overlay></div>
      <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden" data-modal-panel>
          <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-2" data-modal-header>
            <div class="h-9 w-9 rounded-lg flex items-center justify-center" data-modal-icon></div>
            <h3 class="text-lg font-semibold text-gray-900" data-modal-title>Título</h3>
          </div>
          <div class="px-5 py-4 text-gray-700 text-sm" data-modal-message>Mensaje</div>
          <div class="px-5 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2" data-modal-actions>
            <button type="button" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100" data-modal-cancel>Cancelar</button>
            <button type="button" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-purple-600 hover:bg-purple-700" data-modal-confirm>Aceptar</button>
          </div>
        </div>
      </div>
    </div>`;
    document.body.appendChild(el);
    return el;
  }

  function iconFor(type){
    const common = 'h-5 w-5';
    const icon = (svg, ringClass) => `
      <span class="absolute inline-flex h-9 w-9 rounded-full ${ringClass} opacity-75 animate-ping"></span>
      ${svg}`;
    switch(type){
      case 'success': return icon(`<svg class="${common} relative text-green-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`, 'bg-green-300');
      case 'error': return icon(`<svg class="${common} relative text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M12 2a10 10 0 100 20 10 10 0 000-20z"/></svg>`, 'bg-red-300');
      case 'warning': return icon(`<svg class="${common} relative text-yellow-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>`, 'bg-yellow-300');
      default: return icon(`<svg class="${common} relative text-purple-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z"/></svg>`, 'bg-purple-300');
    }
  }

  function showModal({type='info', title='Información', message=''}={}){
    const root = ensureContainer().querySelector('[data-modal-root]');
    const overlay = root.querySelector('[data-modal-overlay]');
    const iconWrap = root.querySelector('[data-modal-icon]');
    const titleEl = root.querySelector('[data-modal-title]');
    const msgEl = root.querySelector('[data-modal-message]');
    const actions = root.querySelector('[data-modal-actions]');
    const cancelBtn = root.querySelector('[data-modal-cancel]');
    const confirmBtn = root.querySelector('[data-modal-confirm]');

  iconWrap.innerHTML = iconFor(type);
  iconWrap.className = `relative h-9 w-9 rounded-lg flex items-center justify-center ${type==='success'?'bg-green-100':type==='error'?'bg-red-100':type==='warning'?'bg-yellow-100':'bg-purple-100'}`;
    titleEl.textContent = title;
    msgEl.textContent = message;

    cancelBtn.classList.add('hidden');
    confirmBtn.textContent = 'Entendido';
    confirmBtn.className = 'px-4 py-2 rounded-lg text-sm font-semibold text-white bg-purple-600 hover:bg-purple-700';

    root.classList.remove('hidden');

    return new Promise((resolve)=>{
      function close(val){ root.classList.add('hidden'); resolve(val); }
      overlay.onclick = () => close(true);
      confirmBtn.onclick = () => close(true);
    });
  }

  function confirm({title='Confirmar', message='', confirmText='Aceptar', confirmStyle='primary'}={}){
    const root = ensureContainer().querySelector('[data-modal-root]');
    const overlay = root.querySelector('[data-modal-overlay]');
    const iconWrap = root.querySelector('[data-modal-icon]');
    const titleEl = root.querySelector('[data-modal-title]');
    const msgEl = root.querySelector('[data-modal-message]');
    const cancelBtn = root.querySelector('[data-modal-cancel]');
    const confirmBtn = root.querySelector('[data-modal-confirm]');

  iconWrap.innerHTML = iconFor('warning');
  iconWrap.className = 'relative h-9 w-9 rounded-lg flex items-center justify-center bg-yellow-100';
    titleEl.textContent = title;
    msgEl.textContent = message;

    cancelBtn.classList.remove('hidden');
    cancelBtn.textContent = 'Cancelar';
    confirmBtn.textContent = confirmText;
    confirmBtn.className = `px-4 py-2 rounded-lg text-sm font-semibold text-white ${confirmStyle==='danger'?'bg-red-600 hover:bg-red-700':'bg-purple-600 hover:bg-purple-700'}`;

    root.classList.remove('hidden');

    return new Promise((resolve)=>{
      function cleanup(){ overlay.onclick=null; cancelBtn.onclick=null; confirmBtn.onclick=null; }
      overlay.onclick = () => { root.classList.add('hidden'); cleanup(); resolve(false); };
      cancelBtn.onclick = () => { root.classList.add('hidden'); cleanup(); resolve(false); };
      confirmBtn.onclick = () => { root.classList.add('hidden'); cleanup(); resolve(true); };
    });
  }

  window.UI = { showModal, confirm };
})();
