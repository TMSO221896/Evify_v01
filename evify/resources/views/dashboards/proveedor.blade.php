@extends('layouts.app')

@section('title', 'Dashboard Proveedor')

@push('styles')
    @vite(['resources/css/proveedor-dashboard.css'])
	<style>
		/* Ensure avatar hover overlay is hidden unless the wrapper has .is-editing */
		.avatar-hover-overlay{ position:absolute; inset:0; display:flex; align-items:center; justify-content:center; opacity:0; transition:opacity .16s ease; pointer-events:none; }
		.is-editing .avatar-hover-overlay{ opacity:1; pointer-events:auto; }
		.avatar-hover-circle{ width:44px; height:44px; border-radius:50%; background:rgba(0,0,0,0.45); display:flex; align-items:center; justify-content:center; }
		.avatar-hover-circle svg{ width:18px; height:18px; color:white; }
	</style>
@endpush

@section('main_class', 'min-h-screen w-full max-w-none mx-0 px-0 py-0')

{{-- Inject tabs into header --}}
@section('dashboard_tabs')
<nav class="flex flex-row items-center justify-center gap-6 lg:gap-8 overflow-x-auto w-full" role="tablist">
	<button type="button" 
		class="proveedor-tab flex flex-col lg:flex-row items-center gap-1 lg:gap-2 px-2 py-2 lg:py-3 font-semibold text-xs lg:text-sm whitespace-nowrap transition-all duration-300 text-transparent bg-gradient-to-r from-purple-600 to-pink-600 bg-clip-text border-b-2 lg:border-b-2 border-purple-600 flex-1 lg:flex-initial" 
		data-nav-target="dashboard"
		role="tab"
		aria-selected="true">
		<svg class="h-5 w-5 lg:h-4 lg:w-4 text-purple-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
			<path stroke-linecap="round" stroke-linejoin="round" d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z" />
		</svg>
		<span class="hidden lg:inline">Dashboard</span>
		<span class="lg:hidden text-[10px]">Inicio</span>
	</button>
	<button type="button" 
		class="proveedor-tab flex flex-col lg:flex-row items-center gap-1 lg:gap-2 px-2 py-2 lg:py-3 font-semibold text-xs lg:text-sm whitespace-nowrap transition-all duration-300 text-gray-500 hover:text-purple-600 border-b-2 lg:border-b-2 border-transparent hover:border-purple-300 flex-1 lg:flex-initial" 
		data-nav-target="servicios"
		role="tab"
		aria-selected="false">
		<svg class="h-5 w-5 lg:h-4 lg:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
			<path stroke-linecap="round" stroke-linejoin="round" d="M20 6h-2.18c.11-.31.18-.65.18-1a2.996 2.996 0 0 0-5.5-1.65l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2z" />
		</svg>
		<span class="text-[10px] lg:text-sm">Servicios</span>
	</button>
	<button type="button" 
		class="proveedor-tab flex flex-col lg:flex-row items-center gap-1 lg:gap-2 px-2 py-2 lg:py-3 font-semibold text-xs lg:text-sm whitespace-nowrap transition-all duration-300 text-gray-500 hover:text-purple-600 border-b-2 lg:border-b-2 border-transparent hover:border-purple-300 flex-1 lg:flex-initial" 
		data-nav-target="reservas"
		role="tab"
		aria-selected="false">
		<svg class="h-5 w-5 lg:h-4 lg:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
			<path stroke-linecap="round" stroke-linejoin="round" d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2z" />
		</svg>
		<span class="text-[10px] lg:text-sm">Reservas</span>
	</button>
	<button type="button" 
		class="proveedor-tab flex flex-col lg:flex-row items-center gap-1 lg:gap-2 px-2 py-2 lg:py-3 font-semibold text-xs lg:text-sm whitespace-nowrap transition-all duration-300 text-gray-500 hover:text-purple-600 border-b-2 lg:border-b-2 border-transparent hover:border-purple-300 flex-1 lg:flex-initial" 
		data-nav-target="mensajes"
		role="tab"
		aria-selected="false">
		<svg class="h-5 w-5 lg:h-4 lg:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
			<path stroke-linecap="round" stroke-linejoin="round" d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z" />
		</svg>
		<span class="text-[10px] lg:text-sm">Mensajes</span>
	</button>
	<button type="button" 
		class="proveedor-tab flex flex-col lg:flex-row items-center gap-1 lg:gap-2 px-2 py-2 lg:py-3 font-semibold text-xs lg:text-sm whitespace-nowrap transition-all duration-300 text-gray-500 hover:text-purple-600 border-b-2 lg:border-b-2 border-transparent hover:border-purple-300 flex-1 lg:flex-initial" 
		data-nav-target="mi-empresa"
		role="tab"
		aria-selected="false">
		<svg class="h-5 w-5 lg:h-4 lg:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
			<path stroke-linecap="round" stroke-linejoin="round" d="M12 7V3H2v18h20V7H12z" />
		</svg>
		<span class="text-[10px] lg:text-sm">Empresa</span>
	</button>
</nav>
@endsection

