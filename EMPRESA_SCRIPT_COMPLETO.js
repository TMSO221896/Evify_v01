// ============================================================================
// SCRIPT COMPLETO PARA EMPRESA (Dashboard Proveedor)
// Replicación exacta del comportamiento del perfil del anfitrión
// ============================================================================
// Este script debe insertarse en @push('scripts') en proveedor.blade.php
// Reemplaza el script existente de Empresa

(function(){
	const sectionSelector = '.proveedor-dashboard__section[data-section="mi-empresa"]';
	const section = document.querySelector(sectionSelector);
	if (!section) return;

	// ===== Referencias a elementos =====
	const editToggle = document.getElementById('empresa-edit-toggle');
	const headerActions = document.getElementById('empresa-edit-actions');
	const headerSave = document.getElementById('empresa-btn-save-top');
	const headerCancel = document.getElementById('empresa-btn-cancel-top');
	const viewFields = Array.from(section.querySelectorAll('.view-field'));
	const editFields = Array.from(section.querySelectorAll('.edit-field'));
	const avatarWrapper = document.getElementById('empresa-avatar-wrapper');
	const avatarOverlay = document.getElementById('empresa-avatar-overlay');
	const avatarImg = document.getElementById('empresa-foto-img');
	const avatarFallback = document.getElementById('empresa-foto-fallback');

	// ===== Avatar Cropper State =====
	let pendingCroppedBlobEmpresa = null;
	const initialAvatarUrl = avatarImg ? avatarImg.src : '';

	// Create cropping modal markup dynamically
	const cropModalHtml = `
		<div id="crop-modal-empresa" class="fixed inset-0 z-50 hidden items-center justify-center" style="background: rgba(0,0,0,0.35);">
			<div class="bg-white rounded-2xl p-4 w-[92vw] max-w-2xl shadow-lg">
				<h3 class="text-lg font-semibold mb-2">Ajustar foto de empresa</h3>
				<div class="flex gap-3">
					<div class="flex-1 flex flex-col items-center">
						<div class="w-full max-w-xs mb-3">
							<div class="w-full rounded-full overflow-hidden bg-gray-100 flex items-center justify-center" style="aspect-ratio:1/1;">
								<canvas id="crop-canvas-empresa" class="w-full rounded-full bg-gray-100"></canvas>
							</div>
						</div>
						<div class="w-full flex items-center gap-2">
							<input id="crop-file-input-empresa" type="file" accept="image/*" class="hidden" />
							<button id="crop-select-file-empresa" type="button" class="flex-1 px-3 py-2 system-btn rounded-lg btn-anim">Seleccionar imagen</button>
							<button id="crop-clear-file-empresa" type="button" class="px-3 py-2 border rounded-lg hidden btn-anim">Limpiar</button>
						</div>
					</div>
					<div class="w-40 flex flex-col gap-3 items-center">
						<label class="text-sm text-gray-600">Zoom</label>
						<input id="crop-zoom-empresa" type="range" min="1" max="3" step="0.01" value="1" />
						<button id="crop-confirm-empresa" type="button" class="mt-4 px-3 py-2 system-btn rounded-lg btn-anim">Aplicar</button>
						<button id="crop-cancel-empresa" type="button" class="mt-2 px-3 py-2 border rounded-lg btn-anim">Cancelar</button>
					</div>
				</div>
			</div>
		</div>`;
	
	// Only insert if doesn't exist
	if (!document.getElementById('crop-modal-empresa')) {
		document.body.insertAdjacentHTML('beforeend', cropModalHtml);
	}

	const cropModal = document.getElementById('crop-modal-empresa');
	const cropCanvas = document.getElementById('crop-canvas-empresa');
	const cropZoom = document.getElementById('crop-zoom-empresa');
	const cropConfirm = document.getElementById('crop-confirm-empresa');
	const cropCancel = document.getElementById('crop-cancel-empresa');
	const cropFileInput = document.getElementById('crop-file-input-empresa');
	const cropSelectFile = document.getElementById('crop-select-file-empresa');
	const cropClearFile = document.getElementById('crop-clear-file-empresa');

	let cropImg = new Image();
	let imgScale = 1;
	let imgOffset = { x: 0, y: 0 };
	let dragging = false;
	let lastPos = { x: 0, y: 0 };

	function resizeCanvasToContainer(){
		if (!cropCanvas) return;
		const container = cropCanvas.parentElement || cropCanvas;
		const rect = container.getBoundingClientRect();
		const size = Math.min(Math.max(Math.floor(Math.min(rect.width, rect.height)), 200), 640);
		const ratio = window.devicePixelRatio || 1;
		cropCanvas.style.width = size + 'px';
		cropCanvas.style.height = size + 'px';
		cropCanvas.width = Math.floor(size * ratio);
		cropCanvas.height = Math.floor(size * ratio);
		const ctx = cropCanvas.getContext('2d');
		ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
	}

	function repaintCropCanvas(){
		const ctx = cropCanvas.getContext('2d');
		const size = Math.min(cropCanvas.clientWidth, cropCanvas.clientHeight);
		ctx.clearRect(0,0,size,size);
		if (cropImg && cropImg.width) {
			const iw = cropImg.width * imgScale;
			const ih = cropImg.height * imgScale;
			const cx = (size - iw) / 2 + imgOffset.x;
			const cy = (size - ih) / 2 + imgOffset.y;
			ctx.save();
			ctx.beginPath(); ctx.arc(size/2, size/2, size/2, 0, Math.PI*2); ctx.closePath(); ctx.clip();
			ctx.drawImage(cropImg, cx, cy, iw, ih);
			ctx.restore();
			ctx.beginPath(); ctx.arc(size/2, size/2, size/2-1, 0, Math.PI*2); ctx.strokeStyle = 'rgba(255,255,255,0.6)'; ctx.lineWidth = 2; ctx.stroke();
		} else {
			ctx.fillStyle = '#f3f4f6'; ctx.beginPath(); ctx.arc(size/2, size/2, size/2, 0, Math.PI*2); ctx.fill();
		}
	}

	if (cropCanvas) {
		cropCanvas.addEventListener('pointerdown', function(e){ dragging = true; lastPos = { x: e.clientX, y: e.clientY }; try{ cropCanvas.setPointerCapture(e.pointerId); }catch(ex){} });
		cropCanvas.addEventListener('pointermove', function(e){ if (!dragging) return; const dx = e.clientX - lastPos.x; const dy = e.clientY - lastPos.y; imgOffset.x += dx; imgOffset.y += dy; lastPos = { x: e.clientX, y: e.clientY }; repaintCropCanvas(); });
		cropCanvas.addEventListener('pointerup', function(e){ dragging = false; try{ cropCanvas.releasePointerCapture(e.pointerId); }catch(ex){} });
	}

	if (cropZoom) cropZoom.addEventListener('input', function(){ imgScale = parseFloat(cropZoom.value); repaintCropCanvas(); });

	function openCropperWithFile(file){
		const reader = new FileReader();
		reader.onload = function(e){
			cropImg = new Image();
			cropImg.onload = function(){ imgScale = 1; imgOffset = { x:0, y:0 }; cropZoom.value = '1'; resizeCanvasToContainer(); setTimeout(repaintCropCanvas, 20); cropModal.classList.remove('hidden'); cropModal.style.display = 'flex'; };
			cropImg.src = e.target.result;
		};
		reader.readAsDataURL(file);
	}

	if (cropCancel) cropCancel.addEventListener('click', function(){ cropModal.classList.add('hidden'); cropModal.style.display = 'none'; pendingCroppedBlobEmpresa = null; });

	if (cropConfirm) {
		cropConfirm.addEventListener('click', function(){
			const s = cropCanvas.width;
			const tmp = document.createElement('canvas'); tmp.width = s; tmp.height = s; const tctx = tmp.getContext('2d');
			tctx.beginPath(); tctx.arc(s/2, s/2, s/2, 0, Math.PI*2); tctx.closePath(); tctx.clip();
			tctx.drawImage(cropCanvas, 0, 0);
			tmp.toBlob(function(blob){ 
				pendingCroppedBlobEmpresa = blob; 
				const url = URL.createObjectURL(blob); 
				if (avatarImg) avatarImg.src = url; 
				if (avatarFallback) avatarFallback.style.display = 'none'; 
				cropModal.classList.add('hidden'); cropModal.style.display = 'none'; 
			}, 'image/png');
		});
	}

	if (cropSelectFile && cropFileInput) {
		cropSelectFile.addEventListener('click', function(e){ e.preventDefault(); cropFileInput.click(); });
	}

	if (cropClearFile) {
		cropClearFile.addEventListener('click', function(e){ 
			e.preventDefault(); 
			if (cropFileInput) cropFileInput.value = ''; 
			if (initialAvatarUrl && cropImg) { 
				cropImg = new Image(); 
				cropImg.onload = function(){ imgScale = 1; imgOffset = { x:0, y:0 }; repaintCropCanvas(); }; 
				cropImg.src = initialAvatarUrl; 
			}
			cropClearFile.classList.add('hidden');
		});
	}

	if (cropFileInput){
		cropFileInput.addEventListener('change', function(){ 
			const f = cropFileInput.files && cropFileInput.files[0]; 
			if (!f) return; 
			openCropperWithFile(f); 
			if (cropClearFile) cropClearFile.classList.remove('hidden'); 
		});
	}

	// Open modal when clicking overlay or avatar while in edit mode
	if (avatarOverlay){
		avatarOverlay.addEventListener('click', function(e){ 
			e.preventDefault(); 
			if (initialAvatarUrl) { 
				cropImg = new Image(); 
				cropImg.onload = function(){ imgScale = 1; imgOffset = { x:0, y:0 }; resizeCanvasToContainer(); setTimeout(repaintCropCanvas,20); }; 
				cropImg.src = initialAvatarUrl; 
			} else { 
				resizeCanvasToContainer(); setTimeout(repaintCropCanvas,20); 
			} 
			cropModal.classList.remove('hidden'); cropModal.style.display = 'flex'; 
		});
		avatarOverlay.addEventListener('keydown', function(e){ if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); avatarOverlay.click(); } });
	}

	if (avatarWrapper){
		avatarWrapper.addEventListener('click', function(e){ 
			if (!avatarWrapper.classList.contains('is-editing')) return; 
			e.preventDefault(); 
			if (initialAvatarUrl) { 
				cropImg = new Image(); 
				cropImg.onload = function(){ imgScale = 1; imgOffset = { x:0, y:0 }; resizeCanvasToContainer(); setTimeout(repaintCropCanvas,20); }; 
				cropImg.src = initialAvatarUrl; 
			} else { 
				resizeCanvasToContainer(); setTimeout(repaintCropCanvas,20); 
			} 
			cropModal.classList.remove('hidden'); cropModal.style.display = 'flex'; 
		});
	}

	// ===== Edit Mode Toggle =====
	function toggleEditMode(enable){
		viewFields.forEach(v => { v.style.display = enable ? 'none' : ''; });
		editFields.forEach(e => { e.classList.toggle('hidden', !enable); e.style.display = enable ? '' : 'none'; });
		if (editToggle) editToggle.style.display = enable ? 'none' : '';
		if (headerActions) headerActions.classList.toggle('hidden', !enable);
		if (avatarWrapper) {
			avatarWrapper.classList.toggle('is-editing', !!enable);
			avatarWrapper.style.cursor = enable ? 'pointer' : 'default';
		}
	}

	function restoreEditFieldsFromView(){
		editFields.forEach(inp => {
			const field = inp.getAttribute('data-field');
			if (!field) return;
			const view = section.querySelector('.view-field[data-field="'+field+'"]');
			try{
				if (view) {
					if (inp.tagName.toLowerCase() === 'textarea' || inp.tagName.toLowerCase() === 'select' || inp.type === 'text' || inp.type === 'number' || inp.type === 'tel' || inp.type === 'url') {
						inp.value = (view && view.textContent.trim() !== '—') ? view.textContent.trim() : '';
					}
				}
			}catch(e){}
		});
	}

	// Phone input: combine lada + number
	const telefonoInput = document.getElementById('empresa-telefono-input');
	const ladaSelect = document.getElementById('empresa-lada-select');
	if (telefonoInput){
		telefonoInput.addEventListener('input', function(e){
			const clean = telefonoInput.value.replace(/[^0-9\s-]/g,'');
			telefonoInput.value = clean;
		});
	}

	// ===== Address Autocomplete (Geoapify) =====
	(function(){
		const GEOAPIFY_KEY = '08d441a616494f2c9995ed31ca6e35bf';
		function debounce(fn, delay=250){ let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a), delay); }; }
		const dirInput = section.querySelector('input[name="direccion"]');
		if (!dirInput) return;
		const sugBox = dirInput.parentElement && dirInput.parentElement.querySelector('[data-suggestions]');
		const latInput = section.querySelector('input[name="latitud"]');
		const lonInput = section.querySelector('input[name="longitud"]');
		
		const fetchSuggestions = debounce(async (q) => {
			if (!q || q.length < 3) { if(sugBox){ sugBox.classList.add('hidden'); sugBox.innerHTML = ''; } return; }
			try {
				const url = `https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(q)}&apiKey=${GEOAPIFY_KEY}&limit=6&lang=es`;
				const res = await fetch(url);
				const data = await res.json();
				const items = (data.features || []).map(f => ({ text: f.properties.formatted || '', lat: f.geometry.coordinates[1], lon: f.geometry.coordinates[0] }));
				if (!items.length) { if(sugBox){ sugBox.classList.add('hidden'); sugBox.innerHTML = ''; } return; }
				if (!sugBox) return;
				sugBox.innerHTML = items.map((it,i)=>`<button type="button" class="block w-full text-left px-3 py-2 hover:bg-indigo-50" data-idx="${i}">${it.text}</button>`).join('');
				sugBox.classList.remove('hidden');
				Array.from(sugBox.querySelectorAll('button')).forEach((btn, i) => {
					btn.addEventListener('click', function(){
						const it = items[i];
						dirInput.value = it.text;
						if (latInput) latInput.value = it.lat;
						if (lonInput) lonInput.value = it.lon;
						sugBox.classList.add('hidden'); sugBox.innerHTML = '';
					});
				});
			} catch (err) { console.error('Geoapify autocomplete error', err); if(sugBox){ sugBox.classList.add('hidden'); } }
		}, 280);
		
		dirInput.addEventListener('input', (e)=> fetchSuggestions(e.target.value));
		dirInput.addEventListener('focus', (e)=> fetchSuggestions(e.target.value));
		document.addEventListener('click', (e)=>{ if (!sugBox) return; if (!sugBox.contains(e.target) && e.target !== dirInput) { sugBox.classList.add('hidden'); } });
	})();

	// ===== Save Profile =====
	async function saveEmpresa(){
		const fd = new FormData();
		const controls = Array.from(section.querySelectorAll('input[name], textarea[name], select[name]'));

		controls.forEach(inp => {
			const name = inp.getAttribute('name');
			if (!name) return;
			if (inp.type === 'file') return; // handled separately
			fd.append(name, inp.value || '');
		});

		// Attach cropped blob if present
		if (pendingCroppedBlobEmpresa) {
			fd.append('foto_empresa', pendingCroppedBlobEmpresa, 'empresa.png');
		} else if (cropFileInput && cropFileInput.files && cropFileInput.files[0]) {
			fd.append('foto_empresa', cropFileInput.files[0]);
		}

		// Combine lada + telefono
		try {
			const ladaEl = document.getElementById('empresa-lada-select');
			const telEl = document.getElementById('empresa-telefono-input');
			if (telEl) {
				const digits = (telEl.value || '').replace(/[^0-9]/g, '');
				const lada = (ladaEl && ladaEl.value) ? ladaEl.value.replace(/[^0-9+]/g,'') : '';
				const combined = (lada ? lada + digits : digits);
				if (fd.has('contacto_telefono')) fd.delete('contacto_telefono');
				fd.append('contacto_telefono', combined);
			}
		} catch(e) { console.debug('Phone combine failed', e); }

		fd.append('_method', 'PATCH');
		const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
		if (token) fd.append('_token', token);

		function clearValidationErrors(){
			section.querySelectorAll('.field-error').forEach(el => el.remove());
		}
		function showValidationErrors(errors){
			clearValidationErrors();
			for (const key in errors){
				const field = section.querySelector('[name="'+key+'"]');
				const msgs = Array.isArray(errors[key]) ? errors[key] : [String(errors[key])];
				const node = document.createElement('div');
				node.className = 'field-error text-red-600 text-sm mt-1';
				node.textContent = msgs.join(', ');
				if (field && field.parentNode) field.parentNode.appendChild(node);
			}
		}

		try{
			if (headerSave) { headerSave.disabled = true; headerSave.textContent = 'Guardando...'; }

			// TODO: Update this route to your actual endpoint (e.g., /proveedor/perfil)
			const res = await fetch('/proveedor/perfil', { 
				method: 'POST', 
				credentials: 'same-origin', 
				headers: token ? { 'X-CSRF-TOKEN': token, 'X-HTTP-Method-Override': 'PATCH' } : { 'X-HTTP-Method-Override': 'PATCH' }, 
				body: fd 
			});
			
			let j = null;
			if (!res.ok) {
				let body = null;
				try{ body = await res.json(); }catch(e){ body = await res.text().catch(()=>null); }
				console.error('Empresa save failed, status:', res.status, 'body:', body);
				if (res.status === 422 && body && body.errors){
					showValidationErrors(body.errors);
					alert('Hay errores en el formulario. Revise los campos.');
					return false;
				}
				const msg = body && body.error ? body.error : (typeof body === 'string' ? body : ('HTTP ' + res.status));
				alert('Error al guardar: ' + msg);
				return false;
			} else {
				try{ j = await res.json(); }catch(e){ j = null; }
				if (j && j.success) {
					// Update view fields
					const perfil = j.perfil || {};
					for (const key in perfil){
						const el = section.querySelector('.view-field[data-field="'+key+'"]');
						if (el) {
							let val = perfil[key];
							if (val !== null && val !== '') {
								// Format special fields
								if (key === 'anios_experiencia') val = val + ' años';
								el.textContent = val;
							} else {
								el.textContent = '—';
							}
						}
					}
					// Update avatar if returned
					if (perfil.foto_empresa_url && avatarImg) avatarImg.src = perfil.foto_empresa_url;
					clearValidationErrors();
					toggleEditMode(false);
					pendingCroppedBlobEmpresa = null;
					return true;
				} else {
					alert('No se pudo guardar la empresa (respuesta inesperada)');
					return false;
				}
			}
		}catch(err){ 
			console.error(err); 
			alert('Error de red al guardar: ' + (err.message || err)); 
			return false; 
		}
		finally{
			if (headerSave) { headerSave.disabled = false; headerSave.textContent = 'Guardar Cambios'; }
		}
	}

	function cancelEdit(){
		restoreEditFieldsFromView();
		toggleEditMode(false);
	}

	// Bind buttons
	if (editToggle) editToggle.addEventListener('click', function(ev){ ev.preventDefault(); toggleEditMode(true); });
	if (headerCancel) headerCancel.addEventListener('click', function(e){ e.preventDefault(); cancelEdit(); });
	if (headerSave) headerSave.addEventListener('click', async function(e){ e.preventDefault(); await saveEmpresa(); });

	// Init: ensure view mode
	toggleEditMode(false);
})();
