document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('evify-search-compact');
  if (!form) return;

  const shell = form.querySelector('[data-header-search]');
  const catToggle = form.querySelector('[data-cat-toggle]');
  const catPop = form.querySelector('[data-cat-pop]');
  const catLabel = form.querySelector('[data-cat-label]');
  const catHidden = form.querySelector('input[name="categoria"]');

  const dateToggle = form.querySelector('[data-date-toggle]');
  const datePop = form.querySelector('[data-date-pop]');
  const dateLabel = form.querySelector('[data-date-label]');
  const dateHidden = form.querySelector('input[name="fecha"]');

  const servicioInput = form.querySelector('#servicio');
  const lugarField = form.querySelector('[data-field="lugar"]');
  const servicioField = form.querySelector('[data-field="servicio"]');
  const categoriaField = form.querySelector('[data-field="categoria"]');
  const fechaField = form.querySelector('[data-field="fecha"]');

  function flash(el){
    if(!el) return;
    el.classList.remove('field-flash');
    void el.offsetWidth;
    el.classList.add('field-flash');
  }

  // Label overflow detection: if a label doesn't fit, show '....'
  function adjustLabels(){
    form.querySelectorAll('[data-label]').forEach((lbl)=>{
      const full = lbl.getAttribute('data-label-full') || lbl.textContent.trim();
      // Temporarily set full text to measure
      lbl.textContent = full;
      // Allow browser to layout
      const fits = lbl.scrollWidth <= lbl.clientWidth + 1; // +1 to be lenient
      if(!fits){
        lbl.textContent = '....';
      } else {
        lbl.textContent = full;
      }
    });
  }

  // Run on load and on resize (debounced)
  adjustLabels();
  let rAF = 0;
  window.addEventListener('resize', ()=>{
    if(rAF) cancelAnimationFrame(rAF);
    rAF = requestAnimationFrame(adjustLabels);
  });

  // Backdrop to emphasize focus state
  let backdrop = null;
  function ensureBackdrop() {
    if (backdrop) return backdrop;
    backdrop = document.createElement('div');
    backdrop.setAttribute('data-search-backdrop', '');
    backdrop.style.position = 'fixed';
    backdrop.style.inset = '0';
    backdrop.style.background = 'rgba(2,6,23,0.20)';
    backdrop.style.backdropFilter = 'blur(0px)';
    backdrop.style.zIndex = '30';
    backdrop.addEventListener('click', () => {
      closeAllPopovers();
      if (document.activeElement) document.activeElement.blur();
    });
    return backdrop;
  }
  function openBackdrop() {
    const el = ensureBackdrop();
    if (!document.body.contains(el)) document.body.appendChild(el);
  }
  function closeBackdrop() {
    if (backdrop && backdrop.parentNode) backdrop.parentNode.removeChild(backdrop);
  }

  function setFocused(f) {
    if (!shell) return;
    if (f) {
      shell.classList.add('is-focused');
      openBackdrop();
    } else {
      shell.classList.remove('is-focused');
      closeBackdrop();
    }
  }

  // Focus/blur handling on the shell
  if (shell) {
    shell.addEventListener('focusin', () => setFocused(true));
    shell.addEventListener('focusout', (e) => {
      // Wait a tick to see if focus moved outside the shell entirely
      setTimeout(() => {
        if (!shell.contains(document.activeElement) && !isAnyPopoverOpen()) {
          setFocused(false);
        }
      }, 0);
    });
  }

  // Sub-field focus styling
  form.querySelectorAll('[data-field] input, [data-field] button').forEach((el)=>{
    el.addEventListener('focus', ()=>{
      const holder = el.closest('[data-field]');
      if(holder) holder.classList.add('is-active');
    });
    el.addEventListener('blur', ()=>{
      const holder = el.closest('[data-field]');
      if(holder) holder.classList.remove('is-active');
    });
  });

  function isAnyPopoverOpen() {
    return (catPop && !catPop.classList.contains('hidden')) || (datePop && !datePop.classList.contains('hidden'));
  }
  function closeAllPopovers() {
    if (catPop) catPop.classList.add('hidden');
    if (datePop) datePop.classList.add('hidden');
  }

  function getOpenOwner(){
    if (catPop && !catPop.classList.contains('hidden')) return 'categoria';
    if (datePop && !datePop.classList.contains('hidden')) return 'fecha';
    return null;
  }

  // Category dropdown logic
  if (catToggle && catPop && catHidden && catLabel) {
    catToggle.addEventListener('click', (e) => {
      e.preventDefault();
      // On mobile devices, open a full-screen popover for category selection
      const isMobile = window.innerWidth < 768;
      if (isMobile) {
        openMobilePopover('categoria', catPop);
        return;
      }
      const nowHidden = catPop.classList.contains('hidden');
      closeAllPopovers();
      if (nowHidden) {
        catPop.classList.remove('hidden');
        // animate
        catPop.classList.remove('enter');
        void catPop.offsetWidth;
        catPop.classList.add('enter');
      }
    });

    catPop.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-cat-value]');
      if (!btn) return;
      const val = btn.getAttribute('data-cat-value') || '';
      const text = btn.textContent.trim();
      catHidden.value = val;
      catLabel.textContent = text || 'Categoría';
      catPop.classList.add('hidden');
      // Move focus to date field toggle
      if (dateToggle) setTimeout(() => { dateToggle.focus(); flash(fechaField); }, 0);
    });
  }

  // Date picker logic
  if (dateToggle && datePop && dateHidden && dateLabel) {
    let view = null; // { y, m }
    const titleEl = datePop.querySelector('[data-cal-title]');
    const gridEl = datePop.querySelector('[data-cal-grid]');
    const prevBtn = datePop.querySelector('[data-cal-prev]');
    const nextBtn = datePop.querySelector('[data-cal-next]');

    function parseHiddenDate() {
      if (!dateHidden.value) return null;
      const parts = dateHidden.value.split('-').map(Number);
      if (parts.length !== 3) return null;
      return { y: parts[0], m: parts[1] - 1, d: parts[2] };
    }
    function formatISO(y, m, d) {
      const mm = String(m + 1).padStart(2, '0');
      const dd = String(d).padStart(2, '0');
      return `${y}-${mm}-${dd}`;
    }
    function formatLabel(y, m, d) {
      return `${String(d).padStart(2,'0')}/${String(m+1).padStart(2,'0')}/${y}`;
    }
    function monthNameEs(m) {
      return ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'][m];
    }

    function render() {
      if (!view) {
        const today = new Date();
        view = { y: today.getFullYear(), m: today.getMonth() };
      }
      const y = view.y, m = view.m;
      if (titleEl) titleEl.textContent = `${monthNameEs(m)} ${y}`;
      if (!gridEl) return;
      gridEl.innerHTML = '';
      const firstDay = new Date(y, m, 1);
      const start = (firstDay.getDay() + 6) % 7; // Monday=0
      const daysInMonth = new Date(y, m + 1, 0).getDate();
      for (let i = 0; i < start; i++) {
        const ph = document.createElement('div');
        ph.className = 'h-9';
        gridEl.appendChild(ph);
      }
      const selected = parseHiddenDate();
      for (let d = 1; d <= daysInMonth; d++) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = String(d);
        const isSelected = selected && selected.y === y && selected.m === m && selected.d === d;
        btn.className = 'h-9 rounded-md text-sm hover:bg-indigo-50';
        if (isSelected) btn.className += ' bg-indigo-600 text-white hover:bg-indigo-600';
        btn.addEventListener('click', () => {
          dateHidden.value = formatISO(y, m, d);
          dateLabel.textContent = formatLabel(y, m, d);
          datePop.classList.add('hidden');
          // Submit the form automatically after selecting date
          form.requestSubmit ? form.requestSubmit() : form.submit();
        });
        gridEl.appendChild(btn);
      }
    }

    function openDate() {
      const sel = parseHiddenDate();
      if (sel) view = { y: sel.y, m: sel.m };
      else { const t = new Date(); view = { y: t.getFullYear(), m: t.getMonth() }; }
      render();
      datePop.classList.remove('hidden');
      datePop.classList.remove('enter');
      void datePop.offsetWidth;
      datePop.classList.add('enter');
    }

    dateToggle.addEventListener('click', (e) => {
      e.preventDefault();
      const isMobile = window.innerWidth < 768;
      if (isMobile) {
        // open a mobile date picker overlay (use native date input)
        openMobileDatePicker(dateHidden, dateLabel);
        return;
      }
      const willOpen = datePop.classList.contains('hidden');
      closeAllPopovers();
      if (willOpen) openDate();
    });
    if (prevBtn) prevBtn.addEventListener('click', () => { view.m--; if (view.m < 0) { view.m = 11; view.y--; } render(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { view.m++; if (view.m > 11) { view.m = 0; view.y++; } render(); });
  }

  // Mobile popover helpers
  function openMobilePopover(type, contentEl){
    // Create overlay
    let overlay = document.getElementById('mobile-popover-overlay');
    if (!overlay){
      overlay = document.createElement('div');
      overlay.id = 'mobile-popover-overlay';
      overlay.className = 'fixed inset-0 bg-white z-50 p-4 overflow-auto';
      overlay.innerHTML = `<div class="flex items-center justify-between mb-3"><div class="font-semibold text-lg">Seleccionar ${type === 'categoria' ? 'categoría' : type}</div><button id="mobile-popover-close" class="p-2">Cerrar</button></div><div id="mobile-popover-body"></div>`;
      document.body.appendChild(overlay);
      overlay.querySelector('#mobile-popover-close').addEventListener('click', ()=> overlay.remove());
      overlay.addEventListener('click', (e)=>{ if (e.target === overlay) overlay.remove(); });
    }
    const body = overlay.querySelector('#mobile-popover-body');
    body.innerHTML = '';
    if (contentEl){
      // clone available options
      const clone = contentEl.cloneNode(true);
      // remove positioning constraints
      clone.style.position = 'static';
      clone.classList.remove('absolute','right-0');
      // rebind option click
      clone.querySelectorAll('[data-cat-value]').forEach(btn => btn.addEventListener('click', (ev)=>{
        const val = btn.getAttribute('data-cat-value') || '';
        const text = btn.textContent.trim();
        const hidden = document.querySelector('input[name="categoria"]');
        const label = document.querySelector('[data-cat-label]');
        if (hidden) hidden.value = val;
        if (label) label.textContent = text || 'Categoría';
        overlay.remove();
        // submit form automatically on mobile to speed UX
        const form = document.getElementById('evify-search-compact'); if (form) form.requestSubmit ? form.requestSubmit() : form.submit();
      }));
      body.appendChild(clone);
    }
  }

  function openMobileDatePicker(dateHidden, dateLabel){
    // create overlay with native date input
    let overlay = document.getElementById('mobile-popover-overlay');
    if (!overlay){
      overlay = document.createElement('div');
      overlay.id = 'mobile-popover-overlay';
      overlay.className = 'fixed inset-0 bg-white z-50 p-4 overflow-auto';
      overlay.innerHTML = `<div class="flex items-center justify-between mb-3"><div class="font-semibold text-lg">Seleccionar fecha</div><button id="mobile-popover-close" class="p-2">Cerrar</button></div><div id="mobile-popover-body"></div>`;
      document.body.appendChild(overlay);
      overlay.querySelector('#mobile-popover-close').addEventListener('click', ()=> overlay.remove());
      overlay.addEventListener('click', (e)=>{ if (e.target === overlay) overlay.remove(); });
    }
    const body = overlay.querySelector('#mobile-popover-body');
    body.innerHTML = '';
    const input = document.createElement('input');
    input.type = 'date';
    input.className = 'w-full p-3 border rounded-lg';
    if (dateHidden && dateHidden.value) input.value = dateHidden.value;
    const btn = document.createElement('button'); btn.className = 'mt-3 w-full rounded-lg bg-indigo-600 text-white p-3'; btn.textContent = 'Seleccionar';
    btn.addEventListener('click', ()=>{
      if (dateHidden) dateHidden.value = input.value;
      if (dateLabel) dateLabel.textContent = (input.value ? (input.value.split('-').reverse().join('/')) : 'Selecciona el día del evento');
      overlay.remove();
      const form = document.getElementById('evify-search-compact'); if (form) form.requestSubmit ? form.requestSubmit() : form.submit();
    });
    body.appendChild(input); body.appendChild(btn);
  }

  // Advance from servicio to categoria on Enter or when leaving with text
  if (servicioInput && catToggle) {
    servicioInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        closeAllPopovers();
        catToggle.click();
        flash(categoriaField);
      }
    });
    servicioInput.addEventListener('blur', () => {
      if (servicioInput.value && !isAnyPopoverOpen()) {
        setTimeout(()=>{ catToggle.click(); flash(categoriaField); }, 0);
      }
    });
  }

  // Click outside to close popovers
  document.addEventListener('click', (e) => {
    const insideShell = shell && (shell.contains(e.target));
    const insideCat = catPop && catPop.contains(e.target);
    const insideDate = datePop && datePop.contains(e.target);
    const insideCatToggle = catToggle && catToggle.contains(e.target);
    const insideDateToggle = dateToggle && dateToggle.contains(e.target);
    if (!insideShell && !insideCat && !insideDate && !insideCatToggle && !insideDateToggle) {
      closeAllPopovers();
      // Also remove focus state if nothing is focused inside shell
      if (shell && !shell.contains(document.activeElement)) setFocused(false);
    }
  });

  // Close open popovers when hovering or focusing any other field
  const fields = [
    {name:'lugar', el: lugarField},
    {name:'servicio', el: servicioField},
    {name:'categoria', el: categoriaField},
    {name:'fecha', el: fechaField},
  ].filter(f => !!f.el);

  fields.forEach(({name, el}) => {
    el.addEventListener('mouseenter', () => {
      const owner = getOpenOwner();
      if (owner && owner !== name) closeAllPopovers();
    });
    el.addEventListener('focusin', () => {
      const owner = getOpenOwner();
      if (owner && owner !== name) closeAllPopovers();
    });
    // Also close on pointer down inside a different field to feel instant
    el.addEventListener('pointerdown', () => {
      const owner = getOpenOwner();
      if (owner && owner !== name) closeAllPopovers();
    });
  });

  // ESC to close
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAllPopovers();
      if (shell) shell.querySelectorAll('input,button,select,textarea').forEach(el => el.blur());
      setFocused(false);
    }
  });

  // After selecting category, focus should move to date toggle (handled above).
  // After selecting a suggestion in location (handled in home.js delegation), focus goes to servicio input.
  // Add a global hook to flash servicio when location suggestion is chosen.
  document.addEventListener('click', (e) => {
    const sug = e.target.closest('[data-suggest-item]');
    if (sug && servicioInput) {
      setTimeout(()=>{ flash(servicioField); }, 30);
    }
  }, true);
});
