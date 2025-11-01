@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('hide_nav', true)

@php
	$user = auth()->user();
	$activeRole = session('active_role');
	$roleLabels = [
		'administrador' => 'Administrador',
		'anfitrion' => 'Anfitrión',
		'proveedor' => 'Proveedor',
	];
	$availableRoles = $user
		? $user->roles->pluck('nombre')->map(fn ($role) => \Illuminate\Support\Str::lower($role))->unique()->values()
		: collect();
	$missingRoles = collect(['anfitrion', 'proveedor'])->reject(fn ($role) => $availableRoles->contains($role))->values();
	$hasAnfitrion = $availableRoles->contains('anfitrion');
	$hasProveedor = $availableRoles->contains('proveedor');
	$initials = '';
	if ($user) {
		$parts = preg_split('/\s+/', trim($user->name ?? '')) ?: [];
		$initials = collect($parts)
			->filter()
			->map(fn ($part) => \Illuminate\Support\Str::substr(\Illuminate\Support\Str::upper($part), 0, 1))
			->take(2)
			->implode('');
	}
	$ctaTargetRole = null;
	$ctaAction = null;
	if ($user) {
		if ($hasAnfitrion && $hasProveedor) {
			$ctaAction = 'switch';
			if ($activeRole === 'anfitrion') {
				$ctaTargetRole = 'proveedor';
			} elseif ($activeRole === 'proveedor') {
				$ctaTargetRole = 'anfitrion';
			} else {
				$ctaTargetRole = 'anfitrion';
			}
		} elseif ($missingRoles->count() === 1) {
			$ctaAction = 'activate';
			$ctaTargetRole = $missingRoles->first();
		}
	}
@endphp

@section('content')
<div class="admin-dashboard">
	<aside class="admin-dashboard__sidebar" aria-label="Menú principal del administrador">
		<div class="admin-dashboard__brand">
			<span class="admin-dashboard__brand-icon">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z" fill="currentColor"/>
				</svg>
			</span>
			<div>
				<p class="admin-dashboard__brand-label">Evify Admin</p>
				<p class="admin-dashboard__brand-caption">Panel de control</p>
			</div>
		</div>

		<nav class="admin-dashboard__nav">
			<button type="button" class="admin-dashboard__nav-item is-active" data-section="dashboard" data-toggleable="true">
				<span class="admin-dashboard__nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z" fill="currentColor"/>
					</svg>
				</span>
				<span>Dashboard</span>
			</button>
			<button type="button" class="admin-dashboard__nav-item" data-section="servicios" data-toggleable="true">
				<span class="admin-dashboard__nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M20 6h-2.18c.11-.31.18-.65.18-1a2.996 2.996 0 0 0-5.5-1.65l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zM9 4c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h5.08L7 10.83 8.62 12 11 8.76l1-1.36 1 1.36L15.38 12 17 10.83 14.92 8H20v6z" fill="currentColor"/>
					</svg>
				</span>
				<span>Servicios</span>
			</button>
			<button type="button" class="admin-dashboard__nav-item" data-section="usuarios" data-toggleable="true">
				<span class="admin-dashboard__nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" fill="currentColor"/>
					</svg>
				</span>
				<span>Usuarios</span>
			</button>
			<button type="button" class="admin-dashboard__nav-item" data-section="politicas" data-toggleable="true">
				<span class="admin-dashboard__nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z" fill="currentColor"/>
					</svg>
				</span>
				<span>Políticas</span>
			</button>
			<button type="button" class="admin-dashboard__nav-item" data-section="reportes" data-toggleable="true">
				<span class="admin-dashboard__nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z" fill="currentColor"/>
					</svg>
				</span>
				<span>Reportes</span>
			</button>
			<button type="button" class="admin-dashboard__nav-item" data-section="configuracion" data-toggleable="true">
				<span class="admin-dashboard__nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58c.18-.14.23-.41.12-.61l-1.92-3.32c-.12-.22-.37-.29-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54c-.04-.24-.24-.41-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96c-.22-.08-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.09.63-.09.94s.02.64.07.94l-2.03 1.58c-.18.14-.23.41-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6-1.62 3.6-3.6 3.6z" fill="currentColor"/>
					</svg>
				</span>
				<span>Configuración del sistema</span>
			</button>
		</nav>
	</aside>

	<section class="admin-dashboard__content" aria-live="polite">
		<div class="admin-dashboard__intro-row">
			<div class="admin-dashboard__intro">
				<h1 id="admin-dashboard__page-title">Dashboard</h1>
				<p>Visualiza las métricas principales y mantente al tanto de la actividad más reciente.</p>
			</div>

			<div class="admin-dashboard__control-bar">
				<label class="admin-dashboard__date-picker">
					<span>Fecha</span>
					<input type="date" value="{{ \Carbon\Carbon::now()->format('Y-m-d') }}">
				</label>

				<button type="button" class="admin-dashboard__mode-toggle" aria-label="Cambiar tema">
					<span class="admin-dashboard__mode-icon">🌞</span>
				</button>

				@if (isset($user) && $user)
					<div class="admin-dashboard__profile-menu" data-profile-menu-wrapper>
						<button type="button" class="admin-dashboard__profile-trigger" data-profile-menu-toggle>
							<div class="admin-dashboard__profile-text">
								<span class="admin-dashboard__profile-greeting">Hey, {{ $user->name }}</span>
								@if (isset($activeRole) && isset($roleLabels[$activeRole]))
									<span class="admin-dashboard__profile-role">Modo {{ $roleLabels[$activeRole] }}</span>
								@endif
							</div>
							<span class="admin-dashboard__profile-avatar">{{ $initials ?: 'EV' }}</span>
							<svg class="admin-dashboard__profile-caret" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
								<path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
							</svg>
						</button>

						<div class="admin-dashboard__profile-panel hidden is-closed" data-profile-menu-panel>
							<div class="admin-dashboard__profile-card">
								<p class="admin-dashboard__profile-name">{{ $user->name }}</p>
								<p class="admin-dashboard__profile-email">{{ $user->email }}</p>
								@if ($activeRole && isset($roleLabels[$activeRole]))
									<span class="admin-dashboard__profile-chip">Modo actual: {{ $roleLabels[$activeRole] }}</span>
								@endif
							</div>

							<div class="admin-dashboard__profile-actions">
								@if (isset($ctaAction) && isset($ctaTargetRole) && $ctaAction === 'switch')
									<form method="POST" action="{{ route('role.switch') }}">
										@csrf
										<input type="hidden" name="role" value="{{ $ctaTargetRole }}">
										<button type="submit" class="admin-dashboard__profile-button admin-dashboard__profile-button--primary">
											Cambiar a: {{ $roleLabels[$ctaTargetRole] ?? ucfirst($ctaTargetRole) }}
										</button>
									</form>
								@elseif (isset($ctaAction) && isset($ctaTargetRole) && $ctaAction === 'activate')
									<form method="POST" action="{{ route('role.activate.request') }}">
										@csrf
										<input type="hidden" name="role" value="{{ $ctaTargetRole }}">
										<button type="submit" class="admin-dashboard__profile-button admin-dashboard__profile-button--accent">
											Activar modo: {{ $roleLabels[$ctaTargetRole] ?? ucfirst($ctaTargetRole) }}
										</button>
									</form>
								@endif
							</div>

							<div class="admin-dashboard__profile-links">
								<a href="{{ route('settings.index') }}" class="admin-dashboard__profile-link">Configuración</a>
								<form method="POST" action="{{ route('logout') }}">
									@csrf
									<button type="submit" class="admin-dashboard__profile-link admin-dashboard__profile-link--danger">Cerrar sesión</button>
								</form>
							</div>
						</div>
					</div>
				@else
					<a href="{{ route('login') }}" class="admin-dashboard__login-link">Iniciar sesión</a>
				@endif
			</div>
		</div>

		<div data-section-content="dashboard">
			<div class="admin-dashboard__cards">
			<article class="admin-dashboard__card admin-dashboard__card--metric">
				<div class="admin-dashboard__card-meta">
					<h2>Total Sales</h2>
					<p>Últimas 24 horas</p>
				</div>
				<div class="admin-dashboard__metric-data">
					<div class="admin-dashboard__metric-progress" style="--progress: 81; --progress-color: #6366f1;">
						<span>81%</span>
					</div>
					<div>
						<p class="admin-dashboard__metric-value">$25,024</p>
						<span class="admin-dashboard__metric-caption">Monto consolidado en el último día.</span>
					</div>
				</div>
			</article>

			<article class="admin-dashboard__card admin-dashboard__card--metric">
				<div class="admin-dashboard__card-meta">
					<h2>Total Expenses</h2>
					<p>Últimas 24 horas</p>
				</div>
				<div class="admin-dashboard__metric-data">
					<div class="admin-dashboard__metric-progress" style="--progress: 62; --progress-color: #f97316;">
						<span>62%</span>
					</div>
					<div>
						<p class="admin-dashboard__metric-value">$14,160</p>
						<span class="admin-dashboard__metric-caption">Gastos operativos registrados.</span>
					</div>
				</div>
			</article>

			<article class="admin-dashboard__card admin-dashboard__card--metric">
				<div class="admin-dashboard__card-meta">
					<h2>Total Income</h2>
					<p>Últimas 24 horas</p>
				</div>
				<div class="admin-dashboard__metric-data">
					<div class="admin-dashboard__metric-progress" style="--progress: 44; --progress-color: #34d399;">
						<span>44%</span>
					</div>
					<div>
						<p class="admin-dashboard__metric-value">$10,864</p>
						<span class="admin-dashboard__metric-caption">Ingresos netos estimados.</span>
					</div>
				</div>
			</article>
		</div>

			<div class="admin-dashboard__main">
			<section class="admin-dashboard__panel admin-dashboard__panel--table">
				<header class="admin-dashboard__panel-header">
					<h3>Recent Orders</h3>
					<button type="button" class="admin-dashboard__panel-action">Show all</button>
				</header>
				<div class="admin-dashboard__table-wrapper">
					<table class="admin-dashboard__table" role="table">
						<thead>
							<tr>
								<th scope="col">Product Name</th>
								<th scope="col">Product Number</th>
								<th scope="col">Payment</th>
								<th scope="col">Status</th>
								<th scope="col" class="admin-dashboard__table-action-col">Details</th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td>Foldable Mini Drone</td>
								<td>85631</td>
								<td>Due</td>
								<td><span class="admin-dashboard__status admin-dashboard__status--pending">Pending</span></td>
								<td><button type="button" class="admin-dashboard__link">Details</button></td>
							</tr>
							<tr>
								<td>LARVENDER KF102 Drone</td>
								<td>36378</td>
								<td>Refunded</td>
								<td><span class="admin-dashboard__status admin-dashboard__status--declined">Declined</span></td>
								<td><button type="button" class="admin-dashboard__link">Details</button></td>
							</tr>
							<tr>
								<td>Ruko F11 Pro Drone</td>
								<td>49347</td>
								<td>Due</td>
								<td><span class="admin-dashboard__status admin-dashboard__status--pending">Pending</span></td>
								<td><button type="button" class="admin-dashboard__link">Details</button></td>
							</tr>
							<tr>
								<td>Drone with Camera Drone</td>
								<td>96996</td>
								<td>Paid</td>
								<td><span class="admin-dashboard__status admin-dashboard__status--delivered">Delivered</span></td>
								<td><button type="button" class="admin-dashboard__link">Details</button></td>
							</tr>
							<tr>
								<td>GPS 4k Drone</td>
								<td>22821</td>
								<td>Paid</td>
								<td><span class="admin-dashboard__status admin-dashboard__status--delivered">Delivered</span></td>
								<td><button type="button" class="admin-dashboard__link">Details</button></td>
							</tr>
							<tr>
								<td>DJI Air 2S</td>
								<td>81475</td>
								<td>Due</td>
								<td><span class="admin-dashboard__status admin-dashboard__status--pending">Pending</span></td>
								<td><button type="button" class="admin-dashboard__link">Details</button></td>
							</tr>
							<tr>
								<td>Lozenge Drone</td>
								<td>00482</td>
								<td>Paid</td>
								<td><span class="admin-dashboard__status admin-dashboard__status--delivered">Delivered</span></td>
								<td><button type="button" class="admin-dashboard__link">Details</button></td>
							</tr>
						</tbody>
					</table>
					</div>
				</section>
			
				<aside class="admin-dashboard__aside">
				<section class="admin-dashboard__panel">
					<header class="admin-dashboard__panel-header">
						<h3>Recent Updates</h3>
					</header>
					<ul class="admin-dashboard__updates">
						<li class="admin-dashboard__update">
							<span class="admin-dashboard__update-avatar">MT</span>
							<div>
								<p class="admin-dashboard__update-text"><strong>Mike Tyson</strong> received his order of Night lion tech GPS drone.</p>
								<span class="admin-dashboard__update-time">2 minutes ago</span>
							</div>
						</li>
						<li class="admin-dashboard__update">
							<span class="admin-dashboard__update-avatar">DA</span>
							<div>
								<p class="admin-dashboard__update-text"><strong>Diana Ayi</strong> declined her order of 2 DJI Air 2S.</p>
								<span class="admin-dashboard__update-time">5 minutes ago</span>
							</div>
						</li>
						<li class="admin-dashboard__update">
							<span class="admin-dashboard__update-avatar">MR</span>
							<div>
								<p class="admin-dashboard__update-text"><strong>Mandy Roy</strong> received her order of LARVENDER KF102 Drone.</p>
								<span class="admin-dashboard__update-time">6 minutes ago</span>
							</div>
						</li>
					</ul>
				</section>

				<section class="admin-dashboard__panel">
					<header class="admin-dashboard__panel-header">
						<h3>Sales Analytics</h3>
					</header>
					<ul class="admin-dashboard__analytics">
						<li class="admin-dashboard__analytics-item">
							<div class="admin-dashboard__analytics-icon admin-dashboard__analytics-icon--primary">🛒</div>
							<div class="admin-dashboard__analytics-info">
								<p>Online Orders</p>
								<span class="admin-dashboard__analytics-caption">Last 24 hours</span>
							</div>
							<div class="admin-dashboard__analytics-metric">
								<span class="admin-dashboard__analytics-trend admin-dashboard__analytics-trend--positive">+39%</span>
								<span class="admin-dashboard__analytics-value">3849</span>
							</div>
						</li>
						<li class="admin-dashboard__analytics-item">
							<div class="admin-dashboard__analytics-icon admin-dashboard__analytics-icon--warning">🏬</div>
							<div class="admin-dashboard__analytics-info">
								<p>Offline Orders</p>
								<span class="admin-dashboard__analytics-caption">Last 24 hours</span>
							</div>
							<div class="admin-dashboard__analytics-metric">
								<span class="admin-dashboard__analytics-trend admin-dashboard__analytics-trend--negative">-17%</span>
								<span class="admin-dashboard__analytics-value">1100</span>
							</div>
						</li>
						<li class="admin-dashboard__analytics-item">
							<div class="admin-dashboard__analytics-icon admin-dashboard__analytics-icon--success">✨</div>
							<div class="admin-dashboard__analytics-info">
								<p>New Customer</p>
								<span class="admin-dashboard__analytics-caption">Last 24 hours</span>
							</div>
							<div class="admin-dashboard__analytics-metric">
								<span class="admin-dashboard__analytics-trend admin-dashboard__analytics-trend--positive">+25%</span>
								<span class="admin-dashboard__analytics-value">849</span>
							</div>
						</li>
					</ul>
				</section>

				<section class="admin-dashboard__panel admin-dashboard__panel--dashed">
					<button type="button" class="admin-dashboard__cta">
						<span class="admin-dashboard__cta-icon">➕</span>
						<div>
							<p class="admin-dashboard__cta-title">Add Product</p>
							<span class="admin-dashboard__cta-caption">Crea un nuevo servicio o producto en minutos.</span>
						</div>
					</button>
				</section>
			</aside>
			</div>
		</div>

		<!-- Sección: Servicios (admin) - list, filter, inspect, set to en_revision, delete -->
		<div data-section-content="servicios" class="admin-dashboard__section admin-dashboard__section--hidden">
			<div class="admin-dashboard__panel">
				<header class="admin-dashboard__panel-header">
					<h3>Servicios</h3>
					<div class="admin-dashboard__panel-actions" style="display:flex;gap:0.6rem;align-items:center;flex-wrap:wrap;">
						<input id="servicios-search" type="search" placeholder="Buscar servicios..." style="padding:0.5rem 0.75rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;min-width:220px;">
						<select id="servicios-filtro-estado" style="padding:0.5rem 0.6rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;">
							<option value="">Todos</option>
							<option value="activo">Activo</option>
							<option value="inactivo">Inactivo</option>
							<option value="en_revision">En revisión</option>
						</select>
						<button id="servicios-refresh" class="admin-dashboard__btn-icon" title="Refrescar" type="button">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
								<path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
							</svg>
						</button>
					</div>
				</header>
				<div class="admin-dashboard__table-wrapper" style="margin-top:1rem;">
					<table class="admin-dashboard__table" role="table" aria-describedby="servicios-search">
						<thead>
							<tr>
								<th scope="col">Servicio</th>
								<th scope="col">Categoría</th>
								<th scope="col">Proveedor</th>
								<th scope="col">Estado</th>
								<th scope="col">Precio</th>
								<th scope="col">Calificación</th>
								<th scope="col">Reservas</th>
								<th scope="col" class="admin-dashboard__table-action-col">Acciones</th>
							</tr>
						</thead>
						<tbody id="servicios-table-body">
							<!-- Filas cargadas por AJAX -->
						</tbody>
					</table>
				</div>
				<div id="servicios-pagination" style="margin-top:0.75rem;display:flex;justify-content:flex-end;gap:0.5rem;align-items:center;"></div>
			</div>
		</div>
		
		<!-- Modal lateral para inspección de servicio -->
		<div id="servicio-modal" class="policy-detail-modal" style="display:none;">
			<div class="policy-detail-modal__overlay"></div>
			<div class="policy-detail-modal__panel">
				<button id="servicio-modal-close" type="button" class="policy-detail-modal__close" aria-label="Cerrar">×</button>
				<div id="servicio-modal-body" class="policy-detail-modal__body">
					<!-- contenido de inspección cargado por AJAX -->
				</div>
			</div>
		</div>

		<div data-section-content="usuarios" class="admin-dashboard__section admin-dashboard__section--hidden">
			<div class="admin-dashboard__panel">
				<h2>Usuarios</h2>
				<p>Resumen rápido de usuarios registrados por rol.</p>
				<div class="admin-dashboard__cards" style="margin-top:1rem;">
					@php
						// Ensure period variables exist
						$periodMode = $periodMode ?? 'days';
						$periodLabel = $periodLabel ?? ($periodDays ?? 30);

						$trendHtml = function ($metrics) use ($periodMode, $periodLabel) {
							$dir = $metrics['direction'] ?? 'neutral';
							$percent = $metrics['percent'] ?? 0;

							if ($periodMode === 'month') {
								$label = 'vs mes anterior';
							} elseif ($periodMode === 'year') {
								$label = 'vs año anterior';
							} else {
								$label = "vs últimos {$periodLabel} días";
							}

							if ($dir === 'up') {
								return "<div style='margin-top:0.35rem;color:#16a34a;font-weight:700;'>▲ {$percent}% <span style='font-weight:600;color:#6b7280'>{$label}</span></div>";
							} elseif ($dir === 'down') {
								return "<div style='margin-top:0.35rem;color:#dc2626;font-weight:700;'>▼ {$percent}% <span style='font-weight:600;color:#6b7280'>{$label}</span></div>";
							} else {
								return "<div style='margin-top:0.35rem;color:#6b7280;font-weight:700;'>— 0% <span style='font-weight:600;color:#6b7280'>{$label}</span></div>";
							}
						};
					@endphp

					<article class="admin-dashboard__card admin-dashboard__card--metric">
						<div class="admin-dashboard__card-meta">
							<h2>Total Usuarios</h2>
							<p>Registrados en el sistema</p>
						</div>
						<div class="admin-dashboard__metric-data">
							<div class="admin-dashboard__metric-progress" style="--progress: 70; --progress-color: #6366f1;">
								<span>--</span>
							</div>
							<div>
								<p class="admin-dashboard__metric-value">{{ $usersMetrics['totalAll'] ?? 0 }}</p>
								<span class="admin-dashboard__metric-caption">Usuarios totales</span>
								{!! $trendHtml($usersMetrics) !!}
							</div>
						</div>
					</article>

					<article class="admin-dashboard__card admin-dashboard__card--metric">
						<div class="admin-dashboard__card-meta">
							<h2>Total Anfitriones</h2>
							<p>Usuarios con rol anfitrión</p>
						</div>
						<div class="admin-dashboard__metric-data">
							<div class="admin-dashboard__metric-progress" style="--progress: 50; --progress-color: #f97316;">
								<span>--</span>
							</div>
							<div>
								<p class="admin-dashboard__metric-value">{{ $anfitrionesMetrics['totalAll'] ?? 0 }}</p>
								<span class="admin-dashboard__metric-caption">Anfitriones registrados</span>
								{!! $trendHtml($anfitrionesMetrics) !!}
							</div>
						</div>
					</article>

					<article class="admin-dashboard__card admin-dashboard__card--metric">
						<div class="admin-dashboard__card-meta">
							<h2>Total Proveedores</h2>
							<p>Usuarios con rol proveedor</p>
						</div>
						<div class="admin-dashboard__metric-data">
							<div class="admin-dashboard__metric-progress" style="--progress: 40; --progress-color: #34d399;">
								<span>--</span>
							</div>
							<div>
								<p class="admin-dashboard__metric-value">{{ $proveedoresMetrics['totalAll'] ?? 0 }}</p>
								<span class="admin-dashboard__metric-caption">Proveedores registrados</span>
								{!! $trendHtml($proveedoresMetrics) !!}
							</div>
						</div>
					</article>
				</div>
			</div>

			<!-- Tabla de usuarios con búsqueda, filtros y paginación -->
			<div class="admin-dashboard__panel" style="margin-top:1.5rem;">
				<header class="admin-dashboard__panel-header">
					<h3>Gestión de Usuarios</h3>
					<div class="admin-dashboard__panel-actions" style="display:flex;gap:0.6rem;align-items:center;flex-wrap:wrap;">
						<input id="users-search" type="search" placeholder="Buscar por nombre o email..." style="padding:0.5rem 0.75rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;min-width:240px;">
						<select id="users-filtro-rol" style="padding:0.5rem 0.6rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;">
							<option value="">Todos los roles</option>
							<option value="anfitrion">Anfitrión</option>
							<option value="proveedor">Proveedor</option>
							<option value="administrador">Administrador</option>
						</select>
						<select id="users-filtro-estado" style="padding:0.5rem 0.6rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;">
							<option value="">Todos los estados</option>
							<option value="activo">Activo</option>
							<option value="suspendido">Suspendido</option>
						</select>
						<button id="users-refresh" class="admin-dashboard__btn-icon" title="Refrescar" type="button">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
								<path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
							</svg>
						</button>
					</div>
				</header>
				<div class="admin-dashboard__table-wrapper" style="margin-top:1rem;">
					<table class="admin-dashboard__table" role="table" aria-describedby="users-search">
						<thead>
							<tr>
								<th scope="col">Usuario</th>
								<th scope="col">Email</th>
								<th scope="col">Roles</th>
								<th scope="col">Estado</th>
								<th scope="col">Registro</th>
								<th scope="col" class="admin-dashboard__table-action-col">Acciones</th>
							</tr>
						</thead>
						<tbody id="users-table-body">
							<!-- Filas cargadas por AJAX -->
						</tbody>
					</table>
				</div>
				<div id="users-pagination" style="margin-top:0.75rem;display:flex;justify-content:flex-end;gap:0.5rem;align-items:center;"></div>
			</div>
		</div>

		<!-- Modal lateral para detalles de usuario -->
		<div id="user-detail-modal" class="policy-detail-modal" style="display:none;">
			<div class="policy-detail-modal__overlay"></div>
			<div class="policy-detail-modal__panel">
				<button id="user-detail-modal-close" type="button" class="policy-detail-modal__close" aria-label="Cerrar">×</button>
				<div id="user-detail-modal-body" class="policy-detail-modal__body">
					<!-- contenido cargado por AJAX -->
				</div>
			</div>
		</div>

		<div data-section-content="politicas" class="admin-dashboard__section admin-dashboard__section--hidden">
			<div class="admin-dashboard__panel">
				<h2>Políticas</h2>
				<div class="admin-dashboard__subnav" role="tablist" aria-label="Submenú de Políticas">
					<button type="button" class="admin-dashboard__subnav-item is-active" data-politicas-tab="cancelacion" role="tab" aria-selected="true">Políticas de Cancelación</button>
					<button type="button" class="admin-dashboard__subnav-item" data-politicas-tab="pago" role="tab" aria-selected="false">Políticas de Pago</button>
				</div>
			</div>

			<!-- Panel: Políticas de Cancelación -->
			<div class="admin-dashboard__subpanel" data-politicas-panel="cancelacion">
				<div class="admin-dashboard__panel">
					<header class="admin-dashboard__panel-header">
						<h3>Políticas de Cancelación</h3>
						<div class="admin-dashboard__panel-actions" style="display:flex;gap:0.6rem;align-items:center;flex-wrap:wrap;">
							<input id="pc-search" type="search" placeholder="Buscar políticas..." style="padding:0.5rem 0.75rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;min-width:220px;">
							<select id="pc-filtro-estado" style="padding:0.5rem 0.6rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;">
								<option value="">Todos los estados</option>
								<option value="activo">Activo</option>
								<option value="inactivo">Inactivo</option>
							</select>
							<button id="pc-refresh" class="admin-dashboard__btn-icon" type="button" title="Refrescar" aria-label="Refrescar">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
									<path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
								</svg>
							</button>
							<button id="pc-create" class="admin-dashboard__btn-create" type="button" title="Crear política de cancelación" aria-label="Crear política de cancelación">+</button>
						</div>
					</header>
					<div class="admin-dashboard__table-wrapper" style="margin-top:1rem;">
						<table class="admin-dashboard__table" role="table" aria-describedby="pc-search">
							<thead>
								<tr>
									<th scope="col">Nombre</th>
									<th scope="col">Días anticipación</th>
									<th scope="col">% Reembolso</th>
									<th scope="col">Estado</th>
									<th scope="col">Creado</th>
									<th scope="col" class="admin-dashboard__table-action-col">Acciones</th>
								</tr>
							</thead>
							<tbody id="pc-table-body">
								<!-- Filas cargadas por AJAX -->
							</tbody>
						</table>
					</div>
					<div id="pc-pagination" style="margin-top:0.75rem;display:flex;justify-content:flex-end;gap:0.5rem;align-items:center;"></div>
				</div>

				<!-- Modal lateral para crear/editar política de cancelación -->
				<div id="pc-modal" class="policy-detail-modal" style="display:none;">
					<div class="policy-detail-modal__overlay"></div>
					<div class="policy-detail-modal__panel">
						<button id="pc-modal-close" type="button" class="policy-detail-modal__close">✕</button>
						<div id="pc-modal-body" class="policy-detail-modal__body">
							<!-- contenido cargado por JS -->
						</div>
					</div>
				</div>
			</div>

			<!-- Panel: Políticas de Pago -->
			<div class="admin-dashboard__subpanel admin-dashboard__subpanel--hidden" data-politicas-panel="pago">
				<div class="admin-dashboard__panel">
					<header class="admin-dashboard__panel-header">
						<h3>Políticas de Pago</h3>
						<div class="admin-dashboard__panel-actions" style="display:flex;gap:0.6rem;align-items:center;flex-wrap:wrap;">
							<input id="pp-search" type="search" placeholder="Buscar políticas..." style="padding:0.5rem 0.75rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;min-width:220px;">
							<select id="pp-filtro-estado" style="padding:0.5rem 0.6rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;">
								<option value="">Todos los estados</option>
								<option value="activo">Activo</option>
								<option value="inactivo">Inactivo</option>
							</select>
							<button id="pp-refresh" class="admin-dashboard__btn-icon" type="button" title="Refrescar" aria-label="Refrescar">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
									<path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
								</svg>
							</button>
							<button id="pp-create" class="admin-dashboard__btn-create" type="button" title="Crear política de pago" aria-label="Crear política de pago">+</button>
						</div>
					</header>
					<div class="admin-dashboard__table-wrapper" style="margin-top:1rem;">
						<table class="admin-dashboard__table" role="table" aria-describedby="pp-search">
							<thead>
								<tr>
									<th scope="col">Nombre</th>
									<th scope="col">Descripción</th>
									<th scope="col">Estado</th>
									<th scope="col">Creado</th>
									<th scope="col" class="admin-dashboard__table-action-col">Acciones</th>
								</tr>
							</thead>
							<tbody id="pp-table-body">
								<!-- Filas cargadas por AJAX -->
							</tbody>
						</table>
					</div>
					<div id="pp-pagination" style="margin-top:0.75rem;display:flex;justify-content:flex-end;gap:0.5rem;align-items:center;"></div>
				</div>

				<!-- Modal lateral para crear/editar política de pago -->
				<div id="pp-modal" class="policy-detail-modal" style="display:none;">
					<div class="policy-detail-modal__overlay"></div>
					<div class="policy-detail-modal__panel">
						<button id="pp-modal-close" type="button" class="policy-detail-modal__close">✕</button>
						<div id="pp-modal-body" class="policy-detail-modal__body">
							<!-- contenido cargado por JS -->
						</div>
					</div>
				</div>
			</div>
		</div>

		<div data-section-content="reportes" class="admin-dashboard__section admin-dashboard__section--hidden">
			<div class="admin-dashboard__panel">
				<h2>Reportes</h2>
			</div>
		</div>

		<div data-section-content="configuracion" class="admin-dashboard__section admin-dashboard__section--hidden">
			<div class="admin-dashboard__panel">
				<h2>Configuración del sistema</h2>
				<div class="admin-dashboard__subnav" role="tablist" aria-label="Submenú de Configuración">
					<button type="button" class="admin-dashboard__subnav-item is-active" data-config-tab="idiomas" role="tab" aria-selected="true">
						Idiomas
					</button>
					<button type="button" class="admin-dashboard__subnav-item" data-config-tab="caracteristicas" role="tab" aria-selected="false">
						Características
					</button>
					<button type="button" class="admin-dashboard__subnav-item" data-config-tab="categorias" role="tab" aria-selected="false">
						Categorías
					</button>
				</div>
			</div>

			<!-- Panel: Idiomas -->
			<div data-config-panel="idiomas" class="admin-dashboard__subpanel">
				<div class="admin-dashboard__panel">
					<header class="admin-dashboard__panel-header">
						<h3>Idiomas</h3>
						<div class="admin-dashboard__panel-actions" style="display:flex;gap:0.6rem;align-items:center;flex-wrap:wrap;">
							<input type="text" id="idiomas-search" placeholder="Buscar idioma..." style="padding:0.5rem 0.75rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;min-width:220px;" />
							<button id="idiomas-refresh" class="admin-dashboard__btn-icon" title="Refrescar">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
									<path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
								</svg>
							</button>
							<button id="idiomas-create" class="admin-dashboard__btn-create" title="Crear idioma">+</button>
						</div>
					</header>

					<table class="admin-dashboard__table">
						<thead>
							<tr>
								<th>Nombre</th>
								<th>Creado</th>
								<th style="text-align:right">Acciones</th>
							</tr>
						</thead>
						<tbody id="idiomas-table-body">
							<tr><td colspan="3">Cargando...</td></tr>
						</tbody>
					</table>

					<div id="idiomas-pagination" style="display:flex;justify-content:space-between;align-items:center;margin-top:1.5rem;"></div>
				</div>
			</div>

			<!-- Modal lateral para idiomas -->
			<div id="idiomas-modal" class="policy-detail-modal">
					<div class="policy-detail-modal__overlay"></div>
					<div class="policy-detail-modal__panel">
						<button id="idiomas-modal-close" class="policy-detail-modal__close" aria-label="Cerrar">×</button>
						<div id="idiomas-modal-body" class="policy-detail-modal__body"></div>
					</div>
				</div>

			<!-- Panel: Características -->
			<div data-config-panel="caracteristicas" class="admin-dashboard__subpanel admin-dashboard__subpanel--hidden">
				<div class="admin-dashboard__panel">
					<header class="admin-dashboard__panel-header">
						<h3>Características</h3>
						<div class="admin-dashboard__panel-actions" style="display:flex;gap:0.6rem;align-items:center;flex-wrap:wrap;">
							<input type="text" id="caracteristicas-search" placeholder="Buscar característica..." style="padding:0.5rem 0.75rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;min-width:220px;" />
							<button id="caracteristicas-refresh" class="admin-dashboard__btn-icon" title="Refrescar">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
									<path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
								</svg>
							</button>
							<button id="caracteristicas-create" class="admin-dashboard__btn-create" title="Crear característica">+</button>
						</div>
					</header>

					<table class="admin-dashboard__table">
						<thead>
							<tr>
								<th>Nombre</th>
								<th>Creado</th>
								<th style="text-align:right">Acciones</th>
							</tr>
						</thead>
						<tbody id="caracteristicas-table-body">
							<tr><td colspan="3">Cargando...</td></tr>
						</tbody>
					</table>

					<div id="caracteristicas-pagination" style="display:flex;justify-content:space-between;align-items:center;margin-top:1.5rem;"></div>
				</div>
			</div>

			<!-- Modal lateral para características -->
			<div id="caracteristicas-modal" class="policy-detail-modal">
				<div class="policy-detail-modal__overlay"></div>
				<div class="policy-detail-modal__panel">
					<button id="caracteristicas-modal-close" class="policy-detail-modal__close" aria-label="Cerrar">×</button>
					<div id="caracteristicas-modal-body" class="policy-detail-modal__body"></div>
				</div>
			</div>

			<!-- Panel: Categorías -->
			<div data-config-panel="categorias" class="admin-dashboard__subpanel admin-dashboard__subpanel--hidden">
				<div class="admin-dashboard__panel">
					<header class="admin-dashboard__panel-header">
						<h3>Categorías</h3>
						<div class="admin-dashboard__panel-actions" style="display:flex;gap:0.6rem;align-items:center;flex-wrap:wrap;">
							<input type="text" id="categorias-search" placeholder="Buscar categoría..." style="padding:0.5rem 0.75rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.6rem;min-width:220px;" />
							<button id="categorias-refresh" class="admin-dashboard__btn-icon" title="Refrescar">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
									<path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
								</svg>
							</button>
							<button id="categorias-create" class="admin-dashboard__btn-create" title="Crear categoría">+</button>
						</div>
					</header>

					<table class="admin-dashboard__table">
						<thead>
							<tr>
								<th>Nombre</th>
								<th>Descripción</th>
								<th>Creado</th>
								<th style="text-align:right">Acciones</th>
							</tr>
						</thead>
						<tbody id="categorias-table-body">
							<tr><td colspan="4">Cargando...</td></tr>
						</tbody>
					</table>

					<div id="categorias-pagination" style="display:flex;justify-content:space-between;align-items:center;margin-top:1.5rem;"></div>
				</div>
			</div>

			<!-- Modal lateral para categorías -->
			<div id="categorias-modal" class="policy-detail-modal">
				<div class="policy-detail-modal__overlay"></div>
				<div class="policy-detail-modal__panel">
					<button id="categorias-modal-close" class="policy-detail-modal__close" aria-label="Cerrar">×</button>
					<div id="categorias-modal-body" class="policy-detail-modal__body"></div>
				</div>
			</div>

		</div>

	</section>
	</div>