@section('content')
<div class="min-h-screen bg-gradient-to-br from-purple-50 via-white to-pink-50">
	<div class="w-full px-4 sm:px-6 lg:px-8 py-8 pb-24 lg:pb-8">
		<!-- Dashboard Section -->
		<div class="proveedor-dashboard__section is-active" data-section="dashboard">
			<div class="space-y-6">
				<header class="space-y-2">
					<h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-purple-600 to-pink-600 bg-clip-text text-transparent">Dashboard</h1>
					<p class="text-gray-600 text-base lg:text-lg">Bienvenido a tu panel de proveedor. Gestiona tus servicios y reservas.</p>
				</header>
				<div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
					<div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow">
						<div class="flex items-center justify-between mb-4">
							<div class="p-3 rounded-xl bg-purple-100">
								<svg class="h-6 w-6 text-purple-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M20 6h-2.18c.11-.31.18-.65.18-1a2.996 2.996 0 0 0-5.5-1.65l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2z" />
								</svg>
							</div>
							<!-- (sub-containers moved below widgets grid) -->
						</div>
						<h3 id="widget-servicios-activos" class="text-2xl font-bold text-gray-900 mb-1">12</h3>
						<p class="text-sm text-gray-600">Servicios activos</p>
					</div>
					<div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow">
						<div class="flex items-center justify-between mb-4">
							<div class="p-3 rounded-xl bg-pink-100">
								<svg class="h-6 w-6 text-pink-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2z" />
								</svg>
							</div>
						</div>
						<h3 id="widget-reservas-pendientes" class="text-2xl font-bold text-gray-900 mb-1">8</h3>
						<p class="text-sm text-gray-600">Reservas pendientes</p>
					</div>
					<div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow">
						<div class="flex items-center justify-between mb-4">
							<div class="p-3 rounded-xl bg-emerald-100">
								<!-- Peso icon: larger and green using currentColor for easy theming -->
								<svg class="h-7 w-7 text-emerald-600" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
									<text x="50%" y="52%" text-anchor="middle" alignment-baseline="middle" font-size="16" font-weight="800" fill="currentColor">$</text>
								</svg>
							</div>
						</div>
						<h3 id="widget-ganancias" class="text-2xl font-bold text-gray-900 mb-1">$0</h3>
						<p class="text-sm text-gray-600">Ganancias (aceptadas)</p>
					</div>
					<div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow">
						<div class="flex items-center justify-between mb-4">
							<div class="p-3 rounded-xl bg-indigo-100">
								<svg class="h-6 w-6 text-indigo-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z" />
								</svg>
							</div>
						</div>
						<h3 id="widget-mensajes-nuevos" class="text-2xl font-bold text-gray-900 mb-1">3</h3>
						<p class="text-sm text-gray-600">Mensajes nuevos</p>
					</div>
				</div>

				<!-- Sub-containers (notificaciones, cotizaciones y próximas aceptadas) -->
				<div class="mt-6 grid gap-6 lg:grid-cols-3">
					<!-- Notificaciones recientes -->
					<div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
						<div class="flex items-center justify-between mb-4">
							<h4 class="text-lg font-semibold text-gray-900">Notificaciones recientes</h4>
							<button id="btn-refresh-notificaciones" class="text-sm text-gray-500 hover:text-gray-700">Actualizar</button>
						</div>
						<div id="proveedor-notificaciones" class="space-y-3 text-sm text-gray-700">
							<div class="text-gray-500">Cargando notificaciones…</div>
						</div>
					</div>

					<!-- Solicitudes en cotización -->
					<div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
						<div class="flex items-center justify-between mb-4">
							<h4 class="text-lg font-semibold text-gray-900">Solicitudes (cotización)</h4>
							<a id="link-ver-todas-cotizaciones" href="/dashboard/proveedor?open=reservas" class="text-sm text-indigo-600 hover:underline">Ver todas</a>
						</div>
						<div id="proveedor-solicitudes-cotizando" class="space-y-3 text-sm text-gray-700">
							<div class="text-gray-500">Cargando solicitudes…</div>
						</div>
					</div>

					<!-- Próximas solicitudes aceptadas -->
					<div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
						<div class="flex items-center justify-between mb-4">
							<h4 class="text-lg font-semibold text-gray-900">Solicitudes aceptadas (próximas)</h4>
							<a id="link-ver-proximas-aceptadas" href="/dashboard/proveedor?open=reservas" class="text-sm text-indigo-600 hover:underline">Ver calendario</a>
						</div>
						<div id="proveedor-solicitudes-proximas" class="space-y-3 text-sm text-gray-700">
							<div class="text-gray-500">Cargando próximas solicitudes…</div>
						</div>
					</div>
				</div>
			</div>
		</div>



		<!-- Servicios Section -->
		<div class="proveedor-dashboard__section hidden" data-section="servicios">
			<div class="space-y-6">
				<header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
					<div class="space-y-2">
						<h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-purple-600 to-pink-600 bg-clip-text text-transparent">Servicios</h1>
						<p class="text-gray-600 text-base lg:text-lg">Gestiona los servicios que ofreces a tus clientes.</p>
					</div>
					<button type="button" id="btn-nuevo-servicio" class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-purple-600 to-pink-600 text-white font-semibold rounded-xl shadow-lg hover:shadow-xl transition-all hover:scale-105">
						<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
							<path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
						</svg>
						Nuevo Servicio
					</button>
				</header>
				<div class="bg-white rounded-2xl shadow-lg p-4 lg:p-6 border border-gray-100">
					<div class="grid gap-4 sm:gap-6 grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
						<!-- Add card -->
						<button type="button" id="card-add-servicio" class="aspect-[4/3] rounded-2xl border-2 border-dashed border-purple-200/80 hover:border-purple-400 text-purple-600 hover:text-purple-700 bg-purple-50/30 hover:bg-purple-50 transition flex flex-col items-center justify-center gap-2">
							<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
								<path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
							</svg>
							<span class="text-sm font-semibold">Agregar servicio</span>
						</button>

						<!-- Real service cards from database -->
						@forelse($servicios as $servicio)
						<div class="group relative rounded-2xl overflow-hidden bg-white border border-gray-100 shadow-sm hover:shadow-md transition" data-servicio-id="{{ $servicio->id_servicio }}">
							<div class="aspect-[4/3] bg-gray-100 overflow-hidden relative">
								@if($servicio->imagenes && $servicio->imagenes->count() > 0)
									@php
										$imgUrl = $servicio->imagenes->first()->url_imagen;
										// Asegurarse de que no tenga barras al inicio
										$cleanPath = ltrim($imgUrl, '/');
										// Si ya tiene http/https, usar directamente, sino construir con asset
										if (Str::startsWith($imgUrl, ['http://', 'https://'])) {
											$imgSrc = $imgUrl;
										} else {
											$imgSrc = asset('storage/' . $cleanPath);
										}
									@endphp
									<img src="{{ $imgSrc }}" 
										 alt="{{ $servicio->nombre }}" 
										 class="h-full w-full object-cover opacity-90 group-hover:opacity-100 transition"
										 onload="console.log('✓ Imagen cargada:', '{{ $imgSrc }}');"
										 onerror="console.error('✗ Error cargando imagen:', '{{ $imgSrc }}', '\nRuta original DB:', '{{ $imgUrl }}', '\nRuta limpia:', '{{ $cleanPath }}'); this.style.display='none'; this.parentElement.innerHTML='<div class=\'h-full w-full flex flex-col items-center justify-center bg-gradient-to-br from-red-100 to-orange-100 p-4\'><svg class=\'h-12 w-12 text-red-400\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'currentColor\' stroke-width=\'2\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' d=\'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z\'/></svg><p class=\'text-xs text-red-600 mt-2 text-center\'>Error: Imagen no encontrada</p><p class=\'text-[10px] text-red-500 mt-1 break-all\'>{{ basename($imgUrl) }}</p></div>';">
								@else
									<div class="h-full w-full flex items-center justify-center bg-gradient-to-br from-purple-100 to-pink-100">
										<svg class="h-12 w-12 text-purple-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
										</svg>
									</div>
								@endif
								<!-- Status badge -->
								<div class="absolute top-2 right-2" data-status-badge>
									@if($servicio->estado === 'activo')
										<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Activo</span>
									@elseif($servicio->estado === 'en_revision')
										<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">En revisión</span>
									@else
										<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">Inactivo</span>
									@endif
								</div>
							</div>
							<div class="p-4">
								<h3 class="font-semibold text-gray-900 truncate mb-1" title="{{ $servicio->nombre }}">{{ $servicio->nombre }}</h3>
								<p class="text-xs text-gray-500 mb-3">
									{{ $servicio->categoria ? $servicio->categoria->nombre : 'Sin categoría' }} • ${{ number_format($servicio->precio, 2) }}
								</p>
								<div class="mt-4 flex items-center gap-2">
									<!-- Toggle estado -->
									<button type="button"
										class="toggle-estado-servicio relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-purple-600 focus:ring-offset-2"
										role="switch"
										aria-checked="{{ $servicio->estado === 'activo' ? 'true' : 'false' }}"
										data-estado="{{ $servicio->estado }}"
										title="{{ $servicio->estado === 'activo' ? 'Desactivar' : 'Activar' }} servicio">
										<span class="sr-only">Cambiar estado</span>
										<span aria-hidden="true"
											  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out translate-x-0"
											  data-switch-knob></span>
									</button>

									<script>
									  // Initialize switch color/state without JS build dependency
									  (function(){
										try {
										  var container = document.currentScript?.previousElementSibling?.previousElementSibling || null;
										  // In case DOM structure changes, fallback to finding closest button
										  var btn = container && container.classList.contains('toggle-estado-servicio') ? container : (document.currentScript && document.currentScript.previousElementSibling);
										  if (!btn || !btn.classList || !btn.classList.contains('toggle-estado-servicio')) return;
										  var checked = btn.getAttribute('aria-checked') === 'true';
										  btn.classList.toggle('bg-green-500', checked);
										  btn.classList.toggle('bg-gray-300', !checked);
										  var knob = btn.querySelector('[data-switch-knob]');
										  if (knob) {
											knob.style.transform = checked ? 'translateX(20px)' : 'translateX(0)';
										  }
										} catch(e){}
									  })();
									</script>

									<button type="button" class="btn-editar-servicio inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition">
										<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M4 20h4l10.5-10.5a2.5 2.5 0 10-3.536-3.536L4 16v4z"/>
										</svg>
										Editar
									</button>
									<button type="button" class="btn-eliminar-servicio inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium bg-red-50 text-red-600 hover:bg-red-100 transition">
										<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7h6m-7 0V5a2 2 0 012-2h2a2 2 0 012 2v2m7 0H5"/>
										</svg>
										Eliminar
									</button>
								</div>
							</div>
						</div>
						@empty
						<!-- Empty state when no services -->
						<div class="col-span-full flex flex-col items-center justify-center py-12 text-center">
							<div class="p-4 rounded-full bg-purple-100 mb-4">
								<svg class="h-12 w-12 text-purple-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
								</svg>
							</div>
							<h3 class="text-lg font-semibold text-gray-900 mb-2">No tienes servicios aún</h3>
							<p class="text-gray-600 mb-4">Comienza agregando tu primer servicio haciendo clic en el botón de arriba.</p>
						</div>
						@endforelse
					</div>
				</div>
			</div>
		</div>

		<!-- Reservas Section -->
		<div class="proveedor-dashboard__section hidden" data-section="reservas">
			<div class="space-y-6">
				<header class="space-y-2">
					<h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-purple-600 to-pink-600 bg-clip-text text-transparent">Reservas</h1>
					<p class="text-gray-600 text-base lg:text-lg">Administra las reservas de tus servicios.</p>
				</header>
				<div class="bg-white rounded-2xl shadow-lg p-6 lg:p-8 border border-gray-100">
					<!-- Grid container for dynamic Reserva cards (populated by proveedor-dashboard.js) -->
					<div id="proveedor-reservas-grid" class="grid gap-4 sm:gap-6 grid-cols-1 md:grid-cols-2 lg:grid-cols-3"></div>
					<div id="proveedor-reservas-empty" class="text-gray-600 mt-4">Cargando reservas…</div>
				</div>
			</div>
		</div>

		<!-- Mensajes Section -->
		<div class="proveedor-dashboard__section hidden" data-section="mensajes">
			@include('messages._widget', ['role' => 'proveedor'])
		</div>

			<!-- Mi Empresa Section -->
			<div class="proveedor-dashboard__section hidden" data-section="mi-empresa">
				@php
					$perfil = auth()->user()?->perfilProveedor ?? null;
					$fotoEmpresa = $perfil && $perfil->foto_empresa ? asset('storage/' . ltrim($perfil->foto_empresa, '/')) : null;
					$polPagos = \App\Models\PoliticaPago::orderBy('nombre')->get();
					$polCanc = \App\Models\PoliticaCancelacion::orderBy('nombre')->get();
				@endphp
				<div class="space-y-6">
					<div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
					<header class="relative bg-white/0 pb-8">
						<div class="flex items-start justify-between">
							<div>
								<h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-purple-600 to-pink-600 bg-clip-text text-transparent">Mi Empresa</h1>
								<p class="text-gray-600 text-base lg:text-lg">Gestiona la información de tu empresa proveedora</p>
							</div>
							<div class="flex items-center gap-3">
								<button id="empresa-edit-toggle" type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl system-btn text-sm font-semibold shadow btn-anim hover:opacity-95 transition">
									<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
									Editar Empresa
								</button>
								<div id="empresa-edit-actions" class="hidden items-center gap-3">
									<button id="btn-cancel-empresa" type="button" class="px-4 py-2 rounded-lg border bg-white text-gray-700 btn-anim">Cancelar</button>
									<button id="btn-save-empresa" type="button" class="px-4 py-2 rounded-lg system-btn font-semibold btn-anim">Guardar Cambios</button>
								</div>
							</div>
						</div>

						<div class="mt-6 relative">
							<div class="h-32 rounded-2xl bg-gradient-to-r from-purple-600 to-pink-500"></div>
							<div class="absolute left-1/2 transform -translate-x-1/2 -bottom-14">
								<div id="empresa-avatar-wrapper" class="relative w-36 h-36">
									@if($fotoEmpresa)
										<img id="empresa-foto-img" src="{{ $fotoEmpresa }}" alt="{{ $perfil->empresa ?? 'Empresa' }}" class="w-36 h-36 rounded-full ring-4 ring-white object-cover shadow-lg" />
									@else
										<div id="empresa-foto-fallback" class="w-36 h-36 rounded-full ring-4 ring-white bg-white shadow-lg flex items-center justify-center text-xl font-semibold text-purple-700" style="background:linear-gradient(90deg,#fff7ed,#fce7f3)">{{ strtoupper(substr(($perfil->empresa ?? 'EV'),0,2)) }}</div>
									@endif
									<div class="avatar-hover-overlay" aria-hidden="true">
										<div id="empresa-avatar-overlay" class="avatar-hover-circle" title="Cambiar foto de empresa" role="button" tabindex="0">
											<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25z"></path><path d="M20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"></path></svg>
										</div>
									</div>
								</div>
							</div>
						</div>

					<div class="mt-16 grid grid-cols-1 lg:grid-cols-3 gap-6">
						<!-- Left column: Empresa info + ubicación -->
						<div class="space-y-6 lg:col-span-2">
							<div class="bg-white rounded-2xl shadow p-6 border border-gray-100">
								<h3 class="text-lg font-semibold text-gray-900 mb-4">Información de la Empresa</h3>
								<form id="empresa-edit-form">
								<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
									<div>
										<div class="text-xs text-gray-500">Nombre de la empresa</div>
										<div class="font-medium text-gray-900 view-field" data-field="empresa">{{ $perfil->empresa ?? '—' }}</div>
										<input class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" name="empresa" data-field="empresa" value="{{ $perfil->empresa ?? '' }}" />
									</div>
									<div>
										<div class="text-xs text-gray-500">Años de experiencia</div>
										<div class="font-medium text-gray-900 view-field" data-field="anios_experiencia">{{ $perfil->anios_experiencia ?? '—' }}</div>
										<input type="number" min="0" class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" name="anios_experiencia" data-field="anios_experiencia" value="{{ $perfil->anios_experiencia ?? '' }}" />
									</div>
									<div class="sm:col-span-2">
										<div class="text-xs text-gray-500">Teléfono de contacto</div>
										<div class="font-medium text-gray-900 view-field" data-field="contacto_telefono">{{ $perfil->contacto_telefono ?? '—' }}</div>
										<input type="tel" class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" name="contacto_telefono" data-field="contacto_telefono" value="{{ $perfil->contacto_telefono ?? '' }}" />
									</div>
									<div class="sm:col-span-2">
										<div class="text-xs text-gray-500">Sitio web</div>
										<div class="font-medium text-gray-900 view-field" data-field="sitio_web">{{ $perfil->sitio_web ?? '—' }}</div>
										<input type="url" class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" name="sitio_web" data-field="sitio_web" value="{{ $perfil->sitio_web ?? '' }}" />
									</div>
									<div class="sm:col-span-2">
										<div class="text-xs text-gray-500">Descripción</div>
										<div class="view-field" data-field="descripcion">
											@if($perfil && $perfil->descripcion)
												<div class="text-sm text-gray-700 whitespace-pre-wrap">{{ $perfil->descripcion }}</div>
											@else
												<div class="text-sm text-gray-500">No hay descripción.</div>
											@endif
										</div>
										<textarea name="descripcion" data-field="descripcion" class="edit-field system-input hidden mt-2 w-full rounded-md border px-3 py-2" rows="4">{{ $perfil->descripcion ?? '' }}</textarea>
									</div>
								</div>
								<div class="mt-4 hidden edit-controls" style="display:none">
									<div class="flex items-center gap-3">
										<button id="btn-save-empresa-inline" type="button" class="px-4 py-2 rounded-lg system-btn btn-anim">Guardar</button>
										<button id="btn-cancel-empresa-inline" type="button" class="px-4 py-2 rounded-lg border btn-anim">Cancelar</button>
										<label class="ml-auto flex items-center gap-2 text-sm text-gray-600">Cambiar foto
											<input type="file" id="input-foto-empresa" name="foto_empresa" accept="image/*" class="ml-2 edit-field hidden" />
										</label>
									</div>
								</div>
								</form>
							</div>

							<div class="bg-white rounded-2xl shadow p-6 border border-gray-100 mt-4">
								<h3 class="text-lg font-semibold text-gray-900 mb-4">Ubicación</h3>
								<div class="view-field" data-field="direccion">
									@if($perfil && $perfil->direccion)
										<div class="text-sm text-gray-700">{{ $perfil->direccion }}</div>
									@else
										<div class="text-sm text-gray-500">No se ha establecido una dirección.</div>
									@endif
								</div>
								<div class="relative mt-2 edit-field hidden">
									<input type="text" name="direccion" data-field="direccion" class="system-input w-full pr-10" placeholder="Calle, número, colonia, ciudad..." value="{{ $perfil->direccion ?? '' }}" autocomplete="off" />
									<div class="absolute z-10 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-lg hidden" data-suggestions></div>
									<input type="hidden" name="latitud" class="edit-field hidden" value="{{ $perfil->latitud ?? '' }}" />
									<input type="hidden" name="longitud" class="edit-field hidden" value="{{ $perfil->longitud ?? '' }}" />
								</div>
							</div>
						</div>

						<!-- Right column: Políticas y estado -->
						<div class="space-y-6">
							<div class="bg-white rounded-2xl shadow p-6 border border-gray-100">
								<h3 class="text-lg font-semibold text-gray-900 mb-4">Políticas y Estado</h3>
								<div class="text-xs text-gray-500">Estado de verificación</div>
								<div class="font-medium text-gray-900 view-field mb-3" data-field="estado_verificacion">{{ $perfil->estado_verificacion ?? 'no_verificado' }}</div>
								<select name="estado_verificacion" class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" data-field="estado_verificacion">
									<option value="no_verificado" {{ ($perfil->estado_verificacion ?? '') === 'no_verificado' ? 'selected' : '' }}>No verificado</option>
									<option value="en_proceso" {{ ($perfil->estado_verificacion ?? '') === 'en_proceso' ? 'selected' : '' }}>En proceso</option>
									<option value="verificado" {{ ($perfil->estado_verificacion ?? '') === 'verificado' ? 'selected' : '' }}>Verificado</option>
								</select>
								<div class="mt-4">
									<div class="text-xs text-gray-500">Política de pago</div>
									<div class="font-medium text-gray-900 view-field" data-field="fk_id_politica_pago">{{ $perfil->fk_id_politica_pago ? ($polPagos->firstWhere('id_politica_pago', $perfil->fk_id_politica_pago)?->nombre ?? $perfil->fk_id_politica_pago) : '—' }}</div>
									<select name="fk_id_politica_pago" class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" data-field="fk_id_politica_pago">
										<option value="">-- Seleccionar --</option>
										@foreach($polPagos as $pp)
											<option value="{{ $pp->id_politica_pago }}" {{ ($perfil->fk_id_politica_pago ?? '') == $pp->id_politica_pago ? 'selected' : '' }}>{{ $pp->nombre }}</option>
										@endforeach
									</select>
								</div>
								<div class="mt-4">
									<div class="text-xs text-gray-500">Política de cancelación</div>
									<div class="font-medium text-gray-900 view-field" data-field="fk_id_politica_cancelacion">{{ $perfil->fk_id_politica_cancelacion ? ($polCanc->firstWhere('id_politica_cancelacion', $perfil->fk_id_politica_cancelacion)?->nombre ?? $perfil->fk_id_politica_cancelacion) : '—' }}</div>
									<select name="fk_id_politica_cancelacion" class="edit-field system-input hidden mt-1 w-full rounded-md border px-3 py-2" data-field="fk_id_politica_cancelacion">
										<option value="">-- Seleccionar --</option>
										@foreach($polCanc as $pc)
											<option value="{{ $pc->id_politica_cancelacion }}" {{ ($perfil->fk_id_politica_cancelacion ?? '') == $pc->id_politica_cancelacion ? 'selected' : '' }}>{{ $pc->nombre }}</option>
										@endforeach
									</select>
								</div>
							</div>
						</div>
					</div>
				</div>
	</div>
