@extends('layouts.app')

@section('title', 'Anfitrión Dashboard')

@push('styles')
    @vite(['resources/css/proveedor-dashboard.css'])
@endpush

<style>
	:root{ --system-color: #4f46e5; }
	/* Button animation + system color */
	.system-btn{ background:var(--system-color); color:white; }
	.btn-anim{ transition: transform .12s ease, box-shadow .12s ease, opacity .12s; }
	.btn-anim:hover{ transform: translateY(-3px) scale(1.02); box-shadow:0 8px 20px rgba(79,70,229,0.12); }
	.btn-anim:active{ transform: translateY(0) scale(.98); }

	/* Avatar hover overlay (appears only when wrapper has .is-editing) */
	#avatar-wrapper{ position:relative; }
	#avatar-wrapper .avatar-hover-overlay{ position:absolute; inset:0; display:flex; align-items:center; justify-content:center; opacity:0; transition:opacity .16s ease; pointer-events:none; }
	#avatar-wrapper.is-editing:hover .avatar-hover-overlay{ opacity:1; pointer-events:auto; }
	/* small black translucent circle centered */
	.avatar-hover-circle{ width:44px; height:44px; border-radius:50%; background:rgba(0,0,0,0.45); display:flex; align-items:center; justify-content:center; }
	.avatar-hover-circle svg{ width:18px; height:18px; color:white; }
	/* System-styled inputs */
	.system-input{ width:100%; padding:.5rem .75rem; border-radius:.5rem; border:1px solid #e5e7eb; background:white; color:#111827; box-shadow:inset 0 1px 0 rgba(0,0,0,0.02); transition:box-shadow .12s, border-color .12s, transform .06s; }
	.system-input:focus{ outline:none; border-color:var(--system-color); box-shadow:0 6px 18px rgba(79,70,229,0.08); transform:translateY(-1px); }
	textarea.system-input{ min-height:92px; }
</style>

@section('main_class', 'min-h-screen w-full max-w-none mx-0 px-0 py-0')

{{-- Inject tabs into header --}}
@section('dashboard_tabs')
<nav class="flex flex-row items-center justify-center gap-6 lg:gap-8 overflow-x-auto w-full" role="tablist">
	<!-- Removed Dashboard tab per request -->
	<button type="button" 
		class="proveedor-tab flex flex-col lg:flex-row items-center gap-1 lg:gap-2 px-2 py-2 lg:py-3 font-semibold text-xs lg:text-sm whitespace-nowrap transition-all duration-300 text-transparent bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text border-b-2 lg:border-b-2 border-indigo-600 flex-1 lg:flex-initial" 
		data-nav-target="mi-perfil"
		role="tab"
		aria-selected="true">
		<svg class="h-5 w-5 lg:h-4 lg:w-4 text-indigo-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
			<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
			<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 20.25a8.25 8.25 0 0115 0" />
		</svg>
		<span class="text-[10px] lg:text-sm">Perfil</span>
	</button>
	<button type="button" 
		class="proveedor-tab flex flex-col lg:flex-row items-center gap-1 lg:gap-2 px-2 py-2 lg:py-3 font-semibold text-xs lg:text-sm whitespace-nowrap transition-all duration-300 text-gray-500 hover:text-indigo-600 border-b-2 lg:border-b-2 border-transparent hover:border-indigo-300 flex-1 lg:flex-initial" 
		data-nav-target="eventos"
		role="tab"
		aria-selected="false">
		<svg class="h-5 w-5 lg:h-4 lg:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
			<path stroke-linecap="round" stroke-linejoin="round" d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2z" />
		</svg>
		<span class="text-[10px] lg:text-sm">Eventos</span>
	</button>
	<button type="button" 
		class="proveedor-tab flex flex-col lg:flex-row items-center gap-1 lg:gap-2 px-2 py-2 lg:py-3 font-semibold text-xs lg:text-sm whitespace-nowrap transition-all duration-300 text-gray-500 hover:text-indigo-600 border-b-2 lg:border-b-2 border-transparent hover:border-indigo-300 flex-1 lg:flex-initial" 
		data-nav-target="mensajes"
		role="tab"
		aria-selected="false">
		<svg class="h-5 w-5 lg:h-4 lg:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
			<path stroke-linecap="round" stroke-linejoin="round" d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z" />
		</svg>
		<span class="text-[10px] lg:text-sm">Mensajes</span>
	</button>
	<!-- moved Perfil tab to first position and set active -->
</nav>
@endsection

@section('content')
<div class="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-blue-50">
	<div class="w-full px-4 sm:px-6 lg:px-8 py-8 pb-24 lg:pb-8">
		<!-- Dashboard section removed (was eliminated per request) -->
		<!-- Eventos Section -->
		<div class="proveedor-dashboard__section hidden" data-section="eventos">
			<div class="space-y-6">
				<header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
					<div class="space-y-2">
						<h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text text-transparent">Eventos</h1>
						<p class="text-gray-600 text-base lg:text-lg">Organiza y gestiona tus eventos.</p>
					</div>
					<button id="btn-open-crear-evento" type="button" class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-indigo-600 to-blue-600 text-white font-semibold rounded-xl shadow-lg hover:shadow-xl transition-all hover:scale-105">
						<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
							<path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
						</svg>
						Crear Evento
					</button>
				</header>
				<div class="bg-white rounded-2xl shadow-lg p-6 lg:p-8 border border-gray-100">
					<div id="anfitrion-eventos-container">
						<!-- Events grid will be rendered here by JS -->
						<div id="anfitrion-eventos-grid" class="grid gap-6 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3"></div>
						<div id="anfitrion-eventos-empty" class="text-gray-600">Cargando eventos...</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Mensajes Section -->
		<div class="proveedor-dashboard__section hidden" data-section="mensajes">
			@include('messages._widget', ['role' => 'anfitrion'])
		</div>

		<!-- Mi Perfil Section -->
		<div class="proveedor-dashboard__section is-active" data-section="mi-perfil">
			@php
				$user = auth()->user();
				// parse redes_sociales: may be stored as JSON or newline/comma separated
				$socials = [];
				if ($user && $user->redes_sociales) {
					try { $decoded = json_decode($user->redes_sociales, true); } catch (
						Throwable $e) { $decoded = null; }
					if (is_array($decoded)) {
						$socials = $decoded;
					} else {
						// try split by lines or commas into simple handles
						$parts = preg_split('/[\n,;]+/', trim($user->redes_sociales));
						foreach ($parts as $p) { $p = trim($p); if (!$p) continue; // guess platform by url or @handle
							if (str_contains($p, 'instagram.com') || str_contains($p, 'instagram')) $socials['instagram'] = $p;
							else if (str_contains($p, 'facebook.com') || str_contains($p, 'facebook')) $socials['facebook'] = $p;
							else if (str_contains($p, 'twitter.com') || str_contains($p, '@')) $socials['twitter'] = $p;
							else if (str_contains($p, 'linkedin.com') || str_contains($p, 'linkedin')) $socials['linkedin'] = $p;
							else $socials['other'][] = $p;
						}
					}
				}
				$foto = $user && $user->foto_perfil ? asset('storage/' . ltrim($user->foto_perfil, '/')) : null;
				$displayAge = $user && $user->edad ? $user->edad . ' años' : null;
				$displaySexo = $user && $user->sexo ? ucfirst($user->sexo) : null;
				$direccion = $user && $user->direccion ? $user->direccion : null;
			@endphp

			<div class="space-y-6">
				<!-- Card container for the full profile form -->
				<div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
				<header class="relative bg-white/0 pb-8">
					<div class="flex items-start justify-between">
						<div>
							<h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text text-transparent">Mi Perfil</h1>
							<p class="text-gray-600 text-base lg:text-lg">Gestiona tu información personal</p>
						</div>
						<div class="flex items-center gap-3">
							<button id="perfil-edit-toggle" type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl system-btn text-sm font-semibold shadow btn-anim hover:opacity-95 transition">
								<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
								Editar Perfil
							</button>

							<div id="perfil-edit-actions" class="hidden items-center gap-3">
								<button id="btn-cancel-top" type="button" class="px-4 py-2 rounded-lg border bg-white text-gray-700 btn-anim">Cancelar</button>
								<button id="btn-save-top" type="button" class="px-4 py-2 rounded-lg system-btn font-semibold btn-anim">Guardar Cambios</button>
							</div>
						</div>
					</div>

					{{-- Cover + avatar --}}
					<div class="mt-6 relative">
						<div class="h-40 rounded-2xl bg-gradient-to-r from-indigo-600 to-pink-500"></div>
						<div class="absolute left-1/2 transform -translate-x-1/2 -bottom-12">
							<div id="avatar-wrapper" class="relative w-28 h-28">
								@if($foto)
									<img id="perfil-avatar-img" src="{{ $foto }}" alt="{{ $user->name }}" class="w-28 h-28 rounded-full ring-4 ring-white object-cover shadow-lg" />
								@else
									<div id="perfil-avatar-fallback" class="w-28 h-28 rounded-full ring-4 ring-white bg-white shadow-lg flex items-center justify-center text-xl font-semibold text-indigo-700" style="background:linear-gradient(90deg,#f0f9ff,#e9d5ff)">{{ strtoupper(collect(explode(' ', $user->name ?: 'EV'))->map(fn($p)=> substr($p,0,1))->take(2)->implode('')) }}</div>
								@endif
								<!-- Hover overlay (appears on wrapper:hover when editing) -->
								<div class="avatar-hover-overlay" aria-hidden="true">
									<div id="avatar-overlay" class="avatar-hover-circle" title="Cambiar foto de perfil" role="button" tabindex="0">
										<!-- simple pencil icon (inline SVG) -->
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25z"></path><path d="M20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"></path></svg>
									</div>
								</div>
							</div>
						</div>
					</div>
				</header>

				<div class="mt-12 grid grid-cols-1 lg:grid-cols-3 gap-6">
					<!-- Left column: Personal info + Dirección -->
					<div class="space-y-6 lg:col-span-2">
						<div class="bg-white rounded-2xl shadow p-6 border border-gray-100">
							<h3 class="text-lg font-semibold text-gray-900 mb-4">Información Personal</h3>
							<form id="perfil-edit-form">
							<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
								<div>
									<div class="text-xs text-gray-500">Nombre Completo</div>
									<div class="font-medium text-gray-900 view-field" data-field="name">{{ $user->name }}</div>
									<input class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" name="name" data-field="name" value="{{ $user->name }}" />
								</div>
								<div>
									<div class="text-xs text-gray-500">Email</div>
									<div class="font-medium text-gray-900 view-field" data-field="email">{{ $user->email }}</div>
									<input class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" name="email" data-field="email" value="{{ $user->email }}" disabled />
								</div>
								<div>
									<div class="text-xs text-gray-500">Fecha de nacimiento</div>
										<div class="font-medium text-gray-900 view-field" data-field="edad">{{ $displayAge ?? '—' }}</div>
										<input type="date" class="edit-field system-input hidden mt-1 w-full" name="fecha_nacimiento" data-field="fecha_nacimiento" value="{{ $user->fecha_nacimiento ?? '' }}" />
										<!-- hidden edad value calculated from fecha_nacimiento; submitted to server as edad -->
										<input type="hidden" class="edit-field" name="edad" data-field="edad" value="{{ $user->edad ?? '' }}" />
										<div id="computed-age-preview" class="text-sm text-gray-600 mt-1 hidden">Edad: <span id="computed-age">—</span></div>
								</div>
								<div>
									<div class="text-xs text-gray-500">Género</div>
									<div class="font-medium text-gray-900 view-field" data-field="sexo">{{ $displaySexo ?? '—' }}</div>
									<select class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" name="sexo" data-field="sexo">
										<option value="">--</option>
										<option value="masculino" {{ ($user->sexo ?? '') === 'masculino' ? 'selected' : '' }}>Masculino</option>
										<option value="femenino" {{ ($user->sexo ?? '') === 'femenino' ? 'selected' : '' }}>Femenino</option>
										<option value="otro" {{ ($user->sexo ?? '') === 'otro' ? 'selected' : '' }}>Otro</option>
									</select>
								</div>
								<div class="sm:col-span-2">
									<div class="text-xs text-gray-500">Teléfono</div>
									<div class="font-medium text-gray-900 view-field" data-field="telefono">{{ $user->telefono ?? '—' }}</div>
									<div class="mt-1">
										<div class="flex gap-2 items-center">
											<select name="lada_select" id="lada-select" class="edit-field system-input hidden" style="width:110px; flex:0 0 110px;">
												<!-- common country codes; default to Mexico +52 -->
												<option value="+52" selected>MX +52</option>
												<option value="+1">US/CA +1</option>
												<option value="+34">ES +34</option>
												<option value="+54">AR +54</option>
												<option value="+57">CO +57</option>
												<option value="+56">CL +56</option>
												<option value="+51">PE +51</option>
												<option value="+44">UK +44</option>
												<option value="+7">RU +7</option>
												<option value="+91">IN +91</option>
											</select>
											<input type="tel" inputmode="numeric" pattern="[0-9+ ]*" name="telefono" id="telefono-input" class="edit-field system-input hidden mt-0 w-full rounded-md border px-3 py-2" data-field="telefono" value="{{ $user->telefono ?? '' }}" placeholder="Ej. 55 1234 5678" />
										</div>
									</div>
								</div>
							</div>
							<div class="mt-4 hidden edit-controls" style="display:none">
								<div class="flex items-center gap-3">
									<button id="btn-save-perfil" type="button" class="px-4 py-2 rounded-lg system-btn btn-anim">Guardar</button>
									<button id="btn-cancel-perfil" type="button" class="px-4 py-2 rounded-lg border btn-anim">Cancelar</button>
									<label class="ml-auto flex items-center gap-2 text-sm text-gray-600">Cambiar foto
										<input type="file" id="input-foto-perfil" name="foto_perfil" accept="image/*" class="ml-2" />
									</label>
								</div>
							</div>
							</form>
						</div>

						<div class="bg-white rounded-2xl shadow p-6 border border-gray-100">
							<h3 class="text-lg font-semibold text-gray-900 mb-4">Dirección</h3>
							{{-- Direccion: view + inline edit with Geoapify autocomplete --}}
							<div class="view-field" data-field="direccion">
								@if($direccion)
									<div class="text-sm text-gray-700">{{ $direccion }}</div>
								@else
									<div class="text-sm text-gray-500">No se ha establecido una dirección.</div>
								@endif
							</div>
							<div class="relative mt-2 edit-field hidden">
								<input type="text" name="direccion" data-field="direccion" class="system-input w-full pr-10" placeholder="Calle, número, colonia, ciudad..." value="{{ $direccion ?? '' }}" autocomplete="off" />
								<div class="absolute z-10 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-lg hidden" data-suggestions></div>
								{{-- hidden lat/lng fields mapped to DB columns `latitud` and `longitud` --}}
								<input type="hidden" name="latitud" class="edit-field hidden" />
								<input type="hidden" name="longitud" class="edit-field hidden" />
							</div>
						</div>
					</div>

					<!-- Right column: Biografía + Redes Sociales -->
					<div class="space-y-6">
						<div class="bg-white rounded-2xl shadow p-6 border border-gray-100">
							<h3 class="text-lg font-semibold text-gray-900 mb-4">Biografía</h3>
							<div class="view-field" data-field="biografia">
								@if($user->biografia)
									<div class="text-sm text-gray-700 whitespace-pre-wrap">{{ $user->biografia }}</div>
								@else
									<div class="text-sm text-gray-500">No hay biografía disponible.</div>
								@endif
							</div>
							<textarea name="biografia" data-field="biografia" class="edit-field system-input hidden mt-2 w-full rounded-md border px-3 py-2" rows="5">{{ $user->biografia }}</textarea>
						</div>

						<div class="bg-white rounded-2xl shadow p-6 border border-gray-100">
							<h3 class="text-lg font-semibold text-gray-900 mb-4">Redes Sociales</h3>
							<div class="view-field" data-field="redes_sociales">
							@if(count($socials))
								<div class="space-y-3">
									@foreach($socials as $platform => $link)
										@php
											$label = ucfirst($platform);
											if (is_numeric($platform)) $label = 'Enlace';
											if (is_array($link)) $link = implode(', ', $link);
										@endphp
										<div class="flex items-center gap-3">
											<div class="w-9 h-9 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 text-sm font-semibold">{{ strtoupper(substr($label,0,1)) }}</div>
											<div class="flex-1 text-sm text-gray-700 truncate">{{ $link }}</div>
										</div>
									@endforeach
								</div>
							@else
								<div class="text-sm text-gray-500">No hay redes sociales registradas.</div>
							@endif
							</div>
							<textarea name="redes_sociales" data-field="redes_sociales" class="edit-field system-input hidden mt-2 w-full rounded-md border px-3 py-2" rows="3">{{ $user->redes_sociales }}</textarea>
						</div>
					</div>
				</div> <!-- end card -->
				</div>
			</div>
		</div>
	</div>
</div>
@endsection

@include('partials.evento-modal-dashboard')

@push('scripts')
	@vite(['resources/js/proveedor-dashboard.js'])
	<script>
		(function(){
			const perfilEditBtn = document.getElementById('perfil-edit-toggle');
			// attach later after defining toggleEditMode; keep handler simple to open edit mode
			// we'll bind it after the functions are declared

			const viewFields = document.querySelectorAll('.view-field');
			const editFields = document.querySelectorAll('.edit-field');
			const editControls = document.querySelectorAll('.edit-controls');
			const saveBtn = document.getElementById('btn-save-perfil');
			const cancelBtn = document.getElementById('btn-cancel-perfil');
			const headerActions = document.getElementById('perfil-edit-actions');
			const headerSave = document.getElementById('btn-save-top');
			const headerCancel = document.getElementById('btn-cancel-top');
			const editToggle = document.getElementById('perfil-edit-toggle');
			// create a global hidden file input so programmatic .click() reliably opens the picker
			const fotoInput = (function(){
				let el = document.getElementById('input-foto-perfil-global');
				if (!el) {
					el = document.createElement('input');
					el.type = 'file';
					el.accept = 'image/*';
					el.id = 'input-foto-perfil-global';
					// keep it off-screen but focusable/clickable
					el.style.position = 'absolute';
					el.style.left = '-9999px';
					el.style.width = '1px';
					el.style.height = '1px';
					el.style.opacity = '0';
					document.body.appendChild(el);
				}
				return el;
			})();

			// --- Avatar cropper state ---
			let pendingCroppedBlob = null; // blob to be uploaded when saving
			const avatarOverlay = document.getElementById('avatar-overlay');
			const avatarWrapper = document.getElementById('avatar-wrapper');

			// Create cropping modal markup dynamically and append to body
			const cropModalHtml = `
				<div id="crop-modal" class="fixed inset-0 z-50 hidden items-center justify-center" style="background: rgba(0,0,0,0.35);">
					<div class="bg-white rounded-2xl p-4 w-[92vw] max-w-2xl shadow-lg">
						<h3 class="text-lg font-semibold mb-2">Ajustar foto de perfil</h3>
						<div class="flex gap-3">
							<div class="flex-1 flex flex-col items-center">
								<div class="w-full max-w-xs mb-3">
									<!-- Single canvas area used both as preview and for interactive cropping -->
									<div class="w-full rounded-full overflow-hidden bg-gray-100 flex items-center justify-center" style="aspect-ratio:1/1;">
										<canvas id="crop-canvas" class="w-full rounded-full bg-gray-100"></canvas>
									</div>
								</div>
								<div class="w-full flex items-center gap-2">
									<input id="crop-file-input" type="file" accept="image/*" class="hidden" />
									<button id="crop-select-file" class="flex-1 px-3 py-2 system-btn rounded-lg btn-anim">Seleccionar imagen</button>
									<button id="crop-clear-file" class="px-3 py-2 border rounded-lg hidden btn-anim">Limpiar</button>
								</div>
								<div class="w-full mt-3" style="display:none;">
									<!-- kept for layout parity if needed -->
								</div>
							</div>
							<div class="w-40 flex flex-col gap-3 items-center">
								<label class="text-sm text-gray-600">Zoom</label>
								<input id="crop-zoom" type="range" min="1" max="3" step="0.01" value="1" />
								<button id="crop-confirm" class="mt-4 px-3 py-2 system-btn rounded-lg btn-anim">Aplicar</button>
								<button id="crop-cancel" class="mt-2 px-3 py-2 border rounded-lg btn-anim">Cancelar</button>
							</div>
						</div>
					</div>
				</div>`;
			document.body.insertAdjacentHTML('beforeend', cropModalHtml);
			const cropModal = document.getElementById('crop-modal');
			const cropCanvas = document.getElementById('crop-canvas');
			const cropZoom = document.getElementById('crop-zoom');
			const cropConfirm = document.getElementById('crop-confirm');
			const cropCancel = document.getElementById('crop-cancel');
			const cropFileInput = document.getElementById('crop-file-input');
			const cropSelectFile = document.getElementById('crop-select-file');
			const cropClearFile = document.getElementById('crop-clear-file');

			let cropImg = new Image();
			let imgScale = 1;
			let imgOffset = { x: 0, y: 0 };
			let dragging = false;
			let lastPos = { x: 0, y: 0 };

			// initial avatar URL from server (may be empty)
			const initialAvatarUrl = '{{ $foto ?? '' }}';

			function resizeCanvasToContainer(){
				if (!cropCanvas) return;
				// measure available size of canvas container (parent element)
				const container = cropCanvas.parentElement || cropCanvas;
				const rect = container.getBoundingClientRect();
				// choose square size based on smaller dimension and limit to 640
				const size = Math.min(Math.max(Math.floor(Math.min(rect.width, rect.height)), 200), 640);
				const ratio = window.devicePixelRatio || 1;
				cropCanvas.style.width = size + 'px';
				cropCanvas.style.height = size + 'px';
				cropCanvas.width = Math.floor(size * ratio);
				cropCanvas.height = Math.floor(size * ratio);
				const ctx = cropCanvas.getContext('2d');
				// scale the context for high DPI
				ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
			}

			function openCropperWithFile(file){
				const reader = new FileReader();
				reader.onload = function(e){
					cropImg = new Image();
					cropImg.onload = function(){
						imgScale = 1; imgOffset = { x:0, y:0 };
						cropZoom.value = '1';
						// ensure canvas visible
						if (cropCanvas) cropCanvas.style.display = '';
						// resize canvas to container now that modal is visible
						resizeCanvasToContainer();
						// small timeout to allow layout, then repaint
						setTimeout(repaintCropCanvas, 20);
						cropModal.classList.remove('hidden');
						cropModal.style.display = 'flex';
					};
					cropImg.src = e.target.result;
				};
				reader.readAsDataURL(file);
			}

			function repaintCropCanvas(){
				const ctx = cropCanvas.getContext('2d');
				const size = Math.min(cropCanvas.clientWidth, cropCanvas.clientHeight);
				// clear using CSS pixels (context has been scaled by resizeCanvasToContainer)
				ctx.clearRect(0,0,size,size);
				if (cropImg && cropImg.width) {
					// draw image centered with scale and offset
					const iw = cropImg.width * imgScale;
					const ih = cropImg.height * imgScale;
					const cx = (size - iw) / 2 + imgOffset.x;
					const cy = (size - ih) / 2 + imgOffset.y;
					ctx.save();
					ctx.beginPath(); ctx.arc(size/2, size/2, size/2, 0, Math.PI*2); ctx.closePath(); ctx.clip();
					ctx.drawImage(cropImg, cx, cy, iw, ih);
					ctx.restore();
					// draw subtle border
					ctx.beginPath(); ctx.arc(size/2, size/2, size/2-1, 0, Math.PI*2); ctx.strokeStyle = 'rgba(255,255,255,0.6)'; ctx.lineWidth = 2; ctx.stroke();
				} else {
					// draw placeholder circle
					ctx.fillStyle = '#f3f4f6'; ctx.beginPath(); ctx.arc(size/2, size/2, size/2, 0, Math.PI*2); ctx.fill();
				}
			}

			// pointer events for drag
			if (cropCanvas) {
				cropCanvas.addEventListener('pointerdown', function(e){ dragging = true; lastPos = { x: e.clientX, y: e.clientY }; try{ cropCanvas.setPointerCapture(e.pointerId); }catch(ex){} });
				cropCanvas.addEventListener('pointermove', function(e){ if (!dragging) return; const dx = e.clientX - lastPos.x; const dy = e.clientY - lastPos.y; imgOffset.x += dx; imgOffset.y += dy; lastPos = { x: e.clientX, y: e.clientY }; repaintCropCanvas(); });
				cropCanvas.addEventListener('pointerup', function(e){ dragging = false; try{ cropCanvas.releasePointerCapture(e.pointerId); }catch(ex){} });
			}
			cropZoom.addEventListener('input', function(){ imgScale = parseFloat(cropZoom.value); repaintCropCanvas(); });

			cropCancel.addEventListener('click', function(){ cropModal.classList.add('hidden'); cropModal.style.display = 'none'; pendingCroppedBlob = null; });

			cropConfirm.addEventListener('click', function(){
				// export circular crop to blob
				const s = cropCanvas.width;
				const tmp = document.createElement('canvas'); tmp.width = s; tmp.height = s; const tctx = tmp.getContext('2d');
				tctx.beginPath(); tctx.arc(s/2, s/2, s/2, 0, Math.PI*2); tctx.closePath(); tctx.clip();
				tctx.drawImage(cropCanvas, 0, 0);
				tmp.toBlob(function(blob){ pendingCroppedBlob = blob; // set preview
					const url = URL.createObjectURL(blob);
					const avatarImg = document.getElementById('perfil-avatar-img');
					const fallback = document.getElementById('perfil-avatar-fallback');
					if (avatarImg) avatarImg.src = url;
					if (fallback) { fallback.style.display = 'none'; }
					cropModal.classList.add('hidden'); cropModal.style.display = 'none';
				}, 'image/png');
			});

			// open modal when clicking the overlay or clicking the avatar while in edit mode
			if (avatarOverlay) {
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
			if (avatarWrapper) {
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

			// modal file selection button opens the internal file input
			if (cropSelectFile && cropFileInput) {
				cropSelectFile.addEventListener('click', function(e){ e.preventDefault(); cropFileInput.click(); });
			}
			// clear file button
			if (cropClearFile) {
				cropClearFile.addEventListener('click', function(e){ e.preventDefault(); if (cropFileInput) { cropFileInput.value = ''; } // reset canvas to original avatar if present
					const initial = '{{ $foto ?? '' }}';
					if (initial && cropImg) { cropImg = new Image(); cropImg.onload = function(){ imgScale = 1; imgOffset = { x:0, y:0 }; repaintCropCanvas(); }; cropImg.src = initial; }
					cropClearFile.classList.add('hidden');
				});
			}

			// when file selected in modal, open cropper
			if (cropFileInput){
				cropFileInput.addEventListener('change', function(e){ const f = cropFileInput.files && cropFileInput.files[0]; if (!f) return; openCropperWithFile(f); if (cropClearFile) cropClearFile.classList.remove('hidden'); });
			}

			// removed immediate initial draw — initial image is loaded when modal opens so canvas sizing can be measured

			function toggleEditMode(enable){
				viewFields.forEach(v => { v.style.display = enable ? 'none' : ''; });
				editFields.forEach(e => { e.classList.toggle('hidden', !enable); if (enable) e.style.display = ''; else e.style.display = 'none'; });
				// keep inline edit controls hidden; use header actions as the single source of save/cancel
				editControls.forEach(c => { c.style.display = 'none'; });
				// header controls: hide edit toggle when editing, show header actions
				if (editToggle) editToggle.style.display = enable ? 'none' : '';
				if (headerActions) headerActions.classList.toggle('hidden', !enable);
				// mark wrapper as editing so CSS hover overlay becomes active; set cursor
				if (avatarWrapper) {
					avatarWrapper.classList.toggle('is-editing', !!enable);
					avatarWrapper.style.cursor = enable ? 'pointer' : 'default';
				}
				// ensure email stays non-editable (the only field that remains disabled)
				const emailField = document.querySelector('input[name="email"]');
				if (emailField) {
					// keep disabled always so user can't edit their email here
					emailField.disabled = true;
				}
				// when enabling edit mode, show computed age preview if fecha is present
				const fecha = document.querySelector('input[name="fecha_nacimiento"]');
				const computedPreview = document.getElementById('computed-age-preview');
				const computedSpan = document.getElementById('computed-age');
				if (enable && fecha && fecha.value) {
					const years = calculateAgeFromDOB(fecha.value);
					const hiddenEdad = document.querySelector('input[name="edad"]');
					if (hiddenEdad) hiddenEdad.value = years;
					if (computedPreview && computedSpan) { computedSpan.textContent = years + ' años'; computedPreview.classList.remove('hidden'); }
				} else if (computedPreview) {
					computedPreview.classList.add('hidden');
				}
			}

			function restoreEditFieldsFromView(){
				editFields.forEach(inp => {
					const field = inp.getAttribute('data-field');
					const view = document.querySelector('.view-field[data-field="'+field+'"]');
					try{
						if (view) {
							if (inp.tagName.toLowerCase() === 'textarea' || inp.tagName.toLowerCase() === 'select' || inp.type === 'text' || inp.type === 'number') {
								inp.value = (view && view.textContent.trim() !== '—') ? view.textContent.trim() : '';
							}
						}
					}catch(e){ /* ignore */ }
				});
			}

			function calculateAgeFromDOB(dobStr){
				if (!dobStr) return null;
				const dob = new Date(dobStr);
				if (isNaN(dob.getTime())) return null;
				const today = new Date();
				let age = today.getFullYear() - dob.getFullYear();
				const m = today.getMonth() - dob.getMonth();
				if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) { age--; }
				return age;
			}

			// wire fecha_nacimiento change to compute age and update hidden edad
			const fechaInput = document.querySelector('input[name="fecha_nacimiento"]');
			const hiddenEdadInput = document.querySelector('input[name="edad"]');
			const computedSpanMain = document.getElementById('computed-age');
			if (fechaInput){
				fechaInput.addEventListener('change', function(){
					const yrs = calculateAgeFromDOB(fechaInput.value);
					if (yrs !== null && !isNaN(yrs)){
						if (hiddenEdadInput) hiddenEdadInput.value = yrs;
						if (computedSpanMain) computedSpanMain.textContent = yrs + ' años';
						const cp = document.getElementById('computed-age-preview'); if (cp) cp.classList.remove('hidden');
					} else {
						if (hiddenEdadInput) hiddenEdadInput.value = '';
						if (computedSpanMain) computedSpanMain.textContent = '—';
					}
				});
			}

			// Phone input: allow digits only and simple client-side validation/format
			const telefonoInput = document.getElementById('telefono-input');
			const ladaSelect = document.getElementById('lada-select');
			if (telefonoInput){
				telefonoInput.addEventListener('input', function(e){
					const clean = telefonoInput.value.replace(/[^0-9\s-]/g,'');
					telefonoInput.value = clean;
				});
				telefonoInput.addEventListener('blur', function(){
					// very simple length check (at least 7 digits)
					const digits = (telefonoInput.value || '').replace(/[^0-9]/g,'');
					if (digits && digits.length < 7) {
						// show inline hint
						let n = telefonoInput.parentNode.querySelector('.field-error.phone-hint');
						if (!n){ n = document.createElement('div'); n.className = 'field-error phone-hint text-yellow-700 text-sm mt-1'; n.textContent = 'Número muy corto.'; telefonoInput.parentNode.appendChild(n); }
					} else {
						const n = telefonoInput.parentNode.querySelector('.field-error.phone-hint'); if (n) n.remove();
					}
				});
			}

			async function saveProfile(){
				const fd = new FormData();
				// collect form controls by name inside the perfil form (includes inputs that are wrapped by .edit-field containers)
				// collect inputs from the whole Mi Perfil section so fields outside the small personal-info form
				// (for example the Dirección inputs) are included
				const perfilSection = document.querySelector('.proveedor-dashboard__section[data-section="mi-perfil"]');
				const perfilForm = document.getElementById('perfil-edit-form');
				let controls = [];
				if (perfilSection) {
					controls = Array.from(perfilSection.querySelectorAll('input[name], textarea[name], select[name]'));
				} else if (perfilForm) {
					controls = Array.from(perfilForm.querySelectorAll('input[name], textarea[name], select[name]'));
				} else {
					// fallback: previous mechanism (elements with class edit-field having a name)
					controls = Array.from(document.querySelectorAll('.edit-field[name]'));
				}

				controls.forEach(inp => {
					const name = inp.getAttribute('name');
					if (!name) return;
					if (inp.type === 'file') return; // handled separately
					fd.append(name, inp.value || '');
				});
				// attach cropped blob if present, otherwise the raw file input
				if (pendingCroppedBlob) {
					fd.append('foto_perfil', pendingCroppedBlob, 'avatar.png');
				} else if (typeof cropFileInput !== 'undefined' && cropFileInput && cropFileInput.files && cropFileInput.files[0]) {
					fd.append('foto_perfil', cropFileInput.files[0]);
				} else if (fotoInput && fotoInput.files && fotoInput.files[0]) {
					fd.append('foto_perfil', fotoInput.files[0]);
				}

				// Combine lada select + telefono input into the telefono field (normalize)
				try {
					const ladaEl = document.getElementById('lada-select');
					const telEl = document.getElementById('telefono-input');
					if (telEl) {
						// sanitize phone: keep digits only
						const digits = (telEl.value || '').replace(/[^0-9]/g, '');
						const lada = (ladaEl && ladaEl.value) ? ladaEl.value.replace(/[^0-9+]/g,'') : '';
						const combined = (lada ? lada + digits : digits);
						// overwrite telefono in FormData
						if (fd.has('telefono')) fd.delete('telefono');
						fd.append('telefono', combined);
					}
				} catch(e) { console.debug('Phone combine failed', e); }

				// method spoofing for servers that block PATCH: send as POST with _method=PATCH
				fd.append('_method', 'PATCH');
				// CSRF token (read early so we can append it safely)
				const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
				// include CSRF token in form data as a fallback
				if (token) fd.append('_token', token);

				// helpers for validation errors
				function clearValidationErrors(){
					document.querySelectorAll('.field-error').forEach(el => el.remove());
				}
				function showValidationErrors(errors){
					clearValidationErrors();
					for (const key in errors){
						const field = document.querySelector('[name="'+key+'"]');
						const msgs = Array.isArray(errors[key]) ? errors[key] : [String(errors[key])];
						const node = document.createElement('div');
						node.className = 'field-error text-red-600 text-sm mt-1';
						node.textContent = msgs.join(', ');
						if (field && field.parentNode) field.parentNode.appendChild(node);
					}
				}

				try{
					if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Guardando...'; }
					if (headerSave) { headerSave.disabled = true; headerSave.textContent = 'Guardando...'; }

					// Debug: log formdata entries to console for inspection
					try{
						const dump = {};
						for (const pair of fd.entries()){
							// for files, show file name
							if (pair[1] instanceof File || (pair[1] && pair[1].name)) {
								dump[pair[0]] = pair[1].name || '[file]';
							} else {
								dump[pair[0]] = pair[1];
							}
						}
						console.debug('Saving profile - FormData:', dump);
					}catch(e){ console.debug('FormData dump failed', e); }

					const fetchHeaders = token ? { 'X-CSRF-TOKEN': token, 'X-HTTP-Method-Override': 'PATCH' } : { 'X-HTTP-Method-Override': 'PATCH' };
					const res = await fetch('{{ route('settings.profile.update') }}', { method: 'POST', credentials: 'same-origin', headers: fetchHeaders, body: fd });
					let j = null;
					if (!res.ok) {
						// try parse response body
						let body = null;
						try{ body = await res.json(); }catch(e){ body = await res.text().catch(()=>null); }
						console.error('Profile save failed, status:', res.status, 'body:', body);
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
							// update view fields
							const u = j.user;
							for (const key in u){
								const el = document.querySelector('.view-field[data-field="'+key+'"]');
								if (el) el.textContent = (u[key] !== null && u[key] !== '') ? u[key] : (key === 'edad' ? (u[key] ? u[key] + ' años' : '—') : '—');
							}
							// update avatar if returned
							if (u.foto_perfil_url){
								const avatarImg = document.getElementById('perfil-avatar-img') || document.querySelector('.absolute.left-1\/2 img');
								if (avatarImg) avatarImg.src = u.foto_perfil_url;
							}
							// clear any previous validation errors
							clearValidationErrors();
							toggleEditMode(false);
							// reset pending blob after successful upload
							pendingCroppedBlob = null;
							return true;
						} else {
							alert('No se pudo guardar el perfil (respuesta inesperada)');
							return false;
						}
					}
				}catch(err){ console.error(err); alert('Error de red al guardar: ' + (err.message || err)); return false; }
				finally{
					if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Guardar'; }
					if (headerSave) { headerSave.disabled = false; headerSave.textContent = 'Guardar Cambios'; }
				}
			}

			function cancelEdit(){
				restoreEditFieldsFromView();
				toggleEditMode(false);
			}

			// bind buttons and toggles
			if (perfilEditBtn) {
				perfilEditBtn.addEventListener('click', function(ev){ ev.preventDefault(); toggleEditMode(true); });
			}
			if (cancelBtn){ cancelBtn.addEventListener('click', function(e){ e.preventDefault(); cancelEdit(); }); }
			if (headerCancel){ headerCancel.addEventListener('click', function(e){ e.preventDefault(); cancelEdit(); }); }
			if (saveBtn){ saveBtn.addEventListener('click', async function(e){ e.preventDefault(); await saveProfile(); }); }
			if (headerSave){ headerSave.addEventListener('click', async function(e){ e.preventDefault(); await saveProfile(); }); }

			// ==============================
			// Address autocomplete (Geoapify) for perfil direccion
			// ==============================
			(function(){
				const GEOAPIFY_KEY = '08d441a616494f2c9995ed31ca6e35bf';
				function debounce(fn, delay=250){ let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a), delay); }; }
				const dirInput = document.querySelector('input[name="direccion"]');
				if (!dirInput) return;
				const sugBox = dirInput.parentElement && dirInput.parentElement.querySelector('[data-suggestions]');
				// write coordinates directly into the DB-backed fields
				const latInput = document.querySelector('input[name="latitud"]');
				const lonInput = document.querySelector('input[name="longitud"]');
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

			// init: ensure view mode
			toggleEditMode(false);
		})();
	</script>
@endpush