@endsection

<!-- Global feedback modal (alert/confirm) -->
<div id="app-feedback-modal" class="app-feedback-modal" style="display:none;">
    <div class="app-feedback-modal__overlay"></div>
    <div class="app-feedback-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="app-feedback-title">
        <div class="app-feedback-modal__panel">
            <div id="app-feedback-icon-wrapper" class="app-feedback-modal__icon-wrapper"></div>
            <div class="app-feedback-modal__content">
                <h3 id="app-feedback-title" class="app-feedback-modal__title"></h3>
                <p id="app-feedback-message" class="app-feedback-modal__message"></p>
            </div>
            <div class="app-feedback-modal__actions">
                <button id="app-feedback-cancel" type="button" class="app-feedback-modal__btn app-feedback-modal__btn--secondary" style="display:none;">Cancelar</button>
                <button id="app-feedback-ok" type="button" class="app-feedback-modal__btn app-feedback-modal__btn--primary">Aceptar</button>
            </div>
        </div>
    </div>
  </div>@push('styles')
<style>
	body {
		background: linear-gradient(180deg, #f6f7fb 0%, #eef1fb 100%);
		margin: 0;
		padding: 0;
	}

	main {
		max-width: 100% !important;
		margin-left: 0 !important;
		margin-right: 0 !important;
		padding-left: 0 !important;
		padding-right: 0 !important;
		padding-top: 0 !important;
		padding-bottom: 0 !important;
	}

	.admin-dashboard {
		display: grid;
		grid-template-columns: 16rem minmax(0, 1fr);
		gap: 2.5rem;
		width: 100vw;
		margin-left: calc((100% - 100vw) / 2);
		background: linear-gradient(180deg, #f6f7fb 0%, #eef1fb 100%);
		min-height: 100vh;
		padding: 2.75rem clamp(1.5rem, 4vw, 3.5rem);
		box-sizing: border-box;
	}

	.admin-dashboard__sidebar {
		display: flex;
		flex-direction: column;
		gap: 2.25rem;
		background: rgba(255, 255, 255, 0.92);
		border-radius: 2rem;
		padding: 2.25rem 1.85rem;
		border: 1px solid rgba(148, 163, 184, 0.18);
		box-shadow: 0 24px 54px -36px rgba(15, 23, 42, 0.55);
		position: sticky;
		top: 2.5rem;
		align-self: start;
		min-height: calc(100vh - 7rem);
		box-sizing: border-box;
	}

	.admin-dashboard__brand {
		display: flex;
		align-items: center;
		gap: 0.9rem;
	}

	.admin-dashboard__brand-icon {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		width: 2.65rem;
		height: 2.65rem;
		border-radius: 0.9rem;
		background: linear-gradient(135deg, #4f46e5 0%, #6366f1 45%, #818cf8 100%);
		font-size: 1.3rem;
		color: #fff;
	}

	.admin-dashboard__brand-label {
		font-weight: 700;
		font-size: 1rem;
		color: #1e293b;
	}

	.admin-dashboard__brand-caption {
		font-size: 0.72rem;
		color: rgba(30, 41, 59, 0.6);
		letter-spacing: 0.12em;
		text-transform: uppercase;
	}

	.admin-dashboard__nav {
		display: flex;
		flex-direction: column;
		gap: 0.65rem;
	}

	.admin-dashboard__nav-item {
		display: flex;
		align-items: center;
		gap: 0.75rem;
		width: 100%;
		border-radius: 1.1rem;
		padding: 0.9rem 1rem;
		font-size: 0.95rem;
		font-weight: 600;
		color: rgba(15, 23, 42, 0.65);
		background: rgba(148, 163, 184, 0.08);
		border: 1px solid transparent;
		transition: background 0.18s ease, color 0.18s ease, transform 0.2s ease, box-shadow 0.2s ease;
		position: relative;
	}

	.admin-dashboard__nav-item:hover,
	.admin-dashboard__nav-item:focus-visible {
		background: rgba(99, 102, 241, 0.16);
		color: #4338ca;
		box-shadow: inset 0 0 0 1px rgba(99, 102, 241, 0.3);
		outline: none;
	}

	.admin-dashboard__nav-item.is-active {
		background: #ffffff;
		color: #312e81;
		box-shadow: 0 18px 36px -30px rgba(79, 70, 229, 0.75);
		border-left: 4px solid #6366f1;
		transform: translateX(8px);
	}

	.admin-dashboard__nav-icon {
		font-size: 1.1rem;
	}

	.admin-dashboard__nav-badge {
		margin-left: auto;
		padding: 0.15rem 0.55rem;
		border-radius: 999px;
		background: #f87171;
		color: #fff;
		font-size: 0.7rem;
		font-weight: 700;
	}

	.admin-dashboard__sidebar-footer {
		display: flex;
		flex-direction: column;
		gap: 0.6rem;
		margin-top: auto;
	}

	.admin-dashboard__nav-item--action {
		background: rgba(129, 140, 248, 0.1);
		color: #4f46e5;
	}

	.admin-dashboard__nav-item--action:hover,
	.admin-dashboard__nav-item--action:focus-visible {
		background: rgba(129, 140, 248, 0.2);
	}

	.admin-dashboard__logout {
		display: flex;
		align-items: center;
		gap: 0.75rem;
		padding: 0.85rem 1rem;
		border-radius: 1.1rem;
		font-size: 0.95rem;
		font-weight: 600;
		color: #ef4444;
		background: rgba(248, 113, 113, 0.12);
		border: 1px solid transparent;
		transition: background 0.18s ease, color 0.18s ease;
	}

	.admin-dashboard__logout:hover,
	.admin-dashboard__logout:focus-visible {
		background: rgba(248, 113, 113, 0.22);
		outline: none;
	}

	.admin-dashboard__content {
		display: flex;
		flex-direction: column;
		gap: 2.25rem;
		background: transparent;
		border-radius: 0;
		padding: 0;
		border: none;
		box-shadow: none;
	}

	.admin-dashboard__intro-row {
		display: flex;
		align-items: flex-start;
		justify-content: space-between;
		gap: 1.5rem;
	}

	.admin-dashboard__intro h1 {
		font-size: 2.1rem;
		font-weight: 700;
		color: #1f2937;
		margin-bottom: 0.4rem;
	}

	.admin-dashboard__intro p {
		font-size: 0.95rem;
		color: rgba(31, 41, 55, 0.62);
	}

	.admin-dashboard__control-bar {
		display: flex;
		align-items: center;
		gap: 1rem;
	}

	.admin-dashboard__date-picker {
		display: flex;
		flex-direction: column;
		gap: 0.35rem;
		font-size: 0.75rem;
		font-weight: 600;
		color: rgba(31, 41, 55, 0.6);
	}

	.admin-dashboard__date-picker input {
		appearance: none;
		border: 1px solid rgba(148, 163, 184, 0.35);
		border-radius: 0.9rem;
		padding: 0.45rem 0.9rem;
		font-size: 0.85rem;
		color: #1f2937;
		background: #fff;
		box-shadow: 0 8px 18px -12px rgba(15, 23, 42, 0.35);
		min-width: 9.5rem;
	}

	.admin-dashboard__date-picker input:focus-visible {
		outline: none;
		border-color: #6366f1;
		box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
	}

	.admin-dashboard__mode-toggle {
		border: none;
		background: rgba(148, 163, 184, 0.18);
		border-radius: 999px;
		width: 2.75rem;
		height: 2.75rem;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		font-size: 1.2rem;
		cursor: pointer;
		transition: background 0.18s ease, transform 0.18s ease;
	}

	.admin-dashboard__mode-toggle:hover,
	.admin-dashboard__mode-toggle:focus-visible {
		background: rgba(99, 102, 241, 0.2);
		transform: translateY(-2px);
		outline: none;
	}

	.admin-dashboard__mode-icon {
		pointer-events: none;
	}

	.admin-dashboard__login-link {
		display: inline-flex;
		align-items: center;
		gap: 0.5rem;
		padding: 0.6rem 1rem;
		border-radius: 999px;
		background: rgba(99, 102, 241, 0.12);
		color: #4338ca;
		font-weight: 600;
		font-size: 0.85rem;
		transition: background 0.18s ease, transform 0.18s ease;
	}

	.admin-dashboard__login-link:hover,
	.admin-dashboard__login-link:focus-visible {
		background: rgba(99, 102, 241, 0.22);
		transform: translateY(-1px);
		text-decoration: none;
		outline: none;
	}

	.admin-dashboard__profile-menu {
		position: relative;
	}

	.admin-dashboard__profile-trigger {
		display: inline-flex;
		align-items: center;
		gap: 0.9rem;
		padding: 0.7rem 1.05rem;
		border-radius: 999px;
		border: 1px solid rgba(148, 163, 184, 0.28);
		background: rgba(255, 255, 255, 0.92);
		box-shadow: 0 16px 32px -30px rgba(15, 23, 42, 0.5);
		cursor: pointer;
		transition: box-shadow 0.18s ease, transform 0.18s ease;
	}

	.admin-dashboard__profile-trigger:hover,
	.admin-dashboard__profile-trigger:focus-visible {
		transform: translateY(-2px);
		outline: none;
		box-shadow: 0 20px 42px -28px rgba(79, 70, 229, 0.45);
	}

	.admin-dashboard__profile-text {
		display: flex;
		flex-direction: column;
		align-items: flex-start;
	}

	.admin-dashboard__profile-greeting {
		font-size: 0.92rem;
		font-weight: 600;
		color: #1f2937;
	}

	.admin-dashboard__profile-role {
		font-size: 0.72rem;
		font-weight: 500;
		color: rgba(31, 41, 55, 0.55);
	}

	.admin-dashboard__profile-avatar {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		width: 2.4rem;
		height: 2.4rem;
		border-radius: 50%;
		background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
		color: #fff;
		font-weight: 700;
		font-size: 0.95rem;
	}

	.admin-dashboard__profile-caret {
		width: 1rem;
		height: 1rem;
		color: rgba(31, 41, 55, 0.45);
	}

	.admin-dashboard__profile-panel {
		position: absolute;
		right: 0;
		margin-top: 0.75rem;
		width: 17rem;
		border-radius: 1.5rem;
		border: 1px solid rgba(226, 232, 240, 0.85);
		background: #ffffff;
		box-shadow: 0 24px 60px -32px rgba(15, 23, 42, 0.55);
		padding: 1.25rem;
		display: flex;
		flex-direction: column;
		gap: 1.1rem;
		z-index: 40;
	}

	.admin-dashboard__profile-card {
		display: flex;
		flex-direction: column;
		gap: 0.25rem;
	}

	.admin-dashboard__profile-name {
		font-size: 0.95rem;
		font-weight: 700;
		color: #1f2937;
	}

	.admin-dashboard__profile-email {
		font-size: 0.78rem;
		color: rgba(31, 41, 55, 0.55);
	}

	.admin-dashboard__profile-chip {
		display: inline-flex;
		align-items: center;
		gap: 0.45rem;
		margin-top: 0.75rem;
		padding: 0.4rem 0.75rem;
		border-radius: 999px;
		background: rgba(99, 102, 241, 0.12);
		color: #4338ca;
		font-size: 0.7rem;
		font-weight: 600;
		text-transform: uppercase;
		letter-spacing: 0.08em;
	}

	.admin-dashboard__profile-actions,
	.admin-dashboard__profile-links {
		display: flex;
		flex-direction: column;
		gap: 0.5rem;
	}

	.admin-dashboard__profile-button {
		width: 100%;
		border-radius: 0.85rem;
		padding: 0.65rem 0.9rem;
		font-size: 0.8rem;
		font-weight: 600;
		border: none;
		cursor: pointer;
		transition: transform 0.18s ease, box-shadow 0.18s ease;
	}

	.admin-dashboard__profile-button--primary {
		background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
		color: #fff;
	}

	.admin-dashboard__profile-button--primary:hover,
	.admin-dashboard__profile-button--primary:focus-visible {
		transform: translateY(-1px);
		box-shadow: 0 12px 24px -18px rgba(79, 70, 229, 0.8);
		outline: none;
	}

	.admin-dashboard__profile-button--accent {
		background: linear-gradient(135deg, #f97316 0%, #fb923c 100%);
		color: #fff;
	}

	.admin-dashboard__profile-button--accent:hover,
	.admin-dashboard__profile-button--accent:focus-visible {
		transform: translateY(-1px);
		box-shadow: 0 12px 24px -18px rgba(249, 115, 22, 0.6);
		outline: none;
	}

	.admin-dashboard__profile-link {
		display: flex;
		align-items: center;
		justify-content: space-between;
		border-radius: 0.85rem;
		padding: 0.55rem 0.75rem;
		font-size: 0.8rem;
		font-weight: 600;
		color: #4338ca;
		background: rgba(99, 102, 241, 0.08);
		border: none;
		transition: background 0.18s ease;
		width: 100%;
		cursor: pointer;
	}

	.admin-dashboard__profile-link:hover,
	.admin-dashboard__profile-link:focus-visible {
		background: rgba(99, 102, 241, 0.18);
		text-decoration: none;
		outline: none;
	}

	.admin-dashboard__profile-link--danger {
		justify-content: center;
		background: rgba(248, 113, 113, 0.12);
		color: #dc2626;
	}

	.admin-dashboard__profile-link--danger:hover,
	.admin-dashboard__profile-link--danger:focus-visible {
		background: rgba(248, 113, 113, 0.2);
	}

	.admin-dashboard__cards {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
		gap: 1.75rem;
	}

	.admin-dashboard__card {
		background: #ffffff;
		border-radius: 1.6rem;
		padding: 1.75rem;
		box-shadow: 0 22px 46px -38px rgba(15, 23, 42, 0.65);
		border: 1px solid rgba(148, 163, 184, 0.22);
		display: flex;
		flex-direction: column;
		gap: 1.35rem;
	}

	.admin-dashboard__card-meta h2 {
		font-size: 1rem;
		font-weight: 700;
		color: #1f2937;
	}

	.admin-dashboard__card-meta p {
		font-size: 0.78rem;
		color: rgba(31, 41, 55, 0.55);
		text-transform: uppercase;
		letter-spacing: 0.15em;
	}

	.admin-dashboard__metric-data {
		display: flex;
		align-items: center;
		gap: 1.25rem;
	}

	.admin-dashboard__metric-progress {
		width: 3.9rem;
		height: 3.9rem;
		border-radius: 50%;
		background: conic-gradient(var(--progress-color, #6366f1) calc(var(--progress, 0) * 3.6deg), rgba(148, 163, 184, 0.25) 0);
		display: flex;
		align-items: center;
		justify-content: center;
		position: relative;
		font-weight: 700;
		font-size: 0.85rem;
		color: var(--progress-color, #6366f1);
	}

	.admin-dashboard__metric-progress::after {
		content: '';
		position: absolute;
		inset: 0.55rem;
		border-radius: 50%;
		background: #fff;
	}

	.admin-dashboard__metric-progress span {
		position: relative;
		z-index: 1;
	}

	.admin-dashboard__metric-value {
		font-size: 1.6rem;
		font-weight: 700;
		color: #1f2937;
	}

	.admin-dashboard__metric-caption {
		font-size: 0.8rem;
		color: rgba(31, 41, 55, 0.55);
	}

	.admin-dashboard__main {
		display: grid;
		grid-template-columns: minmax(0, 1fr) 21rem;
		gap: 1.75rem;
		align-items: start;
	}

	.admin-dashboard__panel {
		background: #ffffff;
		border-radius: 1.75rem;
		padding: 1.85rem;
		box-shadow: 0 22px 46px -36px rgba(15, 23, 42, 0.58);
		border: 1px solid rgba(226, 232, 240, 0.8);
		display: flex;
		flex-direction: column;
		gap: 1.5rem;
	}

	.admin-dashboard__panel--table {
		padding: 2rem;
	}

	.admin-dashboard__panel--dashed {
		padding: 0;
	}

	.admin-dashboard__panel-header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 1rem;
	}

	.admin-dashboard__panel-header h3 {
		font-size: 1.05rem;
		font-weight: 700;
		color: #1f2937;
	}

	.admin-dashboard__panel-action {
		border: none;
		background: transparent;
		color: #6366f1;
		font-size: 0.85rem;
		font-weight: 600;
		cursor: pointer;
	}

	.admin-dashboard__panel-action:hover,
	.admin-dashboard__panel-action:focus-visible {
		text-decoration: underline;
		outline: none;
	}

	.admin-dashboard__table-wrapper {
		overflow-x: auto;
	}

	.admin-dashboard__table {
		width: 100%;
		border-collapse: collapse;
		font-size: 0.85rem;
		color: #1f2937;
		min-width: 640px;
	}

	.admin-dashboard__table thead th {
		text-align: left;
		padding: 0.75rem 1rem;
		font-size: 0.78rem;
		text-transform: uppercase;
		letter-spacing: 0.12em;
		color: rgba(31, 41, 55, 0.55);
		border-bottom: 1px solid rgba(148, 163, 184, 0.25);
	}

	.admin-dashboard__table tbody td {
		padding: 0.95rem 1rem;
		border-bottom: 1px solid rgba(148, 163, 184, 0.14);
	}

	.admin-dashboard__table tbody tr:last-child td {
		border-bottom: none;
	}

	.admin-dashboard__table-action-col {
		text-align: right;
	}

	.admin-dashboard__link {
		border: none;
		background: transparent;
		color: #6366f1;
		font-weight: 600;
		cursor: pointer;
	}

	.admin-dashboard__link:hover,
	.admin-dashboard__link:focus-visible {
		text-decoration: underline;
		outline: none;
	}

	.admin-dashboard__status {
		border-radius: 999px;
		padding: 0.25rem 0.75rem;
		font-size: 0.75rem;
		font-weight: 700;
		display: inline-flex;
		align-items: center;
		justify-content: center;
	}

	.admin-dashboard__status--pending {
		background: rgba(250, 204, 21, 0.2);
		color: #b45309;
	}

	.admin-dashboard__status--declined {
		background: rgba(248, 113, 113, 0.2);
		color: #b91c1c;
	}

	.admin-dashboard__status--delivered {
		background: rgba(74, 222, 128, 0.2);
		color: #15803d;
	}

	.admin-dashboard__aside {
		display: flex;
		flex-direction: column;
		gap: 1.5rem;
	}

	.admin-dashboard__updates {
		display: flex;
		flex-direction: column;
		gap: 1rem;
	}

	.admin-dashboard__update {
		display: flex;
		gap: 1rem;
		align-items: flex-start;
	}

	.admin-dashboard__update-avatar {
		width: 2.75rem;
		height: 2.75rem;
		border-radius: 50%;
		background: rgba(99, 102, 241, 0.18);
		color: #4338ca;
		font-weight: 700;
		display: inline-flex;
		align-items: center;
		justify-content: center;
	}

	.admin-dashboard__update-text {
		font-size: 0.85rem;
		color: #1f2937;
	}

	.admin-dashboard__update-time {
		font-size: 0.75rem;
		color: rgba(31, 41, 55, 0.5);
	}

	.admin-dashboard__analytics {
		display: flex;
		flex-direction: column;
		gap: 1.1rem;
	}

	.admin-dashboard__analytics-item {
		display: flex;
		align-items: center;
		gap: 1rem;
		padding: 0.5rem 0;
		border-bottom: 1px dashed rgba(148, 163, 184, 0.25);
	}

	.admin-dashboard__analytics-item:last-child {
		border-bottom: none;
	}

	.admin-dashboard__analytics-icon {
		width: 2.75rem;
		height: 2.75rem;
		border-radius: 0.95rem;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		font-size: 1.4rem;
	}

	.admin-dashboard__analytics-icon--primary {
		background: rgba(59, 130, 246, 0.12);
		color: #2563eb;
	}

	.admin-dashboard__analytics-icon--warning {
		background: rgba(249, 115, 22, 0.12);
		color: #ea580c;
	}

	.admin-dashboard__analytics-icon--success {
		background: rgba(16, 185, 129, 0.12);
		color: #059669;
	}

	.admin-dashboard__analytics-info p {
		font-size: 0.9rem;
		font-weight: 600;
		color: #1f2937;
	}

	.admin-dashboard__analytics-caption {
		font-size: 0.75rem;
		color: rgba(31, 41, 55, 0.5);
	}

	.admin-dashboard__analytics-metric {
		margin-left: auto;
		text-align: right;
		display: flex;
		flex-direction: column;
		gap: 0.25rem;
	}

	.admin-dashboard__analytics-trend {
		font-size: 0.75rem;
		font-weight: 700;
	}

	.admin-dashboard__analytics-trend--positive {
		color: #16a34a;
	}

	.admin-dashboard__analytics-trend--negative {
		color: #dc2626;
	}

	.admin-dashboard__analytics-value {
		font-size: 0.95rem;
		font-weight: 700;
		color: #1f2937;
	}

	.admin-dashboard__panel--dashed .admin-dashboard__cta {
		width: 100%;
		border: 2px dashed rgba(99, 102, 241, 0.3);
		border-radius: 1.5rem;
		padding: 1.4rem 1.6rem;
		background: rgba(99, 102, 241, 0.08);
		display: flex;
		align-items: center;
		gap: 1rem;
		color: #4f46e5;
		font-weight: 600;
		cursor: pointer;
		transition: background 0.18s ease, border-color 0.18s ease;
	}

	.admin-dashboard__panel--dashed .admin-dashboard__cta:hover,
	.admin-dashboard__panel--dashed .admin-dashboard__cta:focus-visible {
		background: rgba(99, 102, 241, 0.15);
		border-color: rgba(99, 102, 241, 0.45);
		outline: none;
	}

	.admin-dashboard__cta-icon {
		font-size: 1.3rem;
		width: 2.8rem;
		height: 2.8rem;
		border-radius: 1rem;
		background: rgba(99, 102, 241, 0.18);
		display: inline-flex;
		align-items: center;
		justify-content: center;
	}

	.admin-dashboard__cta-title {
		font-size: 0.95rem;
		font-weight: 700;
	}

	.admin-dashboard__cta-caption {
		font-size: 0.75rem;
		color: rgba(79, 70, 229, 0.75);
	}

	@media (max-width: 1280px) {
		.admin-dashboard {
			grid-template-columns: minmax(0, 1fr);
			padding: 2.5rem clamp(1.5rem, 6vw, 3rem);
		}

		.admin-dashboard__sidebar {
			position: static;
			min-height: auto;
		}
	}

	@media (max-width: 1024px) {
		.admin-dashboard__main {
			grid-template-columns: minmax(0, 1fr);
		}

		.admin-dashboard__aside {
			flex-direction: row;
			flex-wrap: wrap;
			gap: 1.5rem;
		}

		.admin-dashboard__aside > .admin-dashboard__panel,
		.admin-dashboard__aside > .admin-dashboard__panel--dashed {
			flex: 1 1 300px;
		}
	}

	@media (max-width: 900px) {
		.admin-dashboard__intro-row {
			flex-direction: column;
			align-items: flex-start;
			gap: 1.25rem;
		}

		.admin-dashboard__control-bar {
			width: 100%;
			justify-content: space-between;
		}
	}

	@media (max-width: 768px) {
		.admin-dashboard {
			padding: 2.25rem 1.5rem;
			gap: 2rem;
		}

		.admin-dashboard__control-bar {
			flex-wrap: wrap;
			gap: 0.75rem;
			justify-content: flex-start;
		}

		.admin-dashboard__date-picker {
			width: 100%;
		}

		.admin-dashboard__profile-menu {
			width: 100%;
		}

		.admin-dashboard__profile-trigger {
			width: 100%;
			justify-content: space-between;
		}
	}

	@media (max-width: 640px) {
		.admin-dashboard__cards {
			grid-template-columns: 1fr;
		}

		.admin-dashboard__aside {
			flex-direction: column;
		}

		.admin-dashboard__nav {
			flex-direction: row;
			flex-wrap: wrap;
			gap: 0.5rem;
		}

		.admin-dashboard__nav-item,
		.admin-dashboard__nav-item--action,
		.admin-dashboard__logout {
			flex: 1 1 calc(50% - 0.5rem);
		}
	}

	@media (max-width: 480px) {
		.admin-dashboard__nav,
		.admin-dashboard__sidebar-footer {
			flex-direction: column;
		}

		.admin-dashboard__nav-item,
		.admin-dashboard__nav-item--action,
		.admin-dashboard__logout {
			flex: 1 1 auto;
		}

		.admin-dashboard__date-picker input {
			width: 100%;
		}

		.admin-dashboard__profile-trigger {
			flex-wrap: wrap;
			gap: 0.6rem;
		}

		.admin-dashboard__profile-caret {
			margin-left: auto;
		}

		.admin-dashboard__table {
			min-width: 540px;
		}
	}

	/* Section visibility helpers for SPA-like menu switching */
	.admin-dashboard__section {
		display: block;
		margin-top: 1.25rem;
	}

	.admin-dashboard__section--hidden {
		display: none !important;
	}

	/* User detail modal (side panel) */
	.user-detail-modal {
		position: fixed;
		inset: 0;
		z-index: 100;
		display: flex;
		align-items: stretch;
		justify-content: flex-end;
	}

	.user-detail-modal__overlay {
		position: absolute;
		inset: 0;
		background: rgba(15, 23, 42, 0.6);
		backdrop-filter: blur(4px);
		cursor: pointer;
	}

	.user-detail-modal__panel {
		position: relative;
		width: 100%;
		max-width: 480px;
		background: #ffffff;
		box-shadow: -12px 0 48px -24px rgba(15, 23, 42, 0.55);
		overflow-y: auto;
		animation: slideInRight 0.3s ease-out;
	}

	@keyframes slideInRight {
		from {
			transform: translateX(100%);
			opacity: 0;
		}
		to {
			transform: translateX(0);
			opacity: 1;
		}
	}

	.user-detail-modal__close {
		position: absolute;
		top: 1.5rem;
		right: 1.5rem;
		width: 2.5rem;
		height: 2.5rem;
		border: none;
		background: rgba(148, 163, 184, 0.12);
		border-radius: 50%;
		font-size: 1.25rem;
		color: #475569;
		cursor: pointer;
		transition: background 0.2s ease, transform 0.2s ease;
		z-index: 10;
	}

	.user-detail-modal__close:hover {
		background: rgba(239, 68, 68, 0.15);
		color: #dc2626;
		transform: rotate(90deg);
	}

	.user-detail-modal__body {
		padding: 2.5rem 2rem;
	}

	.user-detail-modal__avatar {
		width: 5rem;
		height: 5rem;
		border-radius: 50%;
		background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
		color: #fff;
		font-weight: 700;
		font-size: 1.75rem;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		margin-bottom: 1.25rem;
	}

	.user-detail-modal__name {
		font-size: 1.5rem;
		font-weight: 700;
		color: #1f2937;
		margin-bottom: 0.35rem;
	}

	.user-detail-modal__email {
		font-size: 0.9rem;
		color: #6b7280;
		margin-bottom: 1.5rem;
	}

	.user-detail-modal__section {
		margin-bottom: 2rem;
	}

	.user-detail-modal__section-title {
		font-size: 0.85rem;
		font-weight: 700;
		text-transform: uppercase;
		letter-spacing: 0.08em;
		color: #9ca3af;
		margin-bottom: 0.85rem;
	}

	.user-detail-modal__field {
		display: flex;
		justify-content: space-between;
		padding: 0.65rem 0;
		border-bottom: 1px solid rgba(148, 163, 184, 0.15);
	}

	.user-detail-modal__field:last-child {
		border-bottom: none;
	}

	.user-detail-modal__field-label {
		font-size: 0.85rem;
		font-weight: 600;
		color: #64748b;
	}

	.user-detail-modal__field-value {
		font-size: 0.85rem;
		color: #1f2937;
		text-align: right;
		max-width: 60%;
	}

	.user-detail-modal__actions {
		display: flex;
		flex-direction: column;
		gap: 0.75rem;
		margin-top: 2rem;
		padding-top: 2rem;
		border-top: 1px solid rgba(148, 163, 184, 0.2);
	}

	.user-detail-modal__btn {
		width: 100%;
		padding: 0.85rem 1.25rem;
		border-radius: 0.85rem;
		font-size: 0.9rem;
		font-weight: 600;
		border: none;
		cursor: pointer;
		transition: transform 0.18s ease, box-shadow 0.18s ease;
	}

	.user-detail-modal__btn:hover {
		transform: translateY(-2px);
	}

	.user-detail-modal__btn--suspend {
		background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);
		color: #fff;
	}

	.user-detail-modal__btn--suspend:hover {
		box-shadow: 0 12px 24px -18px rgba(249, 115, 22, 0.6);
	}

	.user-detail-modal__btn--activate {
		background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
		color: #fff;
	}

	.user-detail-modal__btn--activate:hover {
		box-shadow: 0 12px 24px -18px rgba(16, 185, 129, 0.6);
	}

	.user-detail-modal__btn--delete {
		background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
		color: #fff;
	}

	.user-detail-modal__btn--delete:hover {
		box-shadow: 0 12px 24px -18px rgba(220, 38, 38, 0.6);
	}

	/* Submenú de Políticas */
	.admin-dashboard__subnav {
		display: inline-flex;
		align-items: center;
		gap: 0.4rem;
		padding: 0.35rem;
		border-radius: 999px;
		background: rgba(148, 163, 184, 0.14);
		border: 1px solid rgba(148, 163, 184, 0.28);
		margin-top: 0.6rem;
	}

	.admin-dashboard__subnav-item {
		appearance: none;
		border: none;
		background: #fff;
		color: #1f2937;
		padding: 0.45rem 0.85rem;
		border-radius: 999px;
		font-weight: 600;
		font-size: 0.9rem;
		cursor: pointer;
		transition: background 0.18s ease, color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
	}

	.admin-dashboard__subnav-item:hover,
	.admin-dashboard__subnav-item:focus-visible {
		background: rgba(255,255,255,0.9);
		outline: none;
		transform: translateY(-1px);
	}

	.admin-dashboard__subnav-item.is-active {
		background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
		color: #4338ca;
		box-shadow: 0 12px 24px -18px rgba(79, 70, 229, 0.55);
	}

	.admin-dashboard__subpanel {
		margin-top: 1rem;
	}

	.admin-dashboard__subpanel--hidden {
		display: none;
	}

	/* Modal lateral para Políticas de Cancelación */
	.policy-detail-modal {
		position: fixed;
		inset: 0;
		display: none;
		z-index: 50;
		opacity: 0;
		transition: opacity 0.3s ease;
	}

	.policy-detail-modal.is-visible {
		opacity: 1;
	}

	.policy-detail-modal__overlay {
		position: absolute;
		inset: 0;
		background: linear-gradient(135deg, rgba(15, 23, 42, 0.6) 0%, rgba(30, 41, 59, 0.5) 100%);
		backdrop-filter: blur(8px);
		animation: fadeIn 0.3s ease;
	}

	.policy-detail-modal__panel {
		position: absolute;
		top: 0;
		right: 0;
		bottom: 0;
		width: min(580px, 95vw);
		background: linear-gradient(180deg, #ffffff 0%, #fafbff 100%);
		border-left: 1px solid rgba(148, 163, 184, 0.15);
		box-shadow: -48px 0 96px -24px rgba(79, 70, 229, 0.25), -8px 0 24px -8px rgba(15, 23, 42, 0.1);
		padding: 2rem;
		display: flex;
		flex-direction: column;
		animation: slideInRight 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
	}

	.policy-detail-modal__close {
		position: absolute;
		right: 1.5rem;
		top: 1.5rem;
		width: 2.25rem;
		height: 2.25rem;
		border: 1px solid rgba(148, 163, 184, 0.25);
		background: rgba(255, 255, 255, 0.8);
		backdrop-filter: blur(4px);
		border-radius: 0.5rem;
		font-size: 1.25rem;
		color: #64748b;
		cursor: pointer;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		transition: all 0.2s ease;
		z-index: 10;
	}

	.policy-detail-modal__close:hover {
		background: rgba(239, 68, 68, 0.1);
		border-color: rgba(239, 68, 68, 0.3);
		color: #ef4444;
		transform: rotate(90deg);
	}

	.policy-detail-modal__body {
		overflow-y: auto;
		overflow-x: hidden;
		height: 100%;
		padding-right: 0.5rem;
	}

	.policy-detail-modal__body::-webkit-scrollbar {
		width: 6px;
	}

	.policy-detail-modal__body::-webkit-scrollbar-track {
		background: rgba(148, 163, 184, 0.08);
		border-radius: 999px;
	}

	.policy-detail-modal__body::-webkit-scrollbar-thumb {
		background: rgba(99, 102, 241, 0.3);
		border-radius: 999px;
	}

	.policy-detail-modal__body::-webkit-scrollbar-thumb:hover {
		background: rgba(99, 102, 241, 0.5);
	}

	.policy-detail-modal__body h2 {
		margin: 0 0 1.5rem 0;
		font-size: 1.5rem;
		font-weight: 800;
		color: #1e293b;
		padding-bottom: 0.75rem;
		border-bottom: 2px solid rgba(99, 102, 241, 0.15);
	}

	.policy-form__row {
		display: grid;
		grid-template-columns: 1fr 1fr;
		gap: 1rem;
		margin-top: 1rem;
	}

	.policy-form__field {
		display: flex;
		flex-direction: column;
		gap: 0.45rem;
	}

	.policy-form__field label {
		font-weight: 600;
		font-size: 0.875rem;
		color: #475569;
		letter-spacing: 0.01em;
	}

	.policy-form__field input,
	.policy-form__field select,
	.policy-form__field textarea {
		padding: 0.65rem 0.85rem;
		border: 1.5px solid rgba(148, 163, 184, 0.25);
		border-radius: 0.6rem;
		font-size: 0.95rem;
		background: #fff;
		color: #1e293b;
		transition: all 0.2s ease;
	}

	.policy-form__field input:focus,
	.policy-form__field select:focus,
	.policy-form__field textarea:focus {
		outline: none;
		border-color: #6366f1;
		box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
		background: #ffffff;
	}

	.policy-form__field textarea {
		resize: vertical;
		min-height: 100px;
		font-family: inherit;
	}

	.policy-form__actions {
		display: flex;
		gap: 0.75rem;
		margin-top: 1.5rem;
		padding-top: 1.5rem;
		border-top: 1px solid rgba(148, 163, 184, 0.15);
	}

	.policy-form__btn {
		padding: 0.7rem 1.25rem;
		border-radius: 0.7rem;
		border: none;
		font-weight: 700;
		font-size: 0.95rem;
		cursor: pointer;
		transition: all 0.2s ease;
	}

	.policy-form__btn:hover {
		transform: translateY(-2px);
	}

	.policy-form__btn--primary {
		background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
		color: #fff;
		box-shadow: 0 4px 12px -4px rgba(79, 70, 229, 0.4);
	}

	.policy-form__btn--primary:hover {
		box-shadow: 0 8px 20px -4px rgba(79, 70, 229, 0.5);
	}

	.policy-form__btn--danger {
		background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
		color: #fff;
		box-shadow: 0 4px 12px -4px rgba(220, 38, 38, 0.4);
	}

	.policy-form__btn--danger:hover {
		box-shadow: 0 8px 20px -4px rgba(220, 38, 38, 0.5);
	}

	.policy-form__btn--muted {
		background: rgba(148, 163, 184, 0.15);
		color: #475569;
	}

	.policy-form__btn--muted:hover {
		background: rgba(148, 163, 184, 0.25);
	}

	@keyframes slideInRight {
		from {
			transform: translateX(100%);
			opacity: 0;
		}
		to {
			transform: translateX(0);
			opacity: 1;
		}
	}

	/* Botón crear compacto con + (cuadrado) */
	.admin-dashboard__btn-create {
		appearance: none;
		border: none;
		background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
		color: #fff;
		width: 2.5rem;
		height: 2.5rem;
		border-radius: 0.5rem;
		font-size: 1.5rem;
		font-weight: 400;
		line-height: 1;
		cursor: pointer;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		box-shadow: 0 4px 12px -6px rgba(79, 70, 229, 0.5);
		transition: transform 0.2s ease, box-shadow 0.2s ease;
		padding: 0;
	}

	.admin-dashboard__btn-create:hover {
		transform: translateY(-2px);
		box-shadow: 0 8px 18px -8px rgba(79, 70, 229, 0.65);
	}

	.admin-dashboard__btn-create:active {
		transform: translateY(0);
	}

	/* Botón refrescar con ícono circular */
	.admin-dashboard__btn-icon {
		appearance: none;
		border: 1px solid rgba(148, 163, 184, 0.35);
		background: #fff;
		color: #475569;
		width: 2.5rem;
		height: 2.5rem;
		border-radius: 0.5rem;
		cursor: pointer;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		transition: all 0.2s ease;
		padding: 0;
	}

	.admin-dashboard__btn-icon:hover {
		background: rgba(99, 102, 241, 0.08);
		border-color: rgba(99, 102, 241, 0.3);
		color: #4f46e5;
		transform: translateY(-2px);
	}

	.admin-dashboard__btn-icon:active {
		transform: translateY(0) rotate(180deg);
	}

	/* App feedback modal (alert/confirm) */
	.app-feedback-modal { position: fixed; inset: 0; display: none; z-index: 80; }
	.app-feedback-modal__overlay { position:absolute; inset:0; background: rgba(2,6,23,0.45); backdrop-filter: blur(2px); animation: fadeIn 0.2s ease; }
	.app-feedback-modal__dialog { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; padding: 1.25rem; }
	.app-feedback-modal__panel { width: min(480px, 95vw); background:#fff; border-radius: 0.9rem; box-shadow: 0 24px 64px -24px rgba(15,23,42,0.4); border:1px solid rgba(148,163,184,0.25); padding: 1.5rem; animation: slideUp 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); }
	.app-feedback-modal__icon-wrapper { display:flex; justify-content:center; margin-bottom: 1rem; }
	.app-feedback-modal__icon { width: 64px; height: 64px; }
	.app-feedback-modal__icon--success { animation: scaleIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
	.app-feedback-modal__icon--error { animation: shake 0.5s ease; }
	.app-feedback-modal__icon--confirm { animation: bounce 0.6s ease; }
	.app-feedback-modal__content { text-align: center; }
	.app-feedback-modal__title { margin: 0 0 0.5rem 0; font-size: 1.25rem; font-weight: 800; color:#1f2937; }
	.app-feedback-modal__message { margin: 0; color:#374151; line-height: 1.6; font-size: 0.95rem; }
	.app-feedback-modal__actions { margin-top: 1.25rem; display:flex; justify-content:center; gap:0.6rem; }
	.app-feedback-modal__btn { padding: 0.65rem 1.25rem; border-radius: 0.7rem; border:none; font-weight:700; cursor:pointer; font-size: 0.95rem; transition: transform 0.15s ease, box-shadow 0.15s ease; }
	.app-feedback-modal__btn:hover { transform: translateY(-2px); }
	.app-feedback-modal__btn--primary { background: linear-gradient(135deg,#4f46e5 0%, #6366f1 100%); color:#fff; box-shadow: 0 8px 18px -12px rgba(79, 70, 229, 0.5); }
	.app-feedback-modal__btn--primary:hover { box-shadow: 0 12px 24px -12px rgba(79, 70, 229, 0.65); }
	.app-feedback-modal__btn--secondary { background: rgba(148,163,184,0.2); color:#1f2937; }
	.app-feedback-modal__btn--danger { background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%); color:#fff; box-shadow: 0 8px 18px -12px rgba(220, 38, 38, 0.5); }
	.app-feedback-modal__btn--danger:hover { box-shadow: 0 12px 24px -12px rgba(220, 38, 38, 0.65); }

	@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
	@keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
	@keyframes scaleIn { 0% { opacity: 0; transform: scale(0.3); } 50% { transform: scale(1.1); } 100% { opacity: 1; transform: scale(1); } }
	@keyframes shake { 0%, 100% { transform: translateX(0); } 10%, 30%, 50%, 70%, 90% { transform: translateX(-8px); } 20%, 40%, 60%, 80% { transform: translateX(8px); } }
	@keyframes bounce { 0%, 100% { transform: translateY(0); } 25% { transform: translateY(-12px); } 50% { transform: translateY(0); } 75% { transform: translateY(-6px); } }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
	const navItems = Array.from(document.querySelectorAll('.admin-dashboard__nav-item[data-toggleable="true"]'));
	const sections = Array.from(document.querySelectorAll('[data-section-content]'));
	const pageTitle = document.getElementById('admin-dashboard__page-title');

	function getLabelFromNav(item) {
		// Prefer the last span inside the button as the label (icon is first)
		const spans = item.querySelectorAll('span');
		if (spans.length > 1) return spans[spans.length - 1].textContent.trim();
		return item.textContent.trim();
	}

	function showSection(name, label) {
		sections.forEach((s) => {
			if ((s.dataset.sectionContent || '') === name) {
				s.classList.remove('admin-dashboard__section--hidden');
			} else {
				s.classList.add('admin-dashboard__section--hidden');
			}
		});

		if (pageTitle && typeof label === 'string') {
			pageTitle.textContent = label;
		}
	}

	// Initialize: pick the active nav item or default to dashboard
	let active = navItems.find((n) => n.classList.contains('is-active')) || navItems[0];
	if (active) {
		const name = active.dataset.section || 'dashboard';
		showSection(name, getLabelFromNav(active));
	}

	navItems.forEach((item) => {
		item.addEventListener('click', function (ev) {
			const target = item.dataset.section;
			if (!target) return;

			// Update active class
			navItems.forEach((n) => n.classList.remove('is-active'));
			item.classList.add('is-active');

			// Update content and title
			const label = getLabelFromNav(item);
			showSection(target, label);

			// Accessibility: move focus into the main title
			const title = document.getElementById('admin-dashboard__page-title');
			if (title) title.focus && title.focus();
		});

		// Allow keyboard activation (Enter / Space)
		item.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' || e.key === ' ') {
				e.preventDefault();
				item.click();
			}
		});
	});
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
	const indexUrl = "{{ route('admin.servicios.index') }}";
	const baseUrl = "{{ url('/admin/servicios') }}";
	const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

	const tableBody = document.getElementById('servicios-table-body');
	const searchInput = document.getElementById('servicios-search');
	const filtroEstado = document.getElementById('servicios-filtro-estado');
	const refreshBtn = document.getElementById('servicios-refresh');
	const paginationEl = document.getElementById('servicios-pagination');
	const modal = document.getElementById('servicio-modal');
	const modalBody = document.getElementById('servicio-modal-body');
	const modalClose = document.getElementById('servicio-modal-close');
	const modalOverlay = modal?.querySelector('.policy-detail-modal__overlay');

	let lastQuery = { q: '', estado: '', page: 1 };

	function formatCurrency(val) {
		if (val === null || typeof val === 'undefined') return '-';
		return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'EUR' }).format(Number(val));
	}

	function renderStatusBadge(estado) {
		const map = {
			activo: '<span class="admin-dashboard__status" style="background:rgba(16,185,129,0.12);color:#059669">Activo</span>',
			inactivo: '<span class="admin-dashboard__status" style="background:rgba(248,113,113,0.12);color:#b91c1c">Inactivo</span>',
			en_revision: '<span class="admin-dashboard__status" style="background:rgba(250,204,21,0.12);color:#b45309">En revisión</span>'
		};
		return map[estado] || ('<span class="admin-dashboard__status">' + (estado || '-') + '</span>');
	}

	async function fetchServices(params = {}) {
		const url = new URL(indexUrl, window.location.origin);
		Object.keys(params).forEach(k => { if (params[k] || params[k] === 0) url.searchParams.set(k, params[k]); });
		const res = await fetch(url.toString(), { credentials: 'same-origin' });
		if (!res.ok) throw new Error('Failed to fetch servicios');
		return res.json();
	}

	function renderRows(items) {
		tableBody.innerHTML = '';
		if (!items.length) {
			tableBody.innerHTML = '<tr><td colspan="8">No se encontraron servicios.</td></tr>';
			return;
		}

		items.forEach(s => {
			const tr = document.createElement('tr');

			const nombreTd = document.createElement('td');
			nombreTd.innerHTML = `<div style="display:flex;gap:0.75rem;align-items:center"><div style="width:48px;height:48px;border-radius:0.6rem;background:linear-gradient(135deg,#6366f1,#a855f7);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700">${(s.nombre||'').split(' ').map(p=>p[0]||'').slice(0,2).join('').toUpperCase()}</div><div><div style="font-weight:700">${escapeHtml(s.nombre)}</div><div style="font-size:12px;color:#6b7280">Creado: ${new Date(s.created_at).toLocaleDateString()}</div></div></div>`;

			const categoriaTd = document.createElement('td');
			categoriaTd.textContent = s.categoria_nombre || '-';

			const proveedorTd = document.createElement('td');
			proveedorTd.textContent = s.proveedor_nombre || s.proveedor_email || '-';

			const estadoTd = document.createElement('td');
			estadoTd.innerHTML = renderStatusBadge(s.estado);

			const precioTd = document.createElement('td');
			precioTd.textContent = formatCurrency(s.precio);

			const calTd = document.createElement('td');
			calTd.textContent = s.calificacion ? s.calificacion.toFixed(1) : '-';

			const resTd = document.createElement('td');
			resTd.textContent = s.total_reservas ?? 0;

			const actionsTd = document.createElement('td');
			actionsTd.style.textAlign = 'right';
			// View / Inspect
			const viewBtn = document.createElement('button');
			viewBtn.className = 'admin-dashboard__link';
			viewBtn.textContent = 'Inspeccionar';
			viewBtn.addEventListener('click', () => inspectServicio(s.id_servicio));

			// Set to en_revision (if not already)
			const revBtn = document.createElement('button');
			revBtn.className = 'admin-dashboard__link';
			revBtn.style.marginLeft = '0.6rem';
			revBtn.textContent = 'Poner en revisión';
			revBtn.disabled = (s.estado === 'en_revision');
			revBtn.addEventListener('click', () => setEnRevision(s.id_servicio, revBtn));

			// Delete
			const delBtn = document.createElement('button');
			delBtn.className = 'admin-dashboard__link';
			delBtn.style.marginLeft = '0.6rem';
			delBtn.style.color = '#dc2626';
			delBtn.textContent = 'Eliminar';
			delBtn.addEventListener('click', () => deleteServicio(s.id_servicio));

			actionsTd.appendChild(viewBtn);
			actionsTd.appendChild(revBtn);
			actionsTd.appendChild(delBtn);

			tr.appendChild(nombreTd);
			tr.appendChild(categoriaTd);
			tr.appendChild(proveedorTd);
			tr.appendChild(estadoTd);
			tr.appendChild(precioTd);
			tr.appendChild(calTd);
			tr.appendChild(resTd);
			tr.appendChild(actionsTd);

			tableBody.appendChild(tr);
		});
	}

	function renderPagination(meta) {
		paginationEl.innerHTML = '';
		if (!meta) return;
		const btnPrev = document.createElement('button');
		btnPrev.className = 'admin-dashboard__panel-action';
		btnPrev.textContent = 'Anterior';
		btnPrev.disabled = !meta.prev_page_url;
		btnPrev.addEventListener('click', () => loadPage(meta.current_page - 1));

		const btnNext = document.createElement('button');
		btnNext.className = 'admin-dashboard__panel-action';
		btnNext.textContent = 'Siguiente';
		btnNext.disabled = !meta.next_page_url;
		btnNext.addEventListener('click', () => loadPage(meta.current_page + 1));

		const info = document.createElement('div');
		info.style.fontSize = '0.9rem';
		info.style.color = '#6b7280';
		info.textContent = `Página ${meta.current_page} de ${meta.last_page} — ${meta.total} servicios`;

		paginationEl.appendChild(info);
		paginationEl.appendChild(btnPrev);
		paginationEl.appendChild(btnNext);
	}

	async function loadPage(page = 1) {
		lastQuery.page = page;
		try {
			const res = await fetchServices(lastQuery);
			renderRows(res.data || []);
			renderPagination({ current_page: res.current_page, last_page: res.last_page, prev_page_url: res.prev_page_url, next_page_url: res.next_page_url, total: res.total });
		} catch (e) {
			tableBody.innerHTML = '<tr><td colspan="8">Error cargando servicios.</td></tr>';
			console.error(e);
		}
	}

	async function inspectServicio(id) {
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), { credentials: 'same-origin' });
			if (!res.ok) throw new Error('No encontrado');
			const data = await res.json();
			modalBody.innerHTML = `<h3 style="margin-top:0">${escapeHtml(data.nombre)}</h3>
				<p><strong>Categoría:</strong> ${escapeHtml(data.categoria_nombre || '-')}</p>
				<p><strong>Proveedor:</strong> ${escapeHtml(data.proveedor_nombre || data.proveedor_email || '-')}</p>
				<p><strong>Estado:</strong> ${escapeHtml(data.estado)}</p>
				<p><strong>Precio:</strong> ${formatCurrency(data.precio)}</p>
				<p><strong>Calificación:</strong> ${data.calificacion ?? '-'}</p>
				<p><strong>Total reservas:</strong> ${data.total_reservas ?? 0}</p>
				<hr>
				<p><strong>Descripción</strong></p>
				<div>${escapeHtml(data.descripcion || '')}</div>`;
			modal.style.display = 'flex';
			setTimeout(() => modal.classList.add('is-visible'), 10);
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo cargar el servicio', type: 'error' });
		}
	}

	function closeServicioModal() {
		modal.classList.remove('is-visible');
		setTimeout(() => {
			modal.style.display = 'none';
			modalBody.innerHTML = '';
		}, 300);
	}

	modalClose.addEventListener('click', closeServicioModal);
	modalOverlay?.addEventListener('click', closeServicioModal);

	async function setEnRevision(id, btn) {
		const confirmed = await showConfirmModal({ title: 'Confirmar', message: '¿Poner este servicio en revisión?', confirmText: 'Aceptar', cancelText: 'Cancelar' });
		if (!confirmed) return;
		try {
			btn.disabled = true;
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id) + '/estado', {
				method: 'PATCH',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-TOKEN': csrf
				},
				body: JSON.stringify({ estado: 'en_revision' })
			});
			if (!res.ok) throw new Error('Failed');
			await loadPage(lastQuery.page || 1);
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo actualizar el estado', type: 'error' });
			btn.disabled = false;
		}
	}

	async function deleteServicio(id) {
		const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar este servicio? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar', type: 'danger' });
		if (!confirmed) return;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), {
				method: 'DELETE',
				credentials: 'same-origin',
				headers: { 'X-CSRF-TOKEN': csrf }
			});
			if (!res.ok) throw new Error('Failed to delete');
			await loadPage(lastQuery.page || 1);
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo eliminar el servicio', type: 'error' });
		}
	}

	function escapeHtml(s) {
		if (!s) return '';
		return String(s).replace(/[&"'<>]/g, function (m) { return ({ '&':'&amp;','"':'&quot;','\'':'&#39;','<':'&lt;','>':'&gt;' })[m]; });
	}

	// Wire search/filter
	let searchTimeout = null;
	searchInput.addEventListener('input', function () {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(() => { lastQuery.q = searchInput.value.trim(); loadPage(1); }, 350);
	});
	filtroEstado.addEventListener('change', function () { lastQuery.estado = filtroEstado.value; loadPage(1); });
	refreshBtn.addEventListener('click', function () { loadPage(1); });

	// initial load (when the admin opens Servicios)
	// we only run load when the section becomes visible via the other nav script
	const serviciosSection = document.querySelector('[data-section-content="servicios"]');
	const observer = new MutationObserver(function () {
		if (!serviciosSection.classList.contains('admin-dashboard__section--hidden')) {
			// load once when opened
			loadPage(1);
			observer.disconnect();
		}
	});
	observer.observe(serviciosSection, { attributes: true, attributeFilter: ['class'] });
});
</script>
<script>
// Users management (similar pattern to servicios)
document.addEventListener('DOMContentLoaded', function () {
	const indexUrl = "{{ route('admin.users.index') }}";
	const baseUrl = "{{ url('/admin/users') }}";
	const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

	const tableBody = document.getElementById('users-table-body');
	const searchInput = document.getElementById('users-search');
	const filtroRol = document.getElementById('users-filtro-rol');
	const filtroEstado = document.getElementById('users-filtro-estado');
	const refreshBtn = document.getElementById('users-refresh');
	const paginationEl = document.getElementById('users-pagination');
	const modal = document.getElementById('user-detail-modal');
	const modalBody = document.getElementById('user-detail-modal-body');
	const modalClose = document.getElementById('user-detail-modal-close');
	const modalOverlay = modal?.querySelector('.policy-detail-modal__overlay');

	let lastQuery = { q: '', role: '', estado: '', page: 1 };
	let currentUserId = null;

	function renderStatusBadge(estado) {
		if (estado === 'activo') {
			return '<span class="admin-dashboard__status" style="background:rgba(16,185,129,0.12);color:#059669">Activo</span>';
		} else if (estado === 'suspendido') {
			return '<span class="admin-dashboard__status" style="background:rgba(239,68,68,0.12);color:#dc2626">Suspendido</span>';
		}
		return '<span class="admin-dashboard__status">' + (estado || '-') + '</span>';
	}

	async function fetchUsers(params = {}) {
		const url = new URL(indexUrl, window.location.origin);
		Object.keys(params).forEach(k => { if (params[k] || params[k] === 0) url.searchParams.set(k, params[k]); });
		const res = await fetch(url.toString(), { credentials: 'same-origin' });
		if (!res.ok) throw new Error('Failed to fetch users');
		return res.json();
	}

	function renderRows(items) {
		tableBody.innerHTML = '';
		if (!items.length) {
			tableBody.innerHTML = '<tr><td colspan="6">No se encontraron usuarios.</td></tr>';
			return;
		}

		items.forEach(u => {
			const tr = document.createElement('tr');
			tr.style.cursor = 'pointer';
			tr.addEventListener('click', () => openUserDetail(u.id));

			const initials = (u.name || '').split(' ').map(p => p[0] || '').slice(0, 2).join('').toUpperCase();

			const nombreTd = document.createElement('td');
			nombreTd.innerHTML = `<div style="display:flex;gap:0.75rem;align-items:center"><div style="width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#a855f7);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.9rem">${initials}</div><div><div style="font-weight:700">${escapeHtml(u.name)}</div></div></div>`;

			const emailTd = document.createElement('td');
			emailTd.textContent = u.email || '-';

			const rolesTd = document.createElement('td');
			const roles = u.roles?.map(r => r.nombre || r).join(', ') || '-';
			rolesTd.textContent = roles;

			const estadoTd = document.createElement('td');
			estadoTd.innerHTML = renderStatusBadge(u.estado);

			const registroTd = document.createElement('td');
			registroTd.textContent = new Date(u.created_at).toLocaleDateString();

			const actionsTd = document.createElement('td');
			actionsTd.style.textAlign = 'right';
			const viewBtn = document.createElement('button');
			viewBtn.className = 'admin-dashboard__link';
			viewBtn.textContent = 'Ver detalles';
			viewBtn.addEventListener('click', (e) => { e.stopPropagation(); openUserDetail(u.id); });
			actionsTd.appendChild(viewBtn);

			tr.appendChild(nombreTd);
			tr.appendChild(emailTd);
			tr.appendChild(rolesTd);
			tr.appendChild(estadoTd);
			tr.appendChild(registroTd);
			tr.appendChild(actionsTd);

			tableBody.appendChild(tr);
		});
	}

	function renderPagination(meta) {
		paginationEl.innerHTML = '';
		if (!meta) return;
		const btnPrev = document.createElement('button');
		btnPrev.className = 'admin-dashboard__panel-action';
		btnPrev.textContent = 'Anterior';
		btnPrev.disabled = !meta.prev_page_url;
		btnPrev.addEventListener('click', () => loadPage(meta.current_page - 1));

		const btnNext = document.createElement('button');
		btnNext.className = 'admin-dashboard__panel-action';
		btnNext.textContent = 'Siguiente';
		btnNext.disabled = !meta.next_page_url;
		btnNext.addEventListener('click', () => loadPage(meta.current_page + 1));

		const info = document.createElement('div');
		info.style.fontSize = '0.9rem';
		info.style.color = '#6b7280';
		info.textContent = `Página ${meta.current_page} de ${meta.last_page} — ${meta.total} usuarios`;

		paginationEl.appendChild(info);
		paginationEl.appendChild(btnPrev);
		paginationEl.appendChild(btnNext);
	}

	async function loadPage(page = 1) {
		lastQuery.page = page;
		try {
			const res = await fetchUsers(lastQuery);
			renderRows(res.data || []);
			renderPagination({ current_page: res.current_page, last_page: res.last_page, prev_page_url: res.prev_page_url, next_page_url: res.next_page_url, total: res.total });
		} catch (e) {
			tableBody.innerHTML = '<tr><td colspan="6">Error cargando usuarios.</td></tr>';
			console.error(e);
		}
	}

	async function openUserDetail(id) {
		currentUserId = id;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), { credentials: 'same-origin' });
			if (!res.ok) throw new Error('Usuario no encontrado');
			const user = await res.json();

			const initials = (user.name || '').split(' ').map(p => p[0] || '').slice(0, 2).join('').toUpperCase();
			const roles = (user.roles || []).join(', ') || '-';

			let html = `
				<div class="user-detail-modal__avatar">${initials}</div>
				<h2 class="user-detail-modal__name">${escapeHtml(user.name)}</h2>
				<p class="user-detail-modal__email">${escapeHtml(user.email)}</p>

				<div class="user-detail-modal__section">
					<h3 class="user-detail-modal__section-title">Información básica</h3>
					<div class="user-detail-modal__field">
						<span class="user-detail-modal__field-label">Roles</span>
						<span class="user-detail-modal__field-value">${escapeHtml(roles)}</span>
					</div>
					<div class="user-detail-modal__field">
						<span class="user-detail-modal__field-label">Estado</span>
						<span class="user-detail-modal__field-value">${escapeHtml(user.estado || '-')}</span>
					</div>
					<div class="user-detail-modal__field">
						<span class="user-detail-modal__field-label">Teléfono</span>
						<span class="user-detail-modal__field-value">${escapeHtml(user.telefono || '-')}</span>
					</div>
					<div class="user-detail-modal__field">
						<span class="user-detail-modal__field-label">Edad</span>
						<span class="user-detail-modal__field-value">${user.edad || '-'}</span>
					</div>
					<div class="user-detail-modal__field">
						<span class="user-detail-modal__field-label">Sexo</span>
						<span class="user-detail-modal__field-value">${escapeHtml(user.sexo || '-')}</span>
					</div>
					<div class="user-detail-modal__field">
						<span class="user-detail-modal__field-label">Dirección</span>
						<span class="user-detail-modal__field-value">${escapeHtml(user.direccion || '-')}</span>
					</div>
					<div class="user-detail-modal__field">
						<span class="user-detail-modal__field-label">Email verificado</span>
						<span class="user-detail-modal__field-value">${user.email_verified_at ? 'Sí' : 'No'}</span>
					</div>
					<div class="user-detail-modal__field">
						<span class="user-detail-modal__field-label">2FA habilitado</span>
						<span class="user-detail-modal__field-value">${user.two_factor_enabled ? 'Sí' : 'No'}</span>
					</div>
					<div class="user-detail-modal__field">
						<span class="user-detail-modal__field-label">Registro</span>
						<span class="user-detail-modal__field-value">${new Date(user.created_at).toLocaleString()}</span>
					</div>
				</div>
			`;

			if (user.biografia) {
				html += `
					<div class="user-detail-modal__section">
						<h3 class="user-detail-modal__section-title">Biografía</h3>
						<p style="font-size:0.9rem;color:#374151;line-height:1.6;">${escapeHtml(user.biografia)}</p>
					</div>
				`;
			}

			if (user.perfil_proveedor) {
				const pp = user.perfil_proveedor;
				html += `
					<div class="user-detail-modal__section">
						<h3 class="user-detail-modal__section-title">Perfil de Proveedor</h3>
						<div class="user-detail-modal__field">
							<span class="user-detail-modal__field-label">Empresa</span>
							<span class="user-detail-modal__field-value">${escapeHtml(pp.empresa || '-')}</span>
						</div>
						<div class="user-detail-modal__field">
							<span class="user-detail-modal__field-label">Años de experiencia</span>
							<span class="user-detail-modal__field-value">${pp.anios_experiencia || '-'}</span>
						</div>
						<div class="user-detail-modal__field">
							<span class="user-detail-modal__field-label">Estado verificación</span>
							<span class="user-detail-modal__field-value">${escapeHtml(pp.estado_verificacion || '-')}</span>
						</div>
						<div class="user-detail-modal__field">
							<span class="user-detail-modal__field-label">Sitio web</span>
							<span class="user-detail-modal__field-value">${escapeHtml(pp.sitio_web || '-')}</span>
						</div>
					</div>
				`;
			}

			// Actions
			html += `<div class="user-detail-modal__actions">`;
			if (user.estado === 'activo') {
				html += `<button class="user-detail-modal__btn user-detail-modal__btn--suspend" onclick="suspendUser(${id}, 'suspendido')">Suspender usuario</button>`;
			} else {
				html += `<button class="user-detail-modal__btn user-detail-modal__btn--activate" onclick="suspendUser(${id}, 'activo')">Activar usuario</button>`;
			}
			html += `<button class="user-detail-modal__btn user-detail-modal__btn--delete" onclick="deleteUser(${id})">Eliminar usuario</button>`;
			html += `</div>`;

			modalBody.innerHTML = html;
			modal.style.display = 'flex';
			setTimeout(() => modal.classList.add('is-visible'), 10);
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo cargar el usuario', type: 'error' });
		}
	}

	function closeModal() {
		modal.classList.remove('is-visible');
		setTimeout(() => {
			modal.style.display = 'none';
			modalBody.innerHTML = '';
		}, 300);
		currentUserId = null;
	}

	window.suspendUser = async function (id, estado) {
		const action = estado === 'suspendido' ? 'suspender' : 'activar';
		const confirmed = await showConfirmModal({ title: 'Confirmar', message: `¿Estás seguro de que deseas ${action} este usuario?`, confirmText: 'Aceptar', cancelText: 'Cancelar' });
		if (!confirmed) return;

		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id) + '/suspend', {
				method: 'PATCH',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-TOKEN': csrf
				},
				body: JSON.stringify({ estado })
			});
			if (!res.ok) throw new Error('Failed');
			await loadPage(lastQuery.page || 1);
			closeModal();
			await showAlertModal({ title: 'Listo', message: 'Estado actualizado correctamente.' });
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo actualizar el estado', type: 'error' });
		}
	};

	window.deleteUser = async function (id) {
		const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar este usuario? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar', type: 'danger' });
		if (!confirmed) return;

		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), {
				method: 'DELETE',
				credentials: 'same-origin',
				headers: { 'X-CSRF-TOKEN': csrf }
			});
			if (!res.ok) {
				const data = await res.json();
				throw new Error(data.message || 'Failed to delete');
			}
			await loadPage(lastQuery.page || 1);
			closeModal();
			await showAlertModal({ title: 'Listo', message: 'Usuario eliminado correctamente.' });
		} catch (e) {
			await showAlertModal({ title: 'Error', message: e.message || 'No se pudo eliminar el usuario', type: 'error' });
		}
	};

	function escapeHtml(s) {
		if (!s) return '';
		return String(s).replace(/[&"'<>]/g, function (m) { return ({ '&':'&amp;','"':'&quot;','\'':'&#39;','<':'&lt;','>':'&gt;' })[m]; });
	}

	modalClose?.addEventListener('click', closeModal);
	modalOverlay?.addEventListener('click', closeModal);

	// Wire search/filter
	let searchTimeout = null;
	searchInput.addEventListener('input', function () {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(() => { lastQuery.q = searchInput.value.trim(); loadPage(1); }, 350);
	});
	filtroRol.addEventListener('change', function () { lastQuery.role = filtroRol.value; loadPage(1); });
	filtroEstado.addEventListener('change', function () { lastQuery.estado = filtroEstado.value; loadPage(1); });
	refreshBtn.addEventListener('click', function () { loadPage(1); });

	// initial load when usuarios section becomes visible
	const usuariosSection = document.querySelector('[data-section-content="usuarios"]');
	const observerUsers = new MutationObserver(function () {
		if (!usuariosSection.classList.contains('admin-dashboard__section--hidden')) {
			loadPage(1);
			observerUsers.disconnect();
		}
	});
	observerUsers.observe(usuariosSection, { attributes: true, attributeFilter: ['class'] });
});
</script>
<script>
// Submenú de Políticas: tabs (cancelación / pago)
document.addEventListener('DOMContentLoaded', function () {
	const politicasSection = document.querySelector('[data-section-content="politicas"]');
	if (!politicasSection) return;

	const tabButtons = politicasSection.querySelectorAll('.admin-dashboard__subnav-item');
	const panels = politicasSection.querySelectorAll('[data-politicas-panel]');

	function activateTab(name) {
		tabButtons.forEach(btn => {
			const isActive = btn.dataset.politicasTab === name;
			btn.classList.toggle('is-active', isActive);
			btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
		});
		panels.forEach(p => {
			p.classList.toggle('admin-dashboard__subpanel--hidden', p.dataset.politicasPanel !== name);
		});
	}

	tabButtons.forEach(btn => {
		btn.addEventListener('click', () => activateTab(btn.dataset.politicasTab));
		btn.addEventListener('keydown', (e) => {
			if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); btn.click(); }
		});
	});

	// Ensure correct default when section becomes visible
	const defaultBtn = politicasSection.querySelector('.admin-dashboard__subnav-item.is-active') || tabButtons[0];
	if (defaultBtn) activateTab(defaultBtn.dataset.politicasTab);
});
</script>
<script>
// Global feedback modal helpers (alert / confirm)
document.addEventListener('DOMContentLoaded', function () {
	const modal = document.getElementById('app-feedback-modal');
	if (!modal) return;
	const overlay = modal.querySelector('.app-feedback-modal__overlay');
	const titleEl = document.getElementById('app-feedback-title');
	const msgEl = document.getElementById('app-feedback-message');
	const iconWrapper = document.getElementById('app-feedback-icon-wrapper');
	const okBtn = document.getElementById('app-feedback-ok');
	const cancelBtn = document.getElementById('app-feedback-cancel');

	function open() { modal.style.display = 'block'; }
	function close() { modal.style.display = 'none'; }

	function getSuccessIcon() {
		return `<svg class="app-feedback-modal__icon app-feedback-modal__icon--success" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
			<circle cx="32" cy="32" r="30" fill="#10b981" opacity="0.15"/>
			<circle cx="32" cy="32" r="28" stroke="#10b981" stroke-width="3" fill="none"/>
			<path d="M20 32l8 8 16-16" stroke="#10b981" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
		</svg>`;
	}

	function getErrorIcon() {
		return `<svg class="app-feedback-modal__icon app-feedback-modal__icon--error" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
			<circle cx="32" cy="32" r="30" fill="#ef4444" opacity="0.15"/>
			<circle cx="32" cy="32" r="28" stroke="#ef4444" stroke-width="3" fill="none"/>
			<path d="M24 24l16 16M40 24L24 40" stroke="#ef4444" stroke-width="4" stroke-linecap="round"/>
		</svg>`;
	}

	function getConfirmIcon() {
		return `<svg class="app-feedback-modal__icon app-feedback-modal__icon--confirm" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
			<circle cx="32" cy="32" r="30" fill="#f59e0b" opacity="0.15"/>
			<circle cx="32" cy="32" r="28" stroke="#f59e0b" stroke-width="3" fill="none"/>
			<path d="M32 22v14" stroke="#f59e0b" stroke-width="4" stroke-linecap="round"/>
			<circle cx="32" cy="44" r="2" fill="#f59e0b"/>
		</svg>`;
	}

	window.showAlertModal = function ({ title = 'Mensaje', message = 'Operación realizada', okText = 'Aceptar', type = 'success' } = {}) {
		return new Promise((resolve) => {
			titleEl.textContent = title;
			msgEl.textContent = message;
			cancelBtn.style.display = 'none';
			okBtn.textContent = okText;

			if (type === 'success') {
				iconWrapper.innerHTML = getSuccessIcon();
				okBtn.className = 'app-feedback-modal__btn app-feedback-modal__btn--primary';
			} else if (type === 'error') {
				iconWrapper.innerHTML = getErrorIcon();
				okBtn.className = 'app-feedback-modal__btn app-feedback-modal__btn--danger';
			} else {
				iconWrapper.innerHTML = getSuccessIcon();
				okBtn.className = 'app-feedback-modal__btn app-feedback-modal__btn--primary';
			}

			function onOk() {
				okBtn.removeEventListener('click', onOk);
				overlay.removeEventListener('click', onOk);
				close();
				resolve();
			}

			okBtn.addEventListener('click', onOk);
			overlay.addEventListener('click', onOk);
			open();
		});
	};

	window.showConfirmModal = function ({ title = 'Confirmar', message = '¿Continuar?', confirmText = 'Aceptar', cancelText = 'Cancelar', type = 'confirm' } = {}) {
		return new Promise((resolve) => {
			titleEl.textContent = title;
			msgEl.textContent = message;
			cancelBtn.style.display = '';
			okBtn.textContent = confirmText;
			cancelBtn.textContent = cancelText;

			if (type === 'danger' || confirmText === 'Eliminar') {
				iconWrapper.innerHTML = getErrorIcon();
				okBtn.className = 'app-feedback-modal__btn app-feedback-modal__btn--danger';
			} else {
				iconWrapper.innerHTML = getConfirmIcon();
				okBtn.className = 'app-feedback-modal__btn app-feedback-modal__btn--primary';
			}

			function onOk() { cleanup(); close(); resolve(true); }
			function onCancel() { cleanup(); close(); resolve(false); }
			function cleanup() {
				okBtn.removeEventListener('click', onOk);
				cancelBtn.removeEventListener('click', onCancel);
				overlay.removeEventListener('click', onCancel);
			}

			okBtn.addEventListener('click', onOk);
			cancelBtn.addEventListener('click', onCancel);
			overlay.addEventListener('click', onCancel);
			open();
		});
	};
});
</script>
<script>
// Políticas de Cancelación: listado + modal crear/editar
document.addEventListener('DOMContentLoaded', function () {
	const indexUrl = "{{ route('admin.politicas.cancelacion.index') }}";
	const baseUrl = "{{ url('/admin/politicas/cancelacion') }}";
	const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

	const tableBody = document.getElementById('pc-table-body');
	const searchInput = document.getElementById('pc-search');
	const filtroEstado = document.getElementById('pc-filtro-estado');
	const refreshBtn = document.getElementById('pc-refresh');
	const createBtn = document.getElementById('pc-create');
	const paginationEl = document.getElementById('pc-pagination');
	const modal = document.getElementById('pc-modal');
	const modalBody = document.getElementById('pc-modal-body');
	const modalClose = document.getElementById('pc-modal-close');
	const modalOverlay = modal?.querySelector('.policy-detail-modal__overlay');

	let lastQuery = { q: '', estado: '', page: 1 };
	let editingId = null;

	function renderStatusBadge(estado) {
		if (estado === 'activo') {
			return '<span class="admin-dashboard__status" style="background:rgba(16,185,129,0.12);color:#059669">Activo</span>';
		} else if (estado === 'inactivo') {
			return '<span class="admin-dashboard__status" style="background:rgba(148,163,184,0.22);color:#1f2937">Inactivo</span>';
		}
		return '<span class="admin-dashboard__status">' + (estado || '-') + '</span>';
	}

	async function fetchPolicies(params = {}) {
		const url = new URL(indexUrl, window.location.origin);
		Object.keys(params).forEach(k => { if (params[k] || params[k] === 0) url.searchParams.set(k, params[k]); });
		const res = await fetch(url.toString(), { credentials: 'same-origin' });
		if (!res.ok) throw new Error('Failed to fetch policies');
		return res.json();
	}

	function renderRows(items) {
		tableBody.innerHTML = '';
		if (!items.length) {
			tableBody.innerHTML = '<tr><td colspan="6">No se encontraron políticas.</td></tr>';
			return;
		}

		items.forEach(p => {
			const tr = document.createElement('tr');
			tr.style.cursor = 'pointer';
			tr.addEventListener('click', () => openEdit(p.id_politica_cancelacion));

			const nombreTd = document.createElement('td');
			nombreTd.innerHTML = `<div style="font-weight:700">${escapeHtml(p.nombre || '')}</div>`;

			const diasTd = document.createElement('td');
			diasTd.textContent = p.dias_anticipacion_minimos ?? '-';

			const porcTd = document.createElement('td');
			porcTd.textContent = (p.porcentaje_reembolso ?? '-') + (p.porcentaje_reembolso != null ? '%' : '');

			const estadoTd = document.createElement('td');
			estadoTd.innerHTML = renderStatusBadge(p.estado);

			const creadoTd = document.createElement('td');
			try { creadoTd.textContent = new Date(p.created_at).toLocaleDateString(); } catch (_) { creadoTd.textContent = p.created_at || '-'; }

			const actionsTd = document.createElement('td');
			actionsTd.style.textAlign = 'right';
			const editBtn = document.createElement('button');
			editBtn.className = 'admin-dashboard__link';
			editBtn.textContent = 'Editar';
			editBtn.addEventListener('click', (e) => { e.stopPropagation(); openEdit(p.id_politica_cancelacion); });

			const delBtn = document.createElement('button');
			delBtn.className = 'admin-dashboard__link';
			delBtn.style.marginLeft = '0.6rem';
			delBtn.style.color = '#dc2626';
			delBtn.textContent = 'Eliminar';
			delBtn.addEventListener('click', (e) => { e.stopPropagation(); deletePolicy(p.id_politica_cancelacion); });

			actionsTd.appendChild(editBtn);
			actionsTd.appendChild(delBtn);

			tr.appendChild(nombreTd);
			tr.appendChild(diasTd);
			tr.appendChild(porcTd);
			tr.appendChild(estadoTd);
			tr.appendChild(creadoTd);
			tr.appendChild(actionsTd);

			tableBody.appendChild(tr);
		});
	}

	function renderPagination(meta) {
		paginationEl.innerHTML = '';
		if (!meta) return;
		const btnPrev = document.createElement('button');
		btnPrev.className = 'admin-dashboard__panel-action';
		btnPrev.textContent = 'Anterior';
		btnPrev.disabled = !meta.prev_page_url;
		btnPrev.addEventListener('click', () => loadPage(meta.current_page - 1));

		const btnNext = document.createElement('button');
		btnNext.className = 'admin-dashboard__panel-action';
		btnNext.textContent = 'Siguiente';
		btnNext.disabled = !meta.next_page_url;
		btnNext.addEventListener('click', () => loadPage(meta.current_page + 1));

		const info = document.createElement('div');
		info.style.fontSize = '0.9rem';
		info.style.color = '#6b7280';
		info.textContent = `Página ${meta.current_page} de ${meta.last_page} — ${meta.total} políticas`;

		paginationEl.appendChild(info);
		paginationEl.appendChild(btnPrev);
		paginationEl.appendChild(btnNext);
	}

	async function loadPage(page = 1) {
		lastQuery.page = page;
		try {
			const res = await fetchPolicies(lastQuery);
			renderRows(res.data || []);
			renderPagination({ current_page: res.current_page, last_page: res.last_page, prev_page_url: res.prev_page_url, next_page_url: res.next_page_url, total: res.total });
		} catch (e) {
			tableBody.innerHTML = '<tr><td colspan="6">Error cargando políticas.</td></tr>';
			console.error(e);
		}
	}

	async function openCreate() {
		editingId = null;
		modalBody.innerHTML = getFormHtml({});
		modal.style.display = 'flex';
		setTimeout(() => modal.classList.add('is-visible'), 10);
		bindFormHandlers();
	}

	async function openEdit(id) {
		editingId = id;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), { credentials: 'same-origin' });
			if (!res.ok) throw new Error('No encontrado');
			const p = await res.json();
			modalBody.innerHTML = getFormHtml(p);
			modal.style.display = 'flex';
			setTimeout(() => modal.classList.add('is-visible'), 10);
			bindFormHandlers();
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo cargar la política', type: 'error' });
		}
	}

	function closeModal() {
		modal.classList.remove('is-visible');
		setTimeout(() => {
			modal.style.display = 'none';
			modalBody.innerHTML = '';
		}, 300);
		editingId = null;
	}

	function getFormHtml(p) {
		const isEdit = !!p.id_politica_cancelacion;
		const title = isEdit ? 'Editar política de cancelación' : 'Crear política de cancelación';
		const nombre = p.nombre || '';
		const dias = p.dias_anticipacion_minimos ?? '';
		const porcentaje = p.porcentaje_reembolso ?? '';
		const descripcion = p.descripcion || '';
		const estado = p.estado || 'activo';

		return `
			<h2 style="margin:0 0 0.5rem 0">${title}</h2>
			<div class="policy-form__row">
				<div class="policy-form__field">
					<label for="pcf-nombre">Nombre</label>
					<input id="pcf-nombre" type="text" maxlength="150" value="${escapeAttr(nombre)}" placeholder="Nombre de la política" />
				</div>
				<div class="policy-form__field">
					<label for="pcf-estado">Estado</label>
					<select id="pcf-estado">
						<option value="activo" ${estado==='activo'?'selected':''}>Activo</option>
						<option value="inactivo" ${estado==='inactivo'?'selected':''}>Inactivo</option>
					</select>
				</div>
				<div class="policy-form__field">
					<label for="pcf-dias">Días de anticipación mínimos</label>
					<input id="pcf-dias" type="number" min="0" value="${escapeAttr(dias)}" />
				</div>
				<div class="policy-form__field">
					<label for="pcf-porcentaje">Porcentaje de reembolso</label>
					<input id="pcf-porcentaje" type="number" min="0" max="100" value="${escapeAttr(porcentaje)}" />
				</div>
			</div>
			<div class="policy-form__field" style="margin-top:0.75rem;">
				<label for="pcf-descripcion">Descripción</label>
				<textarea id="pcf-descripcion" rows="5" placeholder="Describe la política">${escapeHtml(descripcion)}</textarea>
			</div>

			<div class="policy-form__actions">
				${isEdit ? `
					<button id="pcf-save" class="policy-form__btn policy-form__btn--primary">Guardar cambios</button>
					<button id="pcf-delete" class="policy-form__btn policy-form__btn--danger">Eliminar</button>
				` : `
					<button id="pcf-create" class="policy-form__btn policy-form__btn--primary">Crear política</button>
				`}
				<button id="pcf-cancel" class="policy-form__btn policy-form__btn--muted">Cancelar</button>
			</div>
		`;
	}

	function bindFormHandlers() {
		const btnCreate = document.getElementById('pcf-create');
		const btnSave = document.getElementById('pcf-save');
		const btnDelete = document.getElementById('pcf-delete');
		const btnCancel = document.getElementById('pcf-cancel');

		btnCreate?.addEventListener('click', async function () {
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al crear');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Política creada correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo crear la política', type: 'error' }); }
		});

		btnSave?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Confirmar', message: '¿Deseas guardar los cambios de esta política?', confirmText: 'Guardar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'PATCH',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al guardar');
				}
				await loadPage(lastQuery.page || 1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Cambios guardados correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo guardar', type: 'error' }); }
		});

		btnDelete?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar esta política? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'DELETE',
					credentials: 'same-origin',
					headers: { 'X-CSRF-TOKEN': csrf }
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al eliminar');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Política eliminada correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo eliminar', type: 'error' }); }
		});

		btnCancel?.addEventListener('click', function () { closeModal(); });
	}

	function collectFormValues() {
		const nombre = /** @type {HTMLInputElement} */(document.getElementById('pcf-nombre')).value.trim();
		const estado = /** @type {HTMLSelectElement} */(document.getElementById('pcf-estado')).value;
		const dias = Number((/** @type {HTMLInputElement} */(document.getElementById('pcf-dias')).value || '0'));
		const porcentaje = Number((/** @type {HTMLInputElement} */(document.getElementById('pcf-porcentaje')).value || '0'));
		const descripcion = /** @type {HTMLTextAreaElement} */(document.getElementById('pcf-descripcion')).value;
		return { nombre, estado, dias_anticipacion_minimos: dias, porcentaje_reembolso: porcentaje, descripcion };
	}

	async function deletePolicy(id) {
		const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar esta política? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
		if (!confirmed) return;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), {
				method: 'DELETE',
				credentials: 'same-origin',
				headers: { 'X-CSRF-TOKEN': csrf }
			});
			if (!res.ok) throw new Error('Error al eliminar');
			await loadPage(lastQuery.page || 1);
			await showAlertModal({ title: 'Listo', message: 'Política eliminada correctamente.' });
		} catch (e) { await showAlertModal({ title: 'Error', message: 'No se pudo eliminar', type: 'error' }); }
	}

	function escapeHtml(s) {
		if (!s) return '';
		return String(s).replace(/[&"'<>]/g, function (m) { return ({ '&':'&amp;','"':'&quot;','\'':'&#39;','<':'&lt;','>':'&gt;' })[m]; });
	}
	function escapeAttr(s) { return String(s ?? '').replace(/"/g, '&quot;'); }

	modalClose?.addEventListener('click', closeModal);
	modalOverlay?.addEventListener('click', closeModal);
	createBtn?.addEventListener('click', openCreate);

	// Wire search/filter
	let searchTimeout = null;
	searchInput?.addEventListener('input', function () {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(() => { lastQuery.q = searchInput.value.trim(); loadPage(1); }, 350);
	});
	filtroEstado?.addEventListener('change', function () { lastQuery.estado = filtroEstado.value; loadPage(1); });
	refreshBtn?.addEventListener('click', function () { loadPage(1); });

	// initial load when politicas section becomes visible
	const politicasSection = document.querySelector('[data-section-content="politicas"]');
	if (politicasSection) {
		const obs = new MutationObserver(function () {
			if (!politicasSection.classList.contains('admin-dashboard__section--hidden')) {
				// load once when opened
				loadPage(1);
				obs.disconnect();
			}
		});
		obs.observe(politicasSection, { attributes: true, attributeFilter: ['class'] });
	}
});
</script>
<script>
// Políticas de Pago: listado + modal crear/editar
document.addEventListener('DOMContentLoaded', function () {
	const indexUrl = "{{ route('admin.politicas.pago.index') }}";
	const baseUrl = "{{ url('/admin/politicas/pago') }}";
	const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

	const tableBody = document.getElementById('pp-table-body');
	const searchInput = document.getElementById('pp-search');
	const filtroEstado = document.getElementById('pp-filtro-estado');
	const refreshBtn = document.getElementById('pp-refresh');
	const createBtn = document.getElementById('pp-create');
	const paginationEl = document.getElementById('pp-pagination');
	const modal = document.getElementById('pp-modal');
	const modalBody = document.getElementById('pp-modal-body');
	const modalClose = document.getElementById('pp-modal-close');
	const modalOverlay = modal?.querySelector('.policy-detail-modal__overlay');

	let lastQuery = { q: '', estado: '', page: 1 };
	let editingId = null;

	function renderStatusBadge(estado) {
		if (estado === 'activo') {
			return '<span class="admin-dashboard__status" style="background:rgba(16,185,129,0.12);color:#059669">Activo</span>';
		} else if (estado === 'inactivo') {
			return '<span class="admin-dashboard__status" style="background:rgba(148,163,184,0.22);color:#1f2937">Inactivo</span>';
		}
		return '<span class="admin-dashboard__status">' + (estado || '-') + '</span>';
	}

	async function fetchPolicies(params = {}) {
		const url = new URL(indexUrl, window.location.origin);
		Object.keys(params).forEach(k => { if (params[k] || params[k] === 0) url.searchParams.set(k, params[k]); });
		const res = await fetch(url.toString(), { credentials: 'same-origin' });
		if (!res.ok) throw new Error('Failed to fetch policies');
		return res.json();
	}

	function renderRows(items) {
		tableBody.innerHTML = '';
		if (!items.length) {
			tableBody.innerHTML = '<tr><td colspan="5">No se encontraron políticas.</td></tr>';
			return;
		}

		items.forEach(p => {
			const tr = document.createElement('tr');
			tr.style.cursor = 'pointer';
			tr.addEventListener('click', () => openEdit(p.id_politica_pago));

			const nombreTd = document.createElement('td');
			nombreTd.innerHTML = `<div style="font-weight:700">${escapeHtml(p.nombre || '')}</div>`;

			const descTd = document.createElement('td');
			const shortDesc = (p.descripcion || '').substring(0, 60) + ((p.descripcion || '').length > 60 ? '...' : '');
			descTd.textContent = shortDesc || '-';
			descTd.style.fontSize = '0.9rem';
			descTd.style.color = '#64748b';

			const estadoTd = document.createElement('td');
			estadoTd.innerHTML = renderStatusBadge(p.estado);

			const creadoTd = document.createElement('td');
			try { creadoTd.textContent = new Date(p.created_at).toLocaleDateString(); } catch (_) { creadoTd.textContent = p.created_at || '-'; }

			const actionsTd = document.createElement('td');
			actionsTd.style.textAlign = 'right';
			const editBtn = document.createElement('button');
			editBtn.className = 'admin-dashboard__link';
			editBtn.textContent = 'Editar';
			editBtn.addEventListener('click', (e) => { e.stopPropagation(); openEdit(p.id_politica_pago); });

			const delBtn = document.createElement('button');
			delBtn.className = 'admin-dashboard__link';
			delBtn.style.marginLeft = '0.6rem';
			delBtn.style.color = '#dc2626';
			delBtn.textContent = 'Eliminar';
			delBtn.addEventListener('click', (e) => { e.stopPropagation(); deletePolicy(p.id_politica_pago); });

			actionsTd.appendChild(editBtn);
			actionsTd.appendChild(delBtn);

			tr.appendChild(nombreTd);
			tr.appendChild(descTd);
			tr.appendChild(estadoTd);
			tr.appendChild(creadoTd);
			tr.appendChild(actionsTd);

			tableBody.appendChild(tr);
		});
	}

	function renderPagination(meta) {
		paginationEl.innerHTML = '';
		if (!meta) return;
		const btnPrev = document.createElement('button');
		btnPrev.className = 'admin-dashboard__panel-action';
		btnPrev.textContent = 'Anterior';
		btnPrev.disabled = !meta.prev_page_url;
		btnPrev.addEventListener('click', () => loadPage(meta.current_page - 1));

		const btnNext = document.createElement('button');
		btnNext.className = 'admin-dashboard__panel-action';
		btnNext.textContent = 'Siguiente';
		btnNext.disabled = !meta.next_page_url;
		btnNext.addEventListener('click', () => loadPage(meta.current_page + 1));

		const info = document.createElement('div');
		info.style.fontSize = '0.9rem';
		info.style.color = '#6b7280';
		info.textContent = `Página ${meta.current_page} de ${meta.last_page} — ${meta.total} políticas`;

		paginationEl.appendChild(info);
		paginationEl.appendChild(btnPrev);
		paginationEl.appendChild(btnNext);
	}

	async function loadPage(page = 1) {
		lastQuery.page = page;
		try {
			const res = await fetchPolicies(lastQuery);
			renderRows(res.data || []);
			renderPagination({ current_page: res.current_page, last_page: res.last_page, prev_page_url: res.prev_page_url, next_page_url: res.next_page_url, total: res.total });
		} catch (e) {
			tableBody.innerHTML = '<tr><td colspan="5">Error cargando políticas.</td></tr>';
			console.error(e);
		}
	}

	async function openCreate() {
		editingId = null;
		modalBody.innerHTML = getFormHtml({});
		modal.style.display = 'flex';
		setTimeout(() => modal.classList.add('is-visible'), 10);
		bindFormHandlers();
	}

	async function openEdit(id) {
		editingId = id;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), { credentials: 'same-origin' });
			if (!res.ok) throw new Error('No encontrado');
			const p = await res.json();
			modalBody.innerHTML = getFormHtml(p);
			modal.style.display = 'flex';
			setTimeout(() => modal.classList.add('is-visible'), 10);
			bindFormHandlers();
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo cargar la política', type: 'error' });
		}
	}

	function closeModal() {
		modal.classList.remove('is-visible');
		setTimeout(() => {
			modal.style.display = 'none';
			modalBody.innerHTML = '';
		}, 300);
		editingId = null;
	}

	function getFormHtml(p) {
		const isEdit = !!p.id_politica_pago;
		const title = isEdit ? 'Editar política de pago' : 'Crear política de pago';
		const nombre = p.nombre || '';
		const descripcion = p.descripcion || '';
		const estado = p.estado || 'activo';

		return `
			<h2 style="margin:0 0 0.5rem 0">${title}</h2>
			<div class="policy-form__row">
				<div class="policy-form__field">
					<label for="ppf-nombre">Nombre</label>
					<input id="ppf-nombre" type="text" maxlength="150" value="${escapeAttr(nombre)}" placeholder="Nombre de la política" />
				</div>
				<div class="policy-form__field">
					<label for="ppf-estado">Estado</label>
					<select id="ppf-estado">
						<option value="activo" ${estado==='activo'?'selected':''}>Activo</option>
						<option value="inactivo" ${estado==='inactivo'?'selected':''}>Inactivo</option>
					</select>
				</div>
			</div>
			<div class="policy-form__field" style="margin-top:0.75rem;">
				<label for="ppf-descripcion">Descripción</label>
				<textarea id="ppf-descripcion" rows="5" placeholder="Describe la política de pago">${escapeHtml(descripcion)}</textarea>
			</div>

			<div class="policy-form__actions">
				${isEdit ? `
					<button id="ppf-save" class="policy-form__btn policy-form__btn--primary">Guardar cambios</button>
					<button id="ppf-delete" class="policy-form__btn policy-form__btn--danger">Eliminar</button>
				` : `
					<button id="ppf-create" class="policy-form__btn policy-form__btn--primary">Crear política</button>
				`}
				<button id="ppf-cancel" class="policy-form__btn policy-form__btn--muted">Cancelar</button>
			</div>
		`;
	}

	function bindFormHandlers() {
		const btnCreate = document.getElementById('ppf-create');
		const btnSave = document.getElementById('ppf-save');
		const btnDelete = document.getElementById('ppf-delete');
		const btnCancel = document.getElementById('ppf-cancel');

		btnCreate?.addEventListener('click', async function () {
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al crear');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Política creada correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo crear la política', type: 'error' }); }
		});

		btnSave?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Confirmar', message: '¿Deseas guardar los cambios de esta política?', confirmText: 'Guardar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'PATCH',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al guardar');
				}
				await loadPage(lastQuery.page || 1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Cambios guardados correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo guardar', type: 'error' }); }
		});

		btnDelete?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar esta política? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'DELETE',
					credentials: 'same-origin',
					headers: { 'X-CSRF-TOKEN': csrf }
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al eliminar');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Política eliminada correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo eliminar', type: 'error' }); }
		});

		btnCancel?.addEventListener('click', function () { closeModal(); });
	}

	function collectFormValues() {
		const nombre = /** @type {HTMLInputElement} */(document.getElementById('ppf-nombre')).value.trim();
		const estado = /** @type {HTMLSelectElement} */(document.getElementById('ppf-estado')).value;
		const descripcion = /** @type {HTMLTextAreaElement} */(document.getElementById('ppf-descripcion')).value;
		return { nombre, estado, descripcion };
	}

	async function deletePolicy(id) {
		const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar esta política? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
		if (!confirmed) return;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), {
				method: 'DELETE',
				credentials: 'same-origin',
				headers: { 'X-CSRF-TOKEN': csrf }
			});
			if (!res.ok) throw new Error('Error al eliminar');
			await loadPage(lastQuery.page || 1);
			await showAlertModal({ title: 'Listo', message: 'Política eliminada correctamente.' });
		} catch (e) { await showAlertModal({ title: 'Error', message: 'No se pudo eliminar', type: 'error' }); }
	}

	function escapeHtml(s) {
		if (!s) return '';
		return String(s).replace(/[&"'<>]/g, function (m) { return ({ '&':'&amp;','"':'&quot;','\'':'&#39;','<':'&lt;','>':'&gt;' })[m]; });
	}
	function escapeAttr(s) { return String(s ?? '').replace(/"/g, '&quot;'); }

	modalClose?.addEventListener('click', closeModal);
	modalOverlay?.addEventListener('click', closeModal);
	createBtn?.addEventListener('click', openCreate);

	// Wire search/filter
	let searchTimeout = null;
	searchInput?.addEventListener('input', function () {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(() => { lastQuery.q = searchInput.value.trim(); loadPage(1); }, 350);
	});
	filtroEstado?.addEventListener('change', function () { lastQuery.estado = filtroEstado.value; loadPage(1); });
	refreshBtn?.addEventListener('click', function () { loadPage(1); });

	// initial load when pago tab becomes visible
	const pagoPanel = document.querySelector('[data-politicas-panel="pago"]');
	if (pagoPanel) {
		const obsTab = new MutationObserver(function () {
			if (!pagoPanel.classList.contains('admin-dashboard__subpanel--hidden')) {
				loadPage(1);
				obsTab.disconnect();
			}
		});
		obsTab.observe(pagoPanel, { attributes: true, attributeFilter: ['class'] });
	}
});
</script>