</div>
@endsection

@push('scripts')
    @vite(['resources/js/proveedor-dashboard.js'])
@endpush

@push('scripts')
<script>
// Empresa edit + cropper and save (behaviour copied from anfitrión, adapted to perfiles_proveedor)
(function(){
	const sectionSelector = '.proveedor-dashboard__section[data-section="mi-empresa"]';
	const section = document.querySelector(sectionSelector);
	if (!section) return;

	const editBtn = document.getElementById('empresa-edit-toggle');
	const headerActions = document.getElementById('empresa-edit-actions');
	const saveBtn = document.getElementById('btn-save-empresa');
	const cancelBtn = document.getElementById('btn-cancel-empresa');
	const viewFields = Array.from(section.querySelectorAll('.view-field'));
	const editFields = Array.from(section.querySelectorAll('.edit-field'));
	const avatarWrapper = document.getElementById('empresa-avatar-wrapper');
	const avatarOverlay = document.getElementById('empresa-avatar-overlay');
	const fileInput = document.getElementById('input-foto-empresa');
	const fotoImg = document.getElementById('empresa-foto-img');
	const fotoFallback = document.getElementById('empresa-foto-fallback');

	// create cropping modal markup dynamically (ids suffixed -empresa)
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
							<button id="crop-select-file-empresa" class="flex-1 px-3 py-2 system-btn rounded-lg btn-anim">Seleccionar imagen</button>
							<button id="crop-clear-file-empresa" class="px-3 py-2 border rounded-lg hidden btn-anim">Limpiar</button>
						</div>
					</div>
					<div class="w-40 flex flex-col gap-3 items-center">
						<label class="text-sm text-gray-600">Zoom</label>
						<input id="crop-zoom-empresa" type="range" min="1" max="3" step="0.01" value="1" />
						<button id="crop-confirm-empresa" class="mt-4 px-3 py-2 system-btn rounded-lg btn-anim">Aplicar</button>
						<button id="crop-cancel-empresa" class="mt-2 px-3 py-2 border rounded-lg btn-anim">Cancelar</button>
					</div>
				</div>
			</div>
		</div>`;
	document.body.insertAdjacentHTML('beforeend', cropModalHtml);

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
	// make a global so save handler can access it
	window.pendingCroppedBlobEmpresa = null;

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

	cropCancel.addEventListener('click', function(){ cropModal.classList.add('hidden'); cropModal.style.display = 'none'; window.pendingCroppedBlobEmpresa = null; });

	cropConfirm.addEventListener('click', function(){
		const s = cropCanvas.width;
		const tmp = document.createElement('canvas'); tmp.width = s; tmp.height = s; const tctx = tmp.getContext('2d');
		tctx.beginPath(); tctx.arc(s/2, s/2, s/2, 0, Math.PI*2); tctx.closePath(); tctx.clip();
		tctx.drawImage(cropCanvas, 0, 0);
		tmp.toBlob(function(blob){ window.pendingCroppedBlobEmpresa = blob; const url = URL.createObjectURL(blob); const avatarImg = document.getElementById('empresa-foto-img'); const fallback = document.getElementById('empresa-foto-fallback'); if (avatarImg) avatarImg.src = url; if (fallback) { fallback.style.display = 'none'; } cropModal.classList.add('hidden'); cropModal.style.display = 'none'; }, 'image/png');
	});

	if (cropSelectFile && cropFileInput) {
		cropSelectFile.addEventListener('click', function(e){ e.preventDefault(); cropFileInput.click(); });
	}
	if (cropClearFile) {
		cropClearFile.addEventListener('click', function(e){ e.preventDefault(); if (cropFileInput) { cropFileInput.value = ''; } const initial = (document.getElementById('empresa-foto-img') && document.getElementById('empresa-foto-img').src) ? document.getElementById('empresa-foto-img').src : ''; if (initial) { cropImg = new Image(); cropImg.onload = function(){ imgScale = 1; imgOffset = { x:0, y:0 }; repaintCropCanvas(); }; cropImg.src = initial; } cropClearFile.classList.add('hidden'); });
	}
	if (cropFileInput){ cropFileInput.addEventListener('change', function(){ const f = cropFileInput.files && cropFileInput.files[0]; if (!f) return; openCropperWithFile(f); if (cropClearFile) cropClearFile.classList.remove('hidden'); }); }

	// open modal when clicking overlay or avatar while in edit mode
	if (avatarOverlay){
		avatarOverlay.addEventListener('click', function(e){ e.preventDefault(); // if there is an existing foto, load it into the cropper for context
			const initial = (fotoImg && fotoImg.src) ? fotoImg.src : '';
			if (initial) { cropImg = new Image(); cropImg.onload = function(){ imgScale = 1; imgOffset = { x:0, y:0 }; resizeCanvasToContainer(); setTimeout(repaintCropCanvas,20); }; cropImg.src = initial; } else { resizeCanvasToContainer(); setTimeout(repaintCropCanvas,20); } cropModal.classList.remove('hidden'); cropModal.style.display = 'flex'; });
		avatarOverlay.addEventListener('keydown', function(e){ if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); avatarOverlay.click(); } });
	}
	if (avatarWrapper){
		avatarWrapper.addEventListener('click', function(e){ if (!avatarWrapper.classList.contains('is-editing')) return; e.preventDefault(); const initial = (fotoImg && fotoImg.src) ? fotoImg.src : ''; if (initial) { cropImg = new Image(); cropImg.onload = function(){ imgScale = 1; imgOffset = { x:0, y:0 }; resizeCanvasToContainer(); setTimeout(repaintCropCanvas,20); }; cropImg.src = initial; } else { resizeCanvasToContainer(); setTimeout(repaintCropCanvas,20); } cropModal.classList.remove('hidden'); cropModal.style.display = 'flex'; });
	}

	function toggleEditMode(enable){
		viewFields.forEach(v => { v.style.display = enable ? 'none' : ''; });
		editFields.forEach(e => { e.classList.toggle('hidden', !enable); if (enable) e.style.display = ''; else e.style.display = 'none'; });
		if (editBtn) editBtn.style.display = enable ? 'none' : '';
		if (headerActions) headerActions.classList.toggle('hidden', !enable);
		if (avatarWrapper) { avatarWrapper.classList.toggle('is-editing', !!enable); avatarWrapper.style.cursor = enable ? 'pointer' : 'default'; }
	}

	function restoreEditFieldsFromView(){
		editFields.forEach(inp => {
			const field = inp.getAttribute('data-field');
			const view = section.querySelector('.view-field[data-field="'+field+'"]');
			try{
				if (view) {
					if (inp.tagName.toLowerCase() === 'textarea' || inp.tagName.toLowerCase() === 'select' || inp.type === 'text' || inp.type === 'number' || inp.type === 'tel' || inp.type === 'url') {
						inp.value = (view && view.textContent.trim() !== '—') ? view.textContent.trim() : '';
					}
				}
			}catch(e){ }
		});
	}

	async function saveEmpresa(){
		const fd = new FormData();
		// collect edit inputs within this empresa section
		const controls = Array.from(section.querySelectorAll('input[name], textarea[name], select[name]'));
		controls.forEach(inp => {
			const name = inp.getAttribute('name');
			if (!name) return;
			if (inp.type === 'file') return; // handled separately
			fd.append(name, inp.value || '');
		});

		// attach cropped blob if present
		if (window.pendingCroppedBlobEmpresa) {
			fd.append('foto_empresa', window.pendingCroppedBlobEmpresa, 'empresa.png');
		} else if (fileInput && fileInput.files && fileInput.files[0]) {
			fd.append('foto_empresa', fileInput.files[0]);
		}

		// method spoof
		fd.append('_method', 'PATCH');
		const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
		if (token) fd.append('_token', token);

		function clearValidationErrors(){ section.querySelectorAll('.field-error').forEach(el => el.remove()); }
		function showValidationErrors(errors){ clearValidationErrors(); for (const key in errors){ const field = section.querySelector('[name="'+key+'"]'); const msgs = Array.isArray(errors[key]) ? errors[key] : [String(errors[key])]; const node = document.createElement('div'); node.className = 'field-error text-red-600 text-sm mt-1'; node.textContent = msgs.join(', '); if (field && field.parentNode) field.parentNode.appendChild(node); }}

		try{
			if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Guardando...'; }
			const fetchHeaders = token ? { 'X-CSRF-TOKEN': token, 'X-HTTP-Method-Override': 'PATCH' } : { 'X-HTTP-Method-Override': 'PATCH' };
			const res = await fetch('{{ route('proveedor.perfil.update') }}', { method: 'POST', credentials: 'same-origin', headers: fetchHeaders, body: fd });
			if (!res.ok) {
				let body = null; try{ body = await res.json(); }catch(e){ body = await res.text().catch(()=>null); }
				if (res.status === 422 && body && body.errors){ showValidationErrors(body.errors); alert('Errores en el formulario, corríjalos.'); return false; }
				const msg = body && body.error ? body.error : (typeof body === 'string' ? body : ('HTTP ' + res.status));
				alert('Error al guardar: ' + msg);
				return false;
			}
			const j = await res.json();
			if (j && j.success) {
				const p = j.perfil || {};
				// update view fields
				Object.keys(p).forEach(k => {
					const el = section.querySelector('.view-field[data-field="'+k+'"]');
					if (el) el.textContent = (p[k] !== null && p[k] !== '') ? p[k] : (k === 'anios_experiencia' ? (p[k] ? p[k] : '—') : '—');
				});
				// update foto if returned
				if (j.foto_url) {
					if (fotoImg) fotoImg.src = j.foto_url;
					if (fotoFallback) fotoFallback.style.display = 'none';
				}
				clearValidationErrors();
				toggleEditMode(false);
				window.pendingCroppedBlobEmpresa = null;
				return true;
			} else {
				alert('Respuesta inesperada del servidor');
				return false;
			}
		}catch(err){ console.error(err); alert('Error de red: ' + (err.message || err)); return false; }
		finally{ if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Guardar Cambios'; } }
	}

	function cancelEdit(){ restoreEditFieldsFromView(); toggleEditMode(false); }

	if (editBtn) { editBtn.addEventListener('click', function(ev){ ev.preventDefault(); restoreEditFieldsFromView(); toggleEditMode(true); }); }
	if (cancelBtn){ cancelBtn.addEventListener('click', function(e){ e.preventDefault(); cancelEdit(); }); }
	if (saveBtn){ saveBtn.addEventListener('click', async function(e){ e.preventDefault(); await saveEmpresa(); }); }

	// file input preview: keep behavior
	if (fileInput){ fileInput.addEventListener('change', function(){ const f = fileInput.files && fileInput.files[0]; if (!f) return; const url = URL.createObjectURL(f); if (fotoImg){ fotoImg.src = url; } if (fotoFallback){ fotoFallback.style.display = 'none'; } if (avatarWrapper) avatarWrapper.classList.add('is-editing'); }); }

	// init
	toggleEditMode(false);

})();
</script>
@endpush

@section('modals')
	<!-- Servicio Wizard: right-side drawer -->
	<div id="servicio-wizard" class="fixed inset-0 z-[70] hidden" aria-hidden="true">
		<!-- Overlay -->
		<div class="absolute inset-0 bg-black/40 backdrop-blur-[1px] opacity-0 transition-opacity duration-200" data-wizard-overlay></div>
		<!-- Panel -->
		<div class="absolute right-0 top-0 h-full w-full max-w-full md:max-w-[640px] bg-white shadow-2xl border-l border-gray-200 translate-x-full transition-transform duration-300" data-wizard-panel>
			<div class="flex items-center justify-between px-4 py-3 border-b border-gray-200">
				<div>
					<h3 class="text-lg font-semibold text-gray-900">Nuevo servicio</h3>
					<p class="text-xs text-gray-500">Completa los pasos para publicar tu servicio</p>
				</div>
				<button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg hover:bg-gray-100" data-wizard-close>
					<svg class="h-5 w-5 text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
					<span class="sr-only">Cerrar</span>
				</button>
			</div>

			<!-- Progress -->
			<div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
				<ol class="flex items-center gap-2 text-xs text-gray-500" data-wizard-steps-indicator>
					<li class="step is-active">1. Básicos</li>
					<li>2. Cotización</li>
					<li>3. Capacidad/Duración</li>
					<li>4. Operativa</li>
					<li>5. Cobertura</li>
					<li>6. Imágenes</li>
				</ol>
				<div class="text-[11px] md:text-xs text-gray-500" data-step-counter>Paso 1 de 6</div>
			</div>

            <!-- Content -->
            <form id="form-servicio" class="h-[calc(100%-9rem)] overflow-y-auto px-6 py-6">
                @csrf
                <!-- Paso 1: Básicos -->
                <section data-wizard-step="1" class="space-y-6">
                    <div class="flex items-start gap-3 p-4 bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg border border-purple-200">
                        <svg class="h-5 w-5 text-purple-600 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
                        </svg>
                        <div class="text-sm text-purple-900">
                            <p class="font-semibold">Información básica</p>
                            <p class="text-purple-700 mt-1">Define qué servicio ofreces y a qué categoría pertenece.</p>
                        </div>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                            <svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                            </svg>
                            Categoría del servicio
                            <div class="group relative inline-block ml-auto">
                                <svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
                                </svg>
                                <div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
                                    Selecciona la categoría que mejor describa tu servicio. Esto ayuda a los clientes a encontrarte más fácilmente.
                                    <div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
                                </div>
                            </div>
                        </label>
                        <select name="fk_id_categoria" required class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 bg-white">
                            <option value="">Selecciona una categoría</option>
                            @foreach($categorias ?? [] as $cat)
                                <option value="{{ $cat->id_categoria }}">{{ $cat->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                            <svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Nombre del servicio
                            <div class="group relative inline-block ml-auto">
                                <svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
                                </svg>
                                <div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
                                    Usa un nombre claro y específico (máx. 150 caracteres). Ejemplo: "Catering gourmet para bodas".
                                    <div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
                                </div>
                            </div>
                        </label>
                        <input type="text" name="nombre" required maxlength="150" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 bg-white" placeholder="Ej. Catering gourmet para bodas" />
                    </div>
                    
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                            <svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/>
                            </svg>
                            Descripción detallada
                            <div class="group relative inline-block ml-auto">
                                <svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
                                </svg>
                                <div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
                                    Describe en detalle qué incluye tu servicio, qué lo hace especial y los beneficios que ofreces. Una buena descripción aumenta las conversiones.
                                    <div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
                                </div>
                            </div>
                        </label>
                        <textarea name="descripcion" required rows="6" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 resize-none bg-white" placeholder="Describe en detalle tu servicio: qué incluye, qué lo hace especial, beneficios..."></textarea>
                    </div>
                </section>

                <!-- Paso 2: Cotización -->
                <section data-wizard-step="2" class="space-y-6 hidden">
                    <div class="flex items-start gap-3 p-4 bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg border border-purple-200">
                        <svg class="h-5 w-5 text-purple-600 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div class="text-sm text-purple-900">
                            <p class="font-semibold">Modelo de cotización y precio</p>
                            <p class="text-purple-700 mt-1">Define cómo cobrarás por tu servicio.</p>
                        </div>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                            <svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            Tipo de cotización
                            <div class="group relative inline-block ml-auto">
                                <svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
                                </svg>
                                <div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
                                    Elige si cobrarás según el número de invitados o por el tiempo del evento.
                                    <div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
                                </div>
                            </div>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="relative flex items-center gap-3 p-4 rounded border-2 border-gray-200 cursor-pointer hover:border-purple-300 has-[:checked]:border-purple-600 has-[:checked]:bg-purple-50 transition">
                                <input type="radio" name="tipo_cotizacion" value="por_invitados" class="text-purple-600 focus:ring-purple-500" checked>
                                <div class="flex-1">
                                    <span class="block text-sm font-semibold text-gray-900">Por invitados</span>
                                    <span class="block text-xs text-gray-600">Precio según # de personas</span>
                                </div>
                            </label>
                            <label class="relative flex items-center gap-3 p-4 rounded border-2 border-gray-200 cursor-pointer hover:border-purple-300 has-[:checked]:border-purple-600 has-[:checked]:bg-purple-50 transition">
                                <input type="radio" name="tipo_cotizacion" value="por_horas" class="text-purple-600 focus:ring-purple-500">
                                <div class="flex-1">
                                    <span class="block text-sm font-semibold text-gray-900">Por horas</span>
                                    <span class="block text-xs text-gray-600">Precio por tiempo</span>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                            <svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Precio base
                            <div class="group relative inline-block ml-auto">
                                <svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
                                </svg>
                                <div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
                                    Precio estándar o punto de partida para cotizar tu servicio.
                                    <div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
                                </div>
                            </div>
                        </label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 font-semibold">$</span>
                            <input type="number" step="0.01" name="precio" required min="0" class="block w-full pl-10 pr-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 bg-white" placeholder="0.00" />
                        </div>
                    </div>
                </section>

				<!-- Paso 3: Capacidad y duración -->
				<section data-wizard-step="3" class="space-y-6 hidden">
					<div class="flex items-start gap-3 p-4 bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg border border-purple-200">
						<svg class="h-5 w-5 text-purple-600 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
							<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v8m4-4H8m12 0A8 8 0 118 4.929M12 2v2"/>
						</svg>
						<div class="text-sm text-purple-900">
							<p class="font-semibold">Capacidad y duración</p>
							<p class="text-purple-700 mt-1">Define límites de invitados y cómo se mide la duración del servicio.</p>
						</div>
					</div>

					<!-- Capacidad por invitados -->
					<div class="grid grid-cols-2 gap-4" data-when="por_invitados">
						<div class="space-y-2">
							<label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
								<svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m4-6a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
								Invitados mínimos
							</label>
							<input type="number" name="invitados_min" min="1" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 bg-white" placeholder="Ej. 20" />
						</div>
						<div class="space-y-2">
							<label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
								<svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m4-6a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
								Invitados máximos
							</label>
							<input type="number" name="invitados_max" min="1" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 bg-white" placeholder="Ej. 200" />
						</div>
					</div>

					<!-- Tipo de duración -->
					<div class="space-y-2">
						<label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
							<svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
							Tipo de duración
							<div class="group relative inline-block ml-auto">
								<svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
								</svg>
								<div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
									Define si tu servicio tiene una duración fija o un rango de horas.
									<div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
								</div>
							</div>
						</label>
						<div class="grid grid-cols-2 gap-3">
							<label class="relative flex items-center gap-3 p-4 rounded border-2 border-gray-200 cursor-pointer hover:border-purple-300 has-[:checked]:border-purple-600 has-[:checked]:bg-purple-50 transition">
								<input type="radio" name="tipo_duracion" value="fija" class="text-purple-600 focus:ring-purple-500" checked>
								<div class="flex-1">
									<span class="block text-sm font-semibold text-gray-900">Fija</span>
									<span class="block text-xs text-gray-600">Una sola duración (en horas)</span>
								</div>
							</label>
							<label class="relative flex items-center gap-3 p-4 rounded border-2 border-gray-200 cursor-pointer hover:border-purple-300 has-[:checked]:border-purple-600 has-[:checked]:bg-purple-50 transition">
								<input type="radio" name="tipo_duracion" value="rango" class="text-purple-600 focus:ring-purple-500">
								<div class="flex-1">
									<span class="block text-sm font-semibold text-gray-900">Rango</span>
									<span class="block text-xs text-gray-600">Definir mínimo y máximo (horas)</span>
								</div>
							</label>
						</div>
					</div>

					<!-- Duración fija -->
					<div class="space-y-2" data-duracion="fija">
						<label class="block text-sm font-medium text-gray-900">Horas (fija)</label>
						<input type="number" name="duracion_fija_horas" min="1" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 bg-white" placeholder="Ej. 4" />
					</div>

					<!-- Duración en rango -->
					<div class="grid grid-cols-2 gap-4 hidden" data-duracion="rango">
						<div class="space-y-2">
							<label class="block text-sm font-medium text-gray-900">Mín. horas</label>
							<input type="number" name="duracion_min_horas" min="1" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 bg-white" placeholder="Ej. 2" />
						</div>
						<div class="space-y-2">
							<label class="block text-sm font-medium text-gray-900">Máx. horas</label>
							<input type="number" name="duracion_max_horas" min="1" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 bg-white" placeholder="Ej. 8" />
						</div>
					</div>
				</section>

				<!-- Paso 4: Operativa -->
				<section data-wizard-step="4" class="space-y-6 hidden">
					<div class="flex items-start gap-3 p-4 bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg border border-purple-200">
						<svg class="h-5 w-5 text-purple-600 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
							<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2v-7H3v7a2 2 0 002 2z"/>
						</svg>
						<div class="text-sm text-purple-900">
							<p class="font-semibold">Operativa</p>
							<p class="text-purple-700 mt-1">Tiempos de anticipación y recuperación, concurrencia y transporte.</p>
						</div>
					</div>

					<div class="grid grid-cols-2 gap-4">
						<div class="space-y-2">
							<label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
								<svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2v-7H3v7a2 2 0 002 2z"/></svg>
								Anticipación
								<div class="group relative inline-block ml-auto">
									<svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
										<path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
									</svg>
									<div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
										Tiempo mínimo que requieres para aceptar una reserva.
										<div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
									</div>
								</div>
							</label>
							<div class="flex gap-2">
								<input type="number" name="anticipacion_valor" min="1" class="w-24 px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 bg-white" placeholder="2" />
								<select name="anticipacion_unidad" class="flex-1 px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 bg-white">
									<option value="dias">Días</option>
									<option value="semanas">Semanas</option>
									<option value="meses">Meses</option>
								</select>
							</div>
						</div>
						<div class="space-y-2">
							<label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
								<svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
								Recuperación (opcional)
								<div class="group relative inline-block ml-auto">
									<svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
										<path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
									</svg>
									<div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
										Tiempo de descanso o desmontaje necesario entre eventos consecutivos.
										<div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
									</div>
								</div>
							</label>
							<div class="flex gap-2">
								<input type="number" name="recuperacion_valor" min="1" class="w-24 px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 bg-white" placeholder="1" />
								<select name="recuperacion_unidad" class="flex-1 px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 bg-white">
									<option value="">N/A</option>
									<option value="dias">Días</option>
									<option value="semanas">Semanas</option>
									<option value="meses">Meses</option>
								</select>
							</div>
						</div>
					</div>

					<div class="grid grid-cols-2 gap-4">
						<div class="space-y-2">
							<label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
								<svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2v-7H3v7a2 2 0 002 2z"/></svg>
								Eventos simultáneos
								<div class="group relative inline-block ml-auto">
									<svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
										<path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
									</svg>
									<div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
										Cuántos eventos puedes atender al mismo tiempo (generalmente 1).
										<div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
									</div>
								</div>
							</label>
							<input type="number" name="eventos_simultaneos" min="1" value="1" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-gray-900 bg-white" />
						</div>
						<div class="flex items-end pb-3">
							<label class="inline-flex items-center gap-2 cursor-pointer">
								<input type="checkbox" name="incluye_transporte" class="w-5 h-5 text-purple-600 rounded border-gray-300 focus:ring-purple-500" />
								<span class="text-sm font-medium text-gray-700">Incluye transporte</span>
							</label>
						</div>
					</div>
				</section>

				<!-- Paso 5: Zonas de cobertura -->
				<section data-wizard-step="5" class="space-y-6 hidden">
					<div class="flex items-start gap-3 p-4 bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg border border-purple-200">
						<svg class="h-5 w-5 text-purple-600 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
							<path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 12.414a4 4 0 10-5.657 5.657l4.243 4.243a8 8 0 1011.314-11.314l-4.243 4.243z"/>
						</svg>
						<div class="text-sm text-purple-900">
							<p class="font-semibold">Zonas de cobertura</p>
							<p class="text-purple-700 mt-1">Usa el autocompletado para buscar una dirección y ajusta latitud/longitud si es necesario.</p>
						</div>
					</div>

					<div class="space-y-4" data-zonas-wrapper>
						<div class="relative grid grid-cols-1 gap-3 border rounded p-3 bg-white shadow-sm">
							<div class="flex items-center justify-between">
								<label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
									<svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 12.414a4 4 0 10-5.657 5.657l4.243 4.243a8 8 0 1011.314-11.314l-4.243 4.243z"/></svg>
									Dirección completa
									<div class="group relative inline-block ml-2">
										<svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
										</svg>
										<div class="hidden group-hover:block absolute left-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
											Escribe la dirección completa y selecciona una sugerencia. Latitud/longitud se completarán automáticamente.
											<div class="absolute -top-1 left-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
										</div>
									</div>
								</label>
								<button type="button" class="p-2 rounded text-red-600 hover:bg-red-50" title="Eliminar zona" data-remove-zona>
									<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7h6m-7 0V5a2 2 0 012-2h2a2 2 0 012 2v2m7 0H5"/></svg>
								</button>
							</div>
							<div class="relative">
								<input type="text" name="zonas[0][direccion]" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 bg-white pr-10" placeholder="Calle, número, colonia, ciudad..." data-autocomplete />
								<!-- Suggestions -->
								<div class="absolute z-10 mt-1 w-full bg-white border border-gray-200 rounded shadow-lg hidden" data-suggestions></div>
							</div>
							<div class="grid grid-cols-2 gap-4">
								<div class="space-y-2">
									<label class="block text-sm font-medium text-gray-700">Latitud</label>
									<input type="number" step="0.00000001" name="zonas[0][latitud]" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 bg-white" placeholder="19.4326" />
								</div>
								<div class="space-y-2">
									<label class="block text-sm font-medium text-gray-700">Longitud</label>
									<input type="number" step="0.00000001" name="zonas[0][longitud]" class="block w-full px-4 py-3 rounded border border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 bg-white" placeholder="-99.1332" />
								</div>
							</div>
						</div>
					</div>
					<div>
						<button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded bg-purple-50 text-purple-700 hover:bg-purple-100 font-medium" data-add-zona>
							<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
							Agregar zona
						</button>
					</div>
				</section>

				<!-- Paso 6: Imágenes -->
				<section data-wizard-step="6" class="space-y-6 hidden">
					<div class="flex items-start gap-3 p-4 bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg border border-purple-200">
						<svg class="h-5 w-5 text-purple-600 mt-0.5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
							<path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
						</svg>
						<div class="text-sm text-purple-900">
							<p class="font-semibold">Imágenes</p>
							<p class="text-purple-700 mt-1">Arrastra y suelta para subir. Reordena las imágenes; la primera será la portada.</p>
						</div>
					</div>

					<!-- Existing images (edit mode) -->
					<div class="space-y-2 hidden" data-existing-block>
						<div class="text-sm font-semibold text-gray-900">Imágenes actuales (ordenadas)</div>
						<div class="grid grid-cols-3 gap-3" data-existing-imagenes></div>
					</div>

					<!-- Dropzone -->
					<div class="space-y-2">
						<label class="flex items-center gap-2 text-sm font-semibold text-gray-900">
							<svg class="h-5 w-5 text-purple-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
							Subir imágenes
							<div class="group relative inline-block ml-auto">
								<svg class="h-5 w-5 text-gray-400 cursor-help flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
								</svg>
								<div class="hidden group-hover:block absolute right-0 top-6 z-10 w-64 p-3 bg-gray-900 text-white text-xs rounded-lg shadow-lg">
									Puedes subir hasta 5 imágenes (JPG/PNG, máx. 2MB cada una). Arrastra para reordenar; la primera será la portada.
									<div class="absolute -top-1 right-2 w-2 h-2 bg-gray-900 transform rotate-45"></div>
								</div>
							</div>
						</label>
						<div class="relative rounded border-2 border-dashed border-purple-200 hover:border-purple-400 bg-purple-50/30 p-6 text-center cursor-pointer transition" data-dropzone>
							<input type="file" name="imagenes[]" multiple accept="image/*" class="sr-only" data-file-input />
							<div class="flex flex-col items-center justify-center gap-2 text-purple-700">
								<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h10a4 4 0 004-4M7 10l5-5m0 0l5 5m-5-5v12"/></svg>
								<p class="text-sm font-semibold">Haz clic o arrastra imágenes aquí</p>
								<p class="text-xs text-purple-600"><span data-images-limit-help>Máximo 5 imágenes. Formatos: JPG, PNG. 2MB c/u.</span></p>
							</div>
						</div>
					</div>

					<!-- Previews with drag & drop reorder -->
					<div class="grid grid-cols-3 gap-3" data-preview-imagenes></div>
				</section>
			</form>

		<!-- Footer actions -->
		<div class="absolute bottom-0 left-0 right-0 border-t border-gray-200 bg-white px-4 py-3 flex items-center justify-between">
			<button type="button" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100" data-wizard-prev>Atrás</button>
			<button type="button" class="px-4 py-2 rounded-lg text-sm font-semibold bg-gradient-to-r from-purple-600 to-pink-600 text-white hover:opacity-95" data-wizard-next>Siguiente</button>
		</div>
		</div>
	</div>

	@push('scripts')
		@vite(['resources/js/ui-modals.js'])
		@vite(['resources/js/servicios-wizard.js'])
		@vite(['resources/js/servicios-crud.js'])
	@endpush
@endsection
