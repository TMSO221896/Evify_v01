// Servicios Wizard - Right drawer multi-step form con autocomplete de direcciones y dropzone de imágenes

document.addEventListener('DOMContentLoaded', () => {
  const drawer = document.getElementById('servicio-wizard');
  if (!drawer) return;

  const overlay = drawer.querySelector('[data-wizard-overlay]');
  const panel = drawer.querySelector('[data-wizard-panel]');
  const closeBtn = drawer.querySelector('[data-wizard-close]');
  const prevBtn = drawer.querySelector('[data-wizard-prev]');
  const nextBtn = drawer.querySelector('[data-wizard-next]');
  const steps = Array.from(drawer.querySelectorAll('[data-wizard-step]'));
  const indicator = drawer.querySelector('[data-wizard-steps-indicator]');
  const stepCounter = drawer.querySelector('[data-step-counter]');
  const openers = Array.from(document.querySelectorAll('#btn-nuevo-servicio, #card-add-servicio'));

  // Geoapify API key provista por el usuario
  const GEOAPIFY_KEY = '08d441a616494f2c9995ed31ca6e35bf';

  let current = 0; // index 0..n-1
  let selectedFiles = []; // nuevas imágenes en memoria para reordenar
  let existingImages = []; // imágenes existentes (solo visualización en edición)

  // Utils
  function debounce(fn, delay = 250) {
    let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
  }

  function setIndicator() {
    if (!indicator) return;
    const items = Array.from(indicator.children);
    items.forEach((el, idx) => {
      el.classList.toggle('is-active', idx === current);
      el.classList.toggle('text-gray-900', idx === current);
      el.classList.toggle('font-semibold', idx === current);
    });
    if (stepCounter) stepCounter.textContent = `Paso ${current + 1} de ${steps.length}`;
  }

  function showStep(idx) {
    steps.forEach((s, i) => { if (i === idx) s.classList.remove('hidden'); else s.classList.add('hidden'); });
    current = idx;
    if (prevBtn) prevBtn.disabled = current === 0;
    if (nextBtn) nextBtn.textContent = current === steps.length - 1 ? 'Finalizar' : 'Siguiente';
    setIndicator();
    // Conditional blocks
    const tipo = drawer.querySelector('input[name="tipo_cotizacion"]:checked')?.value || 'por_invitados';
    drawer.querySelectorAll('[data-when]').forEach(el => { el.style.display = (el.getAttribute('data-when') === tipo) ? '' : 'none'; });
    const tipoDur = drawer.querySelector('input[name="tipo_duracion"]:checked')?.value || 'fija';
    drawer.querySelectorAll('[data-duracion]').forEach(el => { el.classList.toggle('hidden', el.getAttribute('data-duracion') !== tipoDur); });
  }

  function openDrawer(){
    drawer.classList.remove('hidden');
    requestAnimationFrame(() => {
      overlay?.classList.remove('opacity-0');
      panel?.classList.remove('translate-x-full');
    });
    showStep(0);
  }

  function closeDrawer(){
    overlay?.classList.add('opacity-0');
    panel?.classList.add('translate-x-full');
    const finalize = () => {
      drawer.classList.add('hidden');
      panel.removeEventListener('transitionend', finalize);
      // reset images state
      selectedFiles = [];
      existingImages = [];
      const preview = drawer.querySelector('[data-preview-imagenes]');
      if (preview) preview.innerHTML = '';
      const existingWrap = drawer.querySelector('[data-existing-imagenes]');
      if (existingWrap) existingWrap.innerHTML = '';
      const existingBlock = drawer.querySelector('[data-existing-block]');
      if (existingBlock) existingBlock.classList.add('hidden');
    };
    panel.addEventListener('transitionend', finalize);
  }

  openers.forEach(btn => btn.addEventListener('click', (e) => { e.preventDefault(); setModeCreate(); openDrawer(); }));
  if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
  if (overlay) overlay.addEventListener('click', closeDrawer);

  if (prevBtn) prevBtn.addEventListener('click', () => { if (current > 0) showStep(current - 1); });

  // Submit
  if (nextBtn) nextBtn.addEventListener('click', async () => {
    if (current < steps.length - 1) {
      showStep(current + 1);
      return;
    }

  // Finalizar -> enviar
  const form = drawer.querySelector('form');
  let fd = new FormData(form);
    // Reemplazar imágenes por el orden seleccionado
    fd.delete('imagenes[]');
    selectedFiles.forEach(file => fd.append('imagenes[]', file));

    // Loading state
    nextBtn.disabled = true;
    const originalText = nextBtn.textContent;
    nextBtn.textContent = 'Guardando...';

    try {
      const url = editState.id ? `/proveedor/servicios/${editState.id}` : '/proveedor/servicios';
      const method = editState.id ? 'POST' : 'POST';
      if (editState.id) fd.append('_method', 'PUT');
      const response = await fetch(url, {
        method,
        body: fd,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
      });
      const data = await response.json();
      if (response.ok) {
        await (window.UI?.showModal({ type: 'success', title: editState.id ? 'Servicio actualizado' : 'Servicio creado', message: editState.id ? 'Los cambios se han guardado correctamente.' : 'El servicio se creó correctamente.' }) || Promise.resolve());
        window.location.reload();
      } else {
        window.UI?.showModal({ type: 'error', title: 'Error', message: data.message || 'No se pudo guardar el servicio' });
        nextBtn.disabled = false; nextBtn.textContent = originalText;
      }
    } catch (err) {
      console.error(err);
      window.UI?.showModal({ type: 'error', title: 'Error de red', message: 'Error al conectar con el servidor' });
      nextBtn.disabled = false; nextBtn.textContent = originalText;
    }
  });

  // React to toggles
  drawer.querySelectorAll('input[name="tipo_cotizacion"]').forEach(r => r.addEventListener('change', () => showStep(current)));
  drawer.querySelectorAll('input[name="tipo_duracion"]').forEach(r => r.addEventListener('change', () => showStep(current)));

  // ==========================
  // Zonas de cobertura
  // ==========================
  const zonasWrapper = drawer.querySelector('[data-zonas-wrapper]');
  const addZonaBtn = drawer.querySelector('[data-add-zona]');

  function reindexZonas() {
    const zones = zonasWrapper ? Array.from(zonasWrapper.children) : [];
    zones.forEach((block, idx) => {
      block.querySelectorAll('input[name^="zonas["]').forEach(inp => {
        const name = inp.getAttribute('name');
        const updated = name.replace(/zonas\[(\d+)\]/, `zonas[${idx}]`);
        inp.setAttribute('name', updated);
      });
    });
  }

  function createZonaBlock(index) {
    const div = document.createElement('div');
    div.className = 'relative grid grid-cols-1 gap-3 border rounded-xl p-3 bg-white shadow-sm';
    div.innerHTML = `
      <div class="flex items-center justify-between">
        <label class="text-sm font-semibold text-gray-900">Dirección completa</label>
        <button type="button" class="p-2 rounded-lg text-red-600 hover:bg-red-50" title="Eliminar zona" data-remove-zona>
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7h6m-7 0V5a2 2 0 012-2h2a2 2 0 012 2v2m7 0H5"/></svg>
        </button>
      </div>
      <div class="relative">
        <input type="text" name="zonas[${index}][direccion]" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 pr-10" placeholder="Calle, número, colonia, ciudad..." data-autocomplete />
        <div class="absolute z-10 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-lg hidden" data-suggestions></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm text-gray-700">Latitud</label>
          <input type="number" step="0.00000001" name="zonas[${index}][latitud]" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500" placeholder="Ej. 19.4326" />
        </div>
        <div>
          <label class="block text-sm text-gray-700">Longitud</label>
          <input type="number" step="0.00000001" name="zonas[${index}][longitud]" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500" placeholder="Ej. -99.1332" />
        </div>
      </div>`;

    // Attach autocomplete handlers
    const dirInput = div.querySelector('[data-autocomplete]');
    const sugBox = div.querySelector('[data-suggestions]');
    const latInput = div.querySelector(`input[name="zonas[${index}][latitud]"]`);
    const lonInput = div.querySelector(`input[name="zonas[${index}][longitud]"]`);
    attachAutocomplete(dirInput, sugBox, latInput, lonInput);

    return div;
  }

  function attachAutocomplete(input, sugBox, latInput, lonInput) {
    const fetchSuggestions = debounce(async (q) => {
      if (!q || q.length < 3) { sugBox.classList.add('hidden'); sugBox.innerHTML = ''; return; }
      try {
        const url = `https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(q)}&apiKey=${GEOAPIFY_KEY}&limit=5&lang=es`;
        const res = await fetch(url);
        const data = await res.json();
        const items = (data.features || []).map(f => {
          const [lon, lat] = f.geometry.coordinates;
          const text = f.properties.formatted || `${f.properties.address_line1 || ''} ${f.properties.address_line2 || ''}`;
          return { text, lat, lon };
        });
        if (!items.length) { sugBox.classList.add('hidden'); sugBox.innerHTML = ''; return; }
        sugBox.innerHTML = items.map((it, i) => `
          <button type="button" class="w-full text-left px-3 py-2 hover:bg-purple-50 flex items-start gap-2" data-idx="${i}">
            <svg class="h-4 w-4 mt-0.5 text-purple-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 12.414a4 4 0 10-5.657 5.657l4.243 4.243a8 8 0 101.414-11.314l-4.243 4.243z"/></svg>
            <span class="text-sm text-gray-900">${it.text}</span>
          </button>`).join('');
        sugBox.classList.remove('hidden');
        // Click select
        Array.from(sugBox.querySelectorAll('[data-idx]')).forEach((btn, i) => {
          btn.addEventListener('click', () => {
            const it = items[i];
            input.value = it.text;
            if (latInput) latInput.value = it.lat;
            if (lonInput) lonInput.value = it.lon;
            sugBox.classList.add('hidden');
            sugBox.innerHTML = '';
          });
        });
      } catch(err) {
        console.error('Geoapify error', err);
      }
    }, 300);

    input.addEventListener('input', (e) => fetchSuggestions(e.target.value));
    input.addEventListener('focus', (e) => fetchSuggestions(e.target.value));
    document.addEventListener('click', (e) => { if (!sugBox.contains(e.target) && e.target !== input) { sugBox.classList.add('hidden'); } });
  }

  if (zonasWrapper && addZonaBtn) {
    addZonaBtn.addEventListener('click', () => {
      const index = zonasWrapper.children.length;
      zonasWrapper.appendChild(createZonaBlock(index));
    });

    // Inicializar autocomplete para la primera zona si existe
    const first = zonasWrapper.querySelector('[data-autocomplete]');
    if (first) {
      const sug = zonasWrapper.querySelector('[data-suggestions]');
      const lat = zonasWrapper.querySelector('input[name^="zonas[0][latitud]"]');
      const lon = zonasWrapper.querySelector('input[name^="zonas[0][longitud]"]');
      attachAutocomplete(first, sug, lat, lon);
    }

    // Remove zona (delegado)
    zonasWrapper.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-remove-zona]');
      if (!btn) return;
      const block = btn.closest('.grid');
      if (block && zonasWrapper.children.length > 1) {
        block.remove();
        reindexZonas();
      }
    });
  }

  // ==========================
  // Imágenes: dropzone + previews con reorder
  // ==========================
  const dropzone = drawer.querySelector('[data-dropzone]');
  const fileInput = drawer.querySelector('[data-file-input]');
  const preview = drawer.querySelector('[data-preview-imagenes]');
  const existingWrap = drawer.querySelector('[data-existing-imagenes]');
  const existingBlock = drawer.querySelector('[data-existing-block]');
  const limitHelp = drawer.querySelector('[data-images-limit-help]');

  function renderPreviews() {
    if (!preview) return;
    preview.innerHTML = '';
    selectedFiles.forEach((file, idx) => {
      const url = URL.createObjectURL(file);
      const item = document.createElement('div');
      item.className = 'relative aspect-square rounded overflow-hidden ring-1 ring-gray-200 group';
      item.setAttribute('draggable', 'true');
      item.dataset.index = String(idx);
      item.innerHTML = `
        <img src="${url}" class="h-full w-full object-cover"/>
        <span class="absolute top-1 left-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white/90 text-gray-700 ring-1 ring-gray-200">${idx === 0 ? 'Portada' : idx + 1}</span>
        <button type="button" class="absolute top-1 right-1 p-1.5 rounded-full bg-red-600 text-white opacity-0 group-hover:opacity-100 transition-opacity shadow-lg hover:bg-red-700" data-remove-image="${idx}">
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      `;
      // Remove button handler
      const removeBtn = item.querySelector(`[data-remove-image="${idx}"]`);
      if (removeBtn) {
        removeBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          selectedFiles.splice(idx, 1);
          renderPreviews();
          if (limitHelp) {
            const left = Math.max(0, 5 - existingImages.length - selectedFiles.length);
            limitHelp.textContent = `Máximo 5 imágenes. Te quedan ${left}. Formatos: JPG, PNG. 2MB c/u.`;
          }
        });
      }
      // Drag handlers
      item.addEventListener('dragstart', (e) => {
        e.dataTransfer.setData('text/plain', idx.toString());
      });
      item.addEventListener('dragover', (e) => { e.preventDefault(); });
      item.addEventListener('drop', (e) => {
        e.preventDefault();
        const from = parseInt(e.dataTransfer.getData('text/plain'), 10);
        const to = idx;
        if (from === to) return;
        const moved = selectedFiles.splice(from, 1)[0];
        selectedFiles.splice(to, 0, moved);
        renderPreviews();
      });
      preview.appendChild(item);
    });
  }

  function renderExisting() {
    if (!existingWrap || !existingBlock) return;
    existingWrap.innerHTML = '';
    if (!existingImages.length) { existingBlock.classList.add('hidden'); return; }
    existingBlock.classList.remove('hidden');
    existingImages.forEach((img, idx) => {
      const item = document.createElement('div');
      item.className = 'relative aspect-square rounded overflow-hidden ring-1 ring-gray-200 group';
      const src = (img.url_imagen || '').startsWith('http') ? img.url_imagen : (`/storage/${img.url_imagen}`);
      item.innerHTML = `
        <img src="${src}" class="h-full w-full object-cover"/>
        <span class="absolute top-1 left-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white/90 text-gray-700 ring-1 ring-gray-200">${idx === 0 ? 'Portada' : idx + 1}</span>
        <button type="button" class="absolute top-1 right-1 p-1.5 rounded-full bg-red-600 text-white opacity-0 group-hover:opacity-100 transition-opacity shadow-lg hover:bg-red-700" data-remove-existing="${idx}">
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      `;
      // Remove button handler for existing images
      const removeBtn = item.querySelector(`[data-remove-existing="${idx}"]`);
      if (removeBtn) {
        removeBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          // Usar modal personalizado si está disponible
          if (typeof window.UI?.showModal === 'function') {
            window.UI.showModal({
              type: 'confirm',
              title: 'Eliminar imagen',
              message: '¿Estás seguro de eliminar esta imagen? Esta acción no se puede deshacer.',
              onConfirm: () => {
                existingImages.splice(idx, 1);
                renderExisting();
                if (limitHelp) {
                  const left = Math.max(0, 5 - existingImages.length - selectedFiles.length);
                  limitHelp.textContent = `Máximo 5 imágenes. Te quedan ${left}. Formatos: JPG, PNG. 2MB c/u.`;
                }
              }
            });
          } else {
            // Fallback al confirm nativo
            if (confirm('¿Estás seguro de eliminar esta imagen?')) {
              existingImages.splice(idx, 1);
              renderExisting();
              if (limitHelp) {
                const left = Math.max(0, 5 - existingImages.length - selectedFiles.length);
                limitHelp.textContent = `Máximo 5 imágenes. Te quedan ${left}. Formatos: JPG, PNG. 2MB c/u.`;
              }
            }
          }
        });
      }
      existingWrap.appendChild(item);
    });
  }

  function addFiles(files) {
    const list = Array.from(files || []);
    // Enforce limit: máximo 5 total
    const max = 5;
    const remaining = Math.max(0, max - existingImages.length - selectedFiles.length);
    if (list.length > remaining) {
      const allowed = list.slice(0, remaining);
      if (allowed.length) selectedFiles = selectedFiles.concat(allowed);
      if (typeof window.UI?.showModal === 'function') window.UI.showModal({ type: 'warning', title: 'Límite de imágenes', message: `Solo puedes subir ${max} imágenes en total. Te quedan ${remaining}.` });
    } else {
      selectedFiles = selectedFiles.concat(list);
    }
    renderPreviews();
    if (limitHelp) {
      const left = Math.max(0, 5 - existingImages.length - selectedFiles.length);
      limitHelp.textContent = `Máximo 5 imágenes. Te quedan ${left}. Formatos: JPG, PNG. 2MB c/u.`;
    }
  }

  if (dropzone && fileInput) {
    dropzone.addEventListener('click', () => fileInput.click());
    dropzone.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('border-purple-400'); });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('border-purple-400'));
    dropzone.addEventListener('drop', (e) => {
      e.preventDefault(); dropzone.classList.remove('border-purple-400');
      addFiles(e.dataTransfer.files);
    });
    fileInput.addEventListener('change', (e) => addFiles(e.target.files));
  }

  // ==========================
  // Edit mode support exposed globally
  // ==========================
  const editState = { id: null };
  function setModeCreate() {
    editState.id = null;
    // reset form
    const form = drawer.querySelector('form');
    form.reset();
    selectedFiles = [];
    existingImages = [];
    renderPreviews();
    renderExisting();
    if (limitHelp) limitHelp.textContent = 'Máximo 5 imágenes. Formatos: JPG, PNG. 2MB c/u.';
  }
  function setModeEdit(servicio) {
    editState.id = servicio.id_servicio;
    const form = drawer.querySelector('form');
    // Básicos
    form.querySelector('[name="fk_id_categoria"]').value = servicio.fk_id_categoria || (servicio.categoria?.id_categoria ?? '');
    form.querySelector('[name="nombre"]').value = servicio.nombre || '';
    form.querySelector('[name="descripcion"]').value = servicio.descripcion || '';
    // Cotización
    if (servicio.tipo_cotizacion) {
      const r = form.querySelector(`input[name="tipo_cotizacion"][value="${servicio.tipo_cotizacion}"]`);
      if (r) r.checked = true;
    }
    form.querySelector('[name="precio"]').value = servicio.precio ?? '';
    // Capacidad/Duración
    if (servicio.duracion_fija_horas) {
      form.querySelector('input[name="tipo_duracion"][value="fija"]').checked = true;
      form.querySelector('[name="duracion_fija_horas"]').value = servicio.duracion_fija_horas;
    } else {
      form.querySelector('input[name="tipo_duracion"][value="rango"]').checked = true;
      if (form.querySelector('[name="duracion_min_horas"]')) form.querySelector('[name="duracion_min_horas"]').value = servicio.duracion_min_horas ?? '';
      if (form.querySelector('[name="duracion_max_horas"]')) form.querySelector('[name="duracion_max_horas"]').value = servicio.duracion_max_horas ?? '';
    }
    form.querySelector('[name="invitados_min"]').value = servicio.invitados_min ?? '';
    form.querySelector('[name="invitados_max"]').value = servicio.invitados_max ?? '';
    // Operativa
    form.querySelector('[name="anticipacion_valor"]').value = servicio.anticipacion_valor ?? '';
    if (servicio.anticipacion_unidad) form.querySelector('[name="anticipacion_unidad"]').value = servicio.anticipacion_unidad;
    form.querySelector('[name="recuperacion_valor"]').value = servicio.recuperacion_valor ?? '';
    if (form.querySelector('[name="recuperacion_unidad"]')) form.querySelector('[name="recuperacion_unidad"]').value = servicio.recuperacion_unidad ?? '';
    if (form.querySelector('[name="eventos_simultaneos"]')) form.querySelector('[name="eventos_simultaneos"]').value = servicio.eventos_simultaneos ?? 1;
    if (form.querySelector('[name="incluye_transporte"]')) form.querySelector('[name="incluye_transporte"]').checked = !!servicio.incluye_transporte;

    // Zonas (simple: limpiar y recrear)
    const zonasWrapper = drawer.querySelector('[data-zonas-wrapper]');
    if (zonasWrapper) {
      zonasWrapper.innerHTML = '';
      (servicio.zonas_cobertura || servicio.zonasCobertura || []).forEach((z, idx) => {
        const block = createZonaBlock(idx);
        block.querySelector(`[name="zonas[${idx}][direccion]"]`).value = z.direccion || '';
        block.querySelector(`[name="zonas[${idx}][latitud]"]`).value = z.latitud || '';
        block.querySelector(`[name="zonas[${idx}][longitud]"]`).value = z.longitud || '';
        zonasWrapper.appendChild(block);
      });
      if (!zonasWrapper.children.length) zonasWrapper.appendChild(createZonaBlock(0));
    }

    // Previews desde URLs existentes (no re-subimos en edición)
    selectedFiles = [];
    existingImages = (servicio.imagenes || servicio.imagenes_servicio || []).slice(0, 5);
    renderExisting();
    renderPreviews();
    if (limitHelp) {
      const left = Math.max(0, 5 - existingImages.length);
      limitHelp.textContent = `Máximo 5 imágenes. Puedes agregar ${left} nuevas.`;
    }
  }

  window.ServiciosWizard = {
    openCreate: () => { setModeCreate(); openDrawer(); },
    openEdit: (servicio) => { setModeEdit(servicio); openDrawer(); },
  };
});