<script>
// Configuración: Tabs switching (idiomas, características, categorías)
document.addEventListener('DOMContentLoaded', function() {
	const configTabBtns = document.querySelectorAll('[data-config-tab]');
	const configPanels = document.querySelectorAll('[data-config-panel]');

	configTabBtns.forEach(btn => {
		btn.addEventListener('click', function() {
			const targetTab = this.getAttribute('data-config-tab');
			
			// Update active tab button
			configTabBtns.forEach(b => {
				b.classList.remove('is-active');
				b.setAttribute('aria-selected', 'false');
			});
			this.classList.add('is-active');
			this.setAttribute('aria-selected', 'true');
			
			// Show corresponding panel
			configPanels.forEach(panel => {
				if (panel.getAttribute('data-config-panel') === targetTab) {
					panel.classList.remove('admin-dashboard__subpanel--hidden');
				} else {
					panel.classList.add('admin-dashboard__subpanel--hidden');
				}
			});
		});
	});
});
</script>

<script>
// Idiomas: CRUD completo
document.addEventListener('DOMContentLoaded', function () {
	const indexUrl = "{{ route('admin.idiomas.index') }}";
	const baseUrl = "{{ url('/admin/idiomas') }}";
	const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

	const tableBody = document.getElementById('idiomas-table-body');
	const searchInput = document.getElementById('idiomas-search');
	const refreshBtn = document.getElementById('idiomas-refresh');
	const createBtn = document.getElementById('idiomas-create');
	const paginationEl = document.getElementById('idiomas-pagination');
	const modal = document.getElementById('idiomas-modal');
	const modalBody = document.getElementById('idiomas-modal-body');
	const modalClose = document.getElementById('idiomas-modal-close');
	const modalOverlay = modal?.querySelector('.policy-detail-modal__overlay');

	let lastQuery = { q: '', page: 1 };
	let editingId = null;

	async function fetchItems(params = {}) {
		const url = new URL(indexUrl, window.location.origin);
		Object.keys(params).forEach(k => { if (params[k] || params[k] === 0) url.searchParams.set(k, params[k]); });
		const res = await fetch(url.toString(), { credentials: 'same-origin' });
		if (!res.ok) throw new Error('Failed to fetch');
		return res.json();
	}

	function renderRows(items) {
		tableBody.innerHTML = '';
		if (!items.length) {
			tableBody.innerHTML = '<tr><td colspan="3">No se encontraron idiomas.</td></tr>';
			return;
		}

		items.forEach(item => {
			const tr = document.createElement('tr');
			tr.style.cursor = 'pointer';
			tr.addEventListener('click', () => openEdit(item.id_idioma));

			const nombreTd = document.createElement('td');
			nombreTd.innerHTML = `<div style="font-weight:700">${escapeHtml(item.nombre || '')}</div>`;

			const creadoTd = document.createElement('td');
			try { creadoTd.textContent = new Date(item.created_at).toLocaleDateString(); } catch (_) { creadoTd.textContent = item.created_at || '-'; }

			const actionsTd = document.createElement('td');
			actionsTd.style.textAlign = 'right';
			const editBtn = document.createElement('button');
			editBtn.className = 'admin-dashboard__link';
			editBtn.textContent = 'Editar';
			editBtn.addEventListener('click', (e) => { e.stopPropagation(); openEdit(item.id_idioma); });

			const delBtn = document.createElement('button');
			delBtn.className = 'admin-dashboard__link';
			delBtn.style.marginLeft = '0.6rem';
			delBtn.style.color = '#dc2626';
			delBtn.textContent = 'Eliminar';
			delBtn.addEventListener('click', (e) => { e.stopPropagation(); deleteItem(item.id_idioma); });

			actionsTd.appendChild(editBtn);
			actionsTd.appendChild(delBtn);

			tr.appendChild(nombreTd);
			tr.appendChild(creadoTd);
			tr.appendChild(actionsTd);

			tableBody.appendChild(tr);
		});
	}

	function renderPagination(meta) {
		paginationEl.innerHTML = '';
		if (!meta) return;
		const btnPrev = document.createElement('button');
		btnPrev.className = 'admin-dashboard__panel-action';
		btnPrev.textContent = 'Anterior';
		btnPrev.disabled = !meta.prev_page_url;
		btnPrev.addEventListener('click', () => loadPage(meta.current_page - 1));

		const btnNext = document.createElement('button');
		btnNext.className = 'admin-dashboard__panel-action';
		btnNext.textContent = 'Siguiente';
		btnNext.disabled = !meta.next_page_url;
		btnNext.addEventListener('click', () => loadPage(meta.current_page + 1));

		const info = document.createElement('div');
		info.style.fontSize = '0.9rem';
		info.style.color = '#6b7280';
		info.textContent = `Página ${meta.current_page} de ${meta.last_page} — ${meta.total} idiomas`;

		paginationEl.appendChild(info);
		paginationEl.appendChild(btnPrev);
		paginationEl.appendChild(btnNext);
	}

	async function loadPage(page = 1) {
		lastQuery.page = page;
		try {
			const res = await fetchItems(lastQuery);
			renderRows(res.data || []);
			renderPagination({ current_page: res.current_page, last_page: res.last_page, prev_page_url: res.prev_page_url, next_page_url: res.next_page_url, total: res.total });
		} catch (e) {
			tableBody.innerHTML = '<tr><td colspan="3">Error cargando idiomas.</td></tr>';
			console.error(e);
		}
	}

	async function openCreate() {
		editingId = null;
		modalBody.innerHTML = getFormHtml({});
		modal.style.display = 'flex';
		setTimeout(() => modal.classList.add('is-visible'), 10);
		bindFormHandlers();
	}

	async function openEdit(id) {
		editingId = id;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), { credentials: 'same-origin' });
			if (!res.ok) throw new Error('No encontrado');
			const item = await res.json();
			modalBody.innerHTML = getFormHtml(item);
			modal.style.display = 'flex';
			setTimeout(() => modal.classList.add('is-visible'), 10);
			bindFormHandlers();
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo cargar el idioma', type: 'error' });
		}
	}

	function closeModal() {
		modal.classList.remove('is-visible');
		setTimeout(() => {
			modal.style.display = 'none';
			modalBody.innerHTML = '';
		}, 300);
		editingId = null;
	}

	function getFormHtml(item) {
		const isEdit = !!item.id_idioma;
		const title = isEdit ? 'Editar idioma' : 'Crear idioma';
		const nombre = item.nombre || '';

		return `
			<h2 style="margin:0 0 0.5rem 0">${title}</h2>
			<div class="policy-form__field">
				<label for="idiomas-nombre">Nombre del idioma</label>
				<input id="idiomas-nombre" type="text" maxlength="100" value="${escapeAttr(nombre)}" placeholder="Ej: Español, Inglés, Francés..." />
			</div>

			<div class="policy-form__actions">
				${isEdit ? `
					<button id="idiomas-save" class="policy-form__btn policy-form__btn--primary">Guardar cambios</button>
					<button id="idiomas-delete" class="policy-form__btn policy-form__btn--danger">Eliminar</button>
				` : `
					<button id="idiomas-create-btn" class="policy-form__btn policy-form__btn--primary">Crear idioma</button>
				`}
				<button id="idiomas-cancel" class="policy-form__btn policy-form__btn--muted">Cancelar</button>
			</div>
		`;
	}

	function bindFormHandlers() {
		const btnCreate = document.getElementById('idiomas-create-btn');
		const btnSave = document.getElementById('idiomas-save');
		const btnDelete = document.getElementById('idiomas-delete');
		const btnCancel = document.getElementById('idiomas-cancel');

		btnCreate?.addEventListener('click', async function () {
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al crear');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Idioma creado correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo crear el idioma', type: 'error' }); }
		});

		btnSave?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Confirmar', message: '¿Deseas guardar los cambios?', confirmText: 'Guardar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'PATCH',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al guardar');
				}
				await loadPage(lastQuery.page || 1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Cambios guardados correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo guardar', type: 'error' }); }
		});

		btnDelete?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar este idioma? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'DELETE',
					credentials: 'same-origin',
					headers: { 'X-CSRF-TOKEN': csrf }
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al eliminar');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Idioma eliminado correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo eliminar', type: 'error' }); }
		});

		btnCancel?.addEventListener('click', function () { closeModal(); });
	}

	function collectFormValues() {
		const nombre = document.getElementById('idiomas-nombre').value.trim();
		return { nombre };
	}

	async function deleteItem(id) {
		const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar este idioma? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
		if (!confirmed) return;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), {
				method: 'DELETE',
				credentials: 'same-origin',
				headers: { 'X-CSRF-TOKEN': csrf }
			});
			if (!res.ok) throw new Error('Error al eliminar');
			await loadPage(lastQuery.page || 1);
			await showAlertModal({ title: 'Listo', message: 'Idioma eliminado correctamente.' });
		} catch (e) { await showAlertModal({ title: 'Error', message: 'No se pudo eliminar', type: 'error' }); }
	}

	function escapeHtml(s) {
		if (!s) return '';
		return String(s).replace(/[&"'<>]/g, function (m) { return ({ '&':'&amp;','"':'&quot;','\'':'&#39;','<':'&lt;','>':'&gt;' })[m]; });
	}
	function escapeAttr(s) { return String(s ?? '').replace(/"/g, '&quot;'); }

	modalClose?.addEventListener('click', closeModal);
	modalOverlay?.addEventListener('click', closeModal);
	createBtn?.addEventListener('click', openCreate);

	let searchTimeout = null;
	searchInput?.addEventListener('input', function () {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(() => { lastQuery.q = searchInput.value.trim(); loadPage(1); }, 350);
	});
	refreshBtn?.addEventListener('click', function () { loadPage(1); });

	// initial load when idiomas panel becomes visible
	const idiomasPanel = document.querySelector('[data-config-panel="idiomas"]');
	if (idiomasPanel) {
		const obsTab = new MutationObserver(function () {
			if (!idiomasPanel.classList.contains('admin-dashboard__subpanel--hidden')) {
				loadPage(1);
				obsTab.disconnect();
			}
		});
		obsTab.observe(idiomasPanel, { attributes: true, attributeFilter: ['class'] });
	}
});
</script>

<script>
// Características: CRUD completo
document.addEventListener('DOMContentLoaded', function () {
	const indexUrl = "{{ route('admin.caracteristicas.index') }}";
	const baseUrl = "{{ url('/admin/caracteristicas') }}";
	const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

	const tableBody = document.getElementById('caracteristicas-table-body');
	const searchInput = document.getElementById('caracteristicas-search');
	const refreshBtn = document.getElementById('caracteristicas-refresh');
	const createBtn = document.getElementById('caracteristicas-create');
	const paginationEl = document.getElementById('caracteristicas-pagination');
	const modal = document.getElementById('caracteristicas-modal');
	const modalBody = document.getElementById('caracteristicas-modal-body');
	const modalClose = document.getElementById('caracteristicas-modal-close');
	const modalOverlay = modal?.querySelector('.policy-detail-modal__overlay');

	let lastQuery = { q: '', page: 1 };
	let editingId = null;

	async function fetchItems(params = {}) {
		const url = new URL(indexUrl, window.location.origin);
		Object.keys(params).forEach(k => { if (params[k] || params[k] === 0) url.searchParams.set(k, params[k]); });
		const res = await fetch(url.toString(), { credentials: 'same-origin' });
		if (!res.ok) throw new Error('Failed to fetch');
		return res.json();
	}

	function renderRows(items) {
		tableBody.innerHTML = '';
		if (!items.length) {
			tableBody.innerHTML = '<tr><td colspan="3">No se encontraron características.</td></tr>';
			return;
		}

		items.forEach(item => {
			const tr = document.createElement('tr');
			tr.style.cursor = 'pointer';
			tr.addEventListener('click', () => openEdit(item.id_caracteristica));

			const nombreTd = document.createElement('td');
			nombreTd.innerHTML = `<div style="font-weight:700">${escapeHtml(item.nombre || '')}</div>`;

			const creadoTd = document.createElement('td');
			try { creadoTd.textContent = new Date(item.created_at).toLocaleDateString(); } catch (_) { creadoTd.textContent = item.created_at || '-'; }

			const actionsTd = document.createElement('td');
			actionsTd.style.textAlign = 'right';
			const editBtn = document.createElement('button');
			editBtn.className = 'admin-dashboard__link';
			editBtn.textContent = 'Editar';
			editBtn.addEventListener('click', (e) => { e.stopPropagation(); openEdit(item.id_caracteristica); });

			const delBtn = document.createElement('button');
			delBtn.className = 'admin-dashboard__link';
			delBtn.style.marginLeft = '0.6rem';
			delBtn.style.color = '#dc2626';
			delBtn.textContent = 'Eliminar';
			delBtn.addEventListener('click', (e) => { e.stopPropagation(); deleteItem(item.id_caracteristica); });

			actionsTd.appendChild(editBtn);
			actionsTd.appendChild(delBtn);

			tr.appendChild(nombreTd);
			tr.appendChild(creadoTd);
			tr.appendChild(actionsTd);

			tableBody.appendChild(tr);
		});
	}

	function renderPagination(meta) {
		paginationEl.innerHTML = '';
		if (!meta) return;
		const btnPrev = document.createElement('button');
		btnPrev.className = 'admin-dashboard__panel-action';
		btnPrev.textContent = 'Anterior';
		btnPrev.disabled = !meta.prev_page_url;
		btnPrev.addEventListener('click', () => loadPage(meta.current_page - 1));

		const btnNext = document.createElement('button');
		btnNext.className = 'admin-dashboard__panel-action';
		btnNext.textContent = 'Siguiente';
		btnNext.disabled = !meta.next_page_url;
		btnNext.addEventListener('click', () => loadPage(meta.current_page + 1));

		const info = document.createElement('div');
		info.style.fontSize = '0.9rem';
		info.style.color = '#6b7280';
		info.textContent = `Página ${meta.current_page} de ${meta.last_page} — ${meta.total} características`;

		paginationEl.appendChild(info);
		paginationEl.appendChild(btnPrev);
		paginationEl.appendChild(btnNext);
	}

	async function loadPage(page = 1) {
		lastQuery.page = page;
		try {
			const res = await fetchItems(lastQuery);
			renderRows(res.data || []);
			renderPagination({ current_page: res.current_page, last_page: res.last_page, prev_page_url: res.prev_page_url, next_page_url: res.next_page_url, total: res.total });
		} catch (e) {
			tableBody.innerHTML = '<tr><td colspan="3">Error cargando características.</td></tr>';
			console.error(e);
		}
	}

	async function openCreate() {
		editingId = null;
		modalBody.innerHTML = getFormHtml({});
		modal.style.display = 'flex';
		setTimeout(() => modal.classList.add('is-visible'), 10);
		bindFormHandlers();
	}

	async function openEdit(id) {
		editingId = id;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), { credentials: 'same-origin' });
			if (!res.ok) throw new Error('No encontrado');
			const item = await res.json();
			modalBody.innerHTML = getFormHtml(item);
			modal.style.display = 'flex';
			setTimeout(() => modal.classList.add('is-visible'), 10);
			bindFormHandlers();
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo cargar la característica', type: 'error' });
		}
	}

	function closeModal() {
		modal.classList.remove('is-visible');
		setTimeout(() => {
			modal.style.display = 'none';
			modalBody.innerHTML = '';
		}, 300);
		editingId = null;
	}

	function getFormHtml(item) {
		const isEdit = !!item.id_caracteristica;
		const title = isEdit ? 'Editar característica' : 'Crear característica';
		const nombre = item.nombre || '';

		return `
			<h2 style="margin:0 0 0.5rem 0">${title}</h2>
			<div class="policy-form__field">
				<label for="caracteristicas-nombre">Nombre de la característica</label>
				<input id="caracteristicas-nombre" type="text" maxlength="100" value="${escapeAttr(nombre)}" placeholder="Ej: WiFi, Piscina, Estacionamiento..." />
			</div>

			<div class="policy-form__actions">
				${isEdit ? `
					<button id="caracteristicas-save" class="policy-form__btn policy-form__btn--primary">Guardar cambios</button>
					<button id="caracteristicas-delete" class="policy-form__btn policy-form__btn--danger">Eliminar</button>
				` : `
					<button id="caracteristicas-create-btn" class="policy-form__btn policy-form__btn--primary">Crear característica</button>
				`}
				<button id="caracteristicas-cancel" class="policy-form__btn policy-form__btn--muted">Cancelar</button>
			</div>
		`;
	}

	function bindFormHandlers() {
		const btnCreate = document.getElementById('caracteristicas-create-btn');
		const btnSave = document.getElementById('caracteristicas-save');
		const btnDelete = document.getElementById('caracteristicas-delete');
		const btnCancel = document.getElementById('caracteristicas-cancel');

		btnCreate?.addEventListener('click', async function () {
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al crear');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Característica creada correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo crear la característica', type: 'error' }); }
		});

		btnSave?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Confirmar', message: '¿Deseas guardar los cambios?', confirmText: 'Guardar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'PATCH',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al guardar');
				}
				await loadPage(lastQuery.page || 1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Cambios guardados correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo guardar', type: 'error' }); }
		});

		btnDelete?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar esta característica? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'DELETE',
					credentials: 'same-origin',
					headers: { 'X-CSRF-TOKEN': csrf }
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al eliminar');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Característica eliminada correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo eliminar', type: 'error' }); }
		});

		btnCancel?.addEventListener('click', function () { closeModal(); });
	}

	function collectFormValues() {
		const nombre = document.getElementById('caracteristicas-nombre').value.trim();
		return { nombre };
	}

	async function deleteItem(id) {
		const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar esta característica? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
		if (!confirmed) return;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), {
				method: 'DELETE',
				credentials: 'same-origin',
				headers: { 'X-CSRF-TOKEN': csrf }
			});
			if (!res.ok) throw new Error('Error al eliminar');
			await loadPage(lastQuery.page || 1);
			await showAlertModal({ title: 'Listo', message: 'Característica eliminada correctamente.' });
		} catch (e) { await showAlertModal({ title: 'Error', message: 'No se pudo eliminar', type: 'error' }); }
	}

	function escapeHtml(s) {
		if (!s) return '';
		return String(s).replace(/[&"'<>]/g, function (m) { return ({ '&':'&amp;','"':'&quot;','\'':'&#39;','<':'&lt;','>':'&gt;' })[m]; });
	}
	function escapeAttr(s) { return String(s ?? '').replace(/"/g, '&quot;'); }

	modalClose?.addEventListener('click', closeModal);
	modalOverlay?.addEventListener('click', closeModal);
	createBtn?.addEventListener('click', openCreate);

	let searchTimeout = null;
	searchInput?.addEventListener('input', function () {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(() => { lastQuery.q = searchInput.value.trim(); loadPage(1); }, 350);
	});
	refreshBtn?.addEventListener('click', function () { loadPage(1); });

	// initial load when caracteristicas panel becomes visible
	const caracteristicasPanel = document.querySelector('[data-config-panel="caracteristicas"]');
	if (caracteristicasPanel) {
		const obsTab = new MutationObserver(function () {
			if (!caracteristicasPanel.classList.contains('admin-dashboard__subpanel--hidden')) {
				loadPage(1);
				obsTab.disconnect();
			}
		});
		obsTab.observe(caracteristicasPanel, { attributes: true, attributeFilter: ['class'] });
	}
});
</script>

<script>
// Categorías: CRUD completo
document.addEventListener('DOMContentLoaded', function () {
	const indexUrl = "{{ route('admin.categorias.index') }}";
	const baseUrl = "{{ url('/admin/categorias') }}";
	const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

	const tableBody = document.getElementById('categorias-table-body');
	const searchInput = document.getElementById('categorias-search');
	const refreshBtn = document.getElementById('categorias-refresh');
	const createBtn = document.getElementById('categorias-create');
	const paginationEl = document.getElementById('categorias-pagination');
	const modal = document.getElementById('categorias-modal');
	const modalBody = document.getElementById('categorias-modal-body');
	const modalClose = document.getElementById('categorias-modal-close');
	const modalOverlay = modal?.querySelector('.policy-detail-modal__overlay');

	let lastQuery = { q: '', page: 1 };
	let editingId = null;

	async function fetchItems(params = {}) {
		const url = new URL(indexUrl, window.location.origin);
		Object.keys(params).forEach(k => { if (params[k] || params[k] === 0) url.searchParams.set(k, params[k]); });
		const res = await fetch(url.toString(), { credentials: 'same-origin' });
		if (!res.ok) throw new Error('Failed to fetch');
		return res.json();
	}

	function renderRows(items) {
		tableBody.innerHTML = '';
		if (!items.length) {
			tableBody.innerHTML = '<tr><td colspan="4">No se encontraron categorías.</td></tr>';
			return;
		}

		items.forEach(item => {
			const tr = document.createElement('tr');
			tr.style.cursor = 'pointer';
			tr.addEventListener('click', () => openEdit(item.id_categoria));

			const nombreTd = document.createElement('td');
			nombreTd.innerHTML = `<div style="font-weight:700">${escapeHtml(item.nombre || '')}</div>`;

			const descTd = document.createElement('td');
			const shortDesc = (item.descripcion || '').substring(0, 60) + ((item.descripcion || '').length > 60 ? '...' : '');
			descTd.textContent = shortDesc || '-';
			descTd.style.fontSize = '0.9rem';
			descTd.style.color = '#64748b';

			const creadoTd = document.createElement('td');
			try { creadoTd.textContent = new Date(item.created_at).toLocaleDateString(); } catch (_) { creadoTd.textContent = item.created_at || '-'; }

			const actionsTd = document.createElement('td');
			actionsTd.style.textAlign = 'right';
			const editBtn = document.createElement('button');
			editBtn.className = 'admin-dashboard__link';
			editBtn.textContent = 'Editar';
			editBtn.addEventListener('click', (e) => { e.stopPropagation(); openEdit(item.id_categoria); });

			const delBtn = document.createElement('button');
			delBtn.className = 'admin-dashboard__link';
			delBtn.style.marginLeft = '0.6rem';
			delBtn.style.color = '#dc2626';
			delBtn.textContent = 'Eliminar';
			delBtn.addEventListener('click', (e) => { e.stopPropagation(); deleteItem(item.id_categoria); });

			actionsTd.appendChild(editBtn);
			actionsTd.appendChild(delBtn);

			tr.appendChild(nombreTd);
			tr.appendChild(descTd);
			tr.appendChild(creadoTd);
			tr.appendChild(actionsTd);

			tableBody.appendChild(tr);
		});
	}

	function renderPagination(meta) {
		paginationEl.innerHTML = '';
		if (!meta) return;
		const btnPrev = document.createElement('button');
		btnPrev.className = 'admin-dashboard__panel-action';
		btnPrev.textContent = 'Anterior';
		btnPrev.disabled = !meta.prev_page_url;
		btnPrev.addEventListener('click', () => loadPage(meta.current_page - 1));

		const btnNext = document.createElement('button');
		btnNext.className = 'admin-dashboard__panel-action';
		btnNext.textContent = 'Siguiente';
		btnNext.disabled = !meta.next_page_url;
		btnNext.addEventListener('click', () => loadPage(meta.current_page + 1));

		const info = document.createElement('div');
		info.style.fontSize = '0.9rem';
		info.style.color = '#6b7280';
		info.textContent = `Página ${meta.current_page} de ${meta.last_page} — ${meta.total} categorías`;

		paginationEl.appendChild(info);
		paginationEl.appendChild(btnPrev);
		paginationEl.appendChild(btnNext);
	}

	async function loadPage(page = 1) {
		lastQuery.page = page;
		try {
			const res = await fetchItems(lastQuery);
			renderRows(res.data || []);
			renderPagination({ current_page: res.current_page, last_page: res.last_page, prev_page_url: res.prev_page_url, next_page_url: res.next_page_url, total: res.total });
		} catch (e) {
			tableBody.innerHTML = '<tr><td colspan="4">Error cargando categorías.</td></tr>';
			console.error(e);
		}
	}

	async function openCreate() {
		editingId = null;
		modalBody.innerHTML = getFormHtml({});
		modal.style.display = 'flex';
		setTimeout(() => modal.classList.add('is-visible'), 10);
		bindFormHandlers();
	}

	async function openEdit(id) {
		editingId = id;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), { credentials: 'same-origin' });
			if (!res.ok) throw new Error('No encontrado');
			const item = await res.json();
			modalBody.innerHTML = getFormHtml(item);
			modal.style.display = 'flex';
			setTimeout(() => modal.classList.add('is-visible'), 10);
			bindFormHandlers();
		} catch (e) {
			await showAlertModal({ title: 'Error', message: 'No se pudo cargar la categoría', type: 'error' });
		}
	}

	function closeModal() {
		modal.classList.remove('is-visible');
		setTimeout(() => {
			modal.style.display = 'none';
			modalBody.innerHTML = '';
		}, 300);
		editingId = null;
	}

	function getFormHtml(item) {
		const isEdit = !!item.id_categoria;
		const title = isEdit ? 'Editar categoría' : 'Crear categoría';
		const nombre = item.nombre || '';
		const descripcion = item.descripcion || '';

		return `
			<h2 style="margin:0 0 0.5rem 0">${title}</h2>
			<div class="policy-form__field">
				<label for="categorias-nombre">Nombre de la categoría</label>
				<input id="categorias-nombre" type="text" maxlength="100" value="${escapeAttr(nombre)}" placeholder="Ej: Casas, Apartamentos, Cabañas..." />
			</div>
			<div class="policy-form__field" style="margin-top:0.75rem;">
				<label for="categorias-descripcion">Descripción</label>
				<textarea id="categorias-descripcion" rows="4" placeholder="Describe la categoría">${escapeHtml(descripcion)}</textarea>
			</div>

			<div class="policy-form__actions">
				${isEdit ? `
					<button id="categorias-save" class="policy-form__btn policy-form__btn--primary">Guardar cambios</button>
					<button id="categorias-delete" class="policy-form__btn policy-form__btn--danger">Eliminar</button>
				` : `
					<button id="categorias-create-btn" class="policy-form__btn policy-form__btn--primary">Crear categoría</button>
				`}
				<button id="categorias-cancel" class="policy-form__btn policy-form__btn--muted">Cancelar</button>
			</div>
		`;
	}

	function bindFormHandlers() {
		const btnCreate = document.getElementById('categorias-create-btn');
		const btnSave = document.getElementById('categorias-save');
		const btnDelete = document.getElementById('categorias-delete');
		const btnCancel = document.getElementById('categorias-cancel');

		btnCreate?.addEventListener('click', async function () {
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al crear');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Categoría creada correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo crear la categoría', type: 'error' }); }
		});

		btnSave?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Confirmar', message: '¿Deseas guardar los cambios?', confirmText: 'Guardar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			const payload = collectFormValues();
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'PATCH',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
					body: JSON.stringify(payload)
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al guardar');
				}
				await loadPage(lastQuery.page || 1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Cambios guardados correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo guardar', type: 'error' }); }
		});

		btnDelete?.addEventListener('click', async function () {
			if (!editingId) return;
			const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar esta categoría? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
			if (!confirmed) return;
			try {
				const res = await fetch(baseUrl + '/' + encodeURIComponent(editingId), {
					method: 'DELETE',
					credentials: 'same-origin',
					headers: { 'X-CSRF-TOKEN': csrf }
				});
				if (!res.ok) {
					const data = await res.json().catch(() => ({}));
					throw new Error(data.message || 'Error al eliminar');
				}
				await loadPage(1);
				closeModal();
				await showAlertModal({ title: 'Listo', message: 'Categoría eliminada correctamente.' });
			} catch (e) { await showAlertModal({ title: 'Error', message: e.message || 'No se pudo eliminar', type: 'error' }); }
		});

		btnCancel?.addEventListener('click', function () { closeModal(); });
	}

	function collectFormValues() {
		const nombre = document.getElementById('categorias-nombre').value.trim();
		const descripcion = document.getElementById('categorias-descripcion').value;
		return { nombre, descripcion };
	}

	async function deleteItem(id) {
		const confirmed = await showConfirmModal({ title: 'Eliminar', message: '¿Eliminar esta categoría? Esta acción no se puede deshacer.', confirmText: 'Eliminar', cancelText: 'Cancelar' });
		if (!confirmed) return;
		try {
			const res = await fetch(baseUrl + '/' + encodeURIComponent(id), {
				method: 'DELETE',
				credentials: 'same-origin',
				headers: { 'X-CSRF-TOKEN': csrf }
			});
			if (!res.ok) throw new Error('Error al eliminar');
			await loadPage(lastQuery.page || 1);
			await showAlertModal({ title: 'Listo', message: 'Categoría eliminada correctamente.' });
		} catch (e) { await showAlertModal({ title: 'Error', message: 'No se pudo eliminar', type: 'error' }); }
	}

	function escapeHtml(s) {
		if (!s) return '';
		return String(s).replace(/[&"'<>]/g, function (m) { return ({ '&':'&amp;','"':'&quot;','\'':'&#39;','<':'&lt;','>':'&gt;' })[m]; });
	}
	function escapeAttr(s) { return String(s ?? '').replace(/"/g, '&quot;'); }

	modalClose?.addEventListener('click', closeModal);
	modalOverlay?.addEventListener('click', closeModal);
	createBtn?.addEventListener('click', openCreate);

	let searchTimeout = null;
	searchInput?.addEventListener('input', function () {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(() => { lastQuery.q = searchInput.value.trim(); loadPage(1); }, 350);
	});
	refreshBtn?.addEventListener('click', function () { loadPage(1); });

	// initial load when categorias panel becomes visible
	const categoriasPanel = document.querySelector('[data-config-panel="categorias"]');
	if (categoriasPanel) {
		const obsTab = new MutationObserver(function () {
			if (!categoriasPanel.classList.contains('admin-dashboard__subpanel--hidden')) {
				loadPage(1);
				obsTab.disconnect();
			}
		});
		obsTab.observe(categoriasPanel, { attributes: true, attributeFilter: ['class'] });
	}
});
</script>
@endpush
