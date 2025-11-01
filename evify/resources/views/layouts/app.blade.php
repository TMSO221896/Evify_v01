<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Evify'))</title>
    {{-- Use Vite to include compiled CSS/JS. Ensure you run `npm install` and `npm run dev` or `npm run build`. --}}
    @if (file_exists(public_path('build')))
        {{-- In production/build the manifest is present --}}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        {{-- Dev: still use @vite so dev server can serve assets if running --}}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        [data-profile-menu-panel] {
            transform: translateY(-0.25rem) scale(0.97);
            opacity: 0;
            pointer-events: none;
            transition: transform 0.18s ease, opacity 0.18s ease;
            transform-origin: top right;
        }

        [data-profile-menu-panel].is-open {
            transform: translateY(0) scale(1);
            opacity: 1;
            pointer-events: auto;
        }

        [data-profile-menu-panel].is-closed {
            transform: translateY(-0.25rem) scale(0.97);
            opacity: 0;
            pointer-events: none;
        }
    </style>
    <style>
        /* Favorite heart styles and animation */
    .fav-btn { position: relative; will-change: transform; }
    /* Increase tappable area for mobile */
    @media (max-width: 768px){
        .fav-btn { height: 44px; width:44px; }
        .fav-btn svg { height:20px; width:20px; }
        [data-mobile-profile-toggle] { height:40px; width:40px; }
        #mobile-profile-panel a, #mobile-profile-panel button { padding: 12px; }
    }
    .fav-btn svg { display: block; }
    /* Single shared heart shape: outlined by stroke when idle, filled when .is-fav */
    .fav-btn .heart-shape { stroke: currentColor; stroke-width: 1.5; stroke-linecap: round; stroke-linejoin: round; fill: transparent; transition: fill .18s ease, transform .22s ease, opacity .18s ease; transform-origin: center; }
    .fav-btn.is-fav .heart-shape { fill: currentColor; transform: scale(1); }
    /* subtle scale for the idle-to-active transition */
    .fav-btn .heart-shape { transform: scale(0.98); }
    @keyframes fav-pop { 0% { transform: scale(1); } 30% { transform: scale(1.18); } 60% { transform: scale(0.96); } 100% { transform: scale(1); } }
    .fav-btn.pop { animation: fav-pop .36s cubic-bezier(.2,.9,.2,1); }
    /* Show a thin, modern horizontal scrollbar for carousels */
    .show-scrollbar { scrollbar-width: thin; scrollbar-color: rgba(0,0,0,0.16) transparent; }
    .show-scrollbar::-webkit-scrollbar { height: 10px; }
    .show-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .show-scrollbar::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.12); border-radius: 9999px; }
    .show-scrollbar:hover::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.18); }
    </style>
    @stack('styles')
</head>
<body class="@if(View::hasSection('hide_nav')) min-h-screen bg-gray-50 text-gray-800 @else min-h-screen bg-gradient-to-br from-indigo-50 via-white to-purple-50 text-gray-800 @endif">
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

    @if (! View::hasSection('hide_nav'))
        <nav class="bg-white border-b border-gray-200/70 shadow-[0_8px_24px_-8px_rgba(2,6,23,0.25)] sticky top-0 z-50 relative">
            <div class="max-w-7xl mx-auto pl-5 pr-2 lg:pr-24 py-3">
                <div class="flex items-center justify-between gap-4">
                    <a href="{{ route('evify') }}" class="flex items-center gap-3 flex-shrink-0">
                        @if (file_exists(public_path('images/logo.png')))
                            <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'Evify') }}" class="h-20 w-auto" />
                        @else
                            <div class="text-3xl font-semibold">{{ config('app.name', 'Evify') }}</div>
                        @endif
                    </a>

                    <!-- Mobile search toggle (visible on small screens) -->
                    <button id="mobile-search-toggle" class="lg:hidden inline-flex items-center p-2 rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100 ml-2" aria-label="Buscar">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                    </button>

                    <!-- Mobile search overlay (cloned form inserted here by JS) -->
                    <div id="mobile-search-overlay" class="hidden fixed inset-0 z-50 bg-white overflow-auto">
                        <div class="p-4 border-b flex items-center gap-3">
                            <button id="mobile-search-close" class="p-2 rounded-md text-gray-600 hover:bg-gray-100" aria-label="Cerrar búsqueda">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                            <div class="text-lg font-semibold">Buscar servicios</div>
                        </div>
                        <div id="mobile-search-container" class="p-4"></div>
                    </div>

                    {{-- Desktop: Dashboard Navigation Tabs --}}
                    @if (View::hasSection('header_search'))
                        <div class="hidden md:flex flex-1 justify-center">
                            @yield('header_search')
                        </div>
                    @elseif (View::hasSection('dashboard_tabs'))
                        <div class="hidden lg:flex flex-1 justify-center">
                            @yield('dashboard_tabs')
                        </div>
                    @else
                        <div class="hidden md:flex items-center gap-4 ml-6">
                            @if ($user && $availableRoles->contains('administrador'))
                                <a href="{{ route('dashboard.admin') }}" class="text-sm text-gray-600 hover:text-gray-900">Panel admin</a>
                            @endif
                        </div>
                    @endif

                    {{-- Desktop: Profile Menu --}}
                    <div class="hidden lg:flex items-center gap-4 flex-shrink-0 lg:absolute lg:right-3 lg:top-1/2 lg:-translate-y-1/2">
                        @php
                            $messagesUrl = route('login');
                            if (auth()->check()) {
                                if (session('active_role') === 'proveedor') {
                                    $messagesUrl = route('dashboard.proveedor', ['open' => 'mensajes']);
                                } else {
                                    $messagesUrl = route('dashboard.anfitrion', ['open' => 'mensajes']);
                                }
                            }
                        @endphp
                        <!-- Notification bell + dropdown (only for authenticated users) -->
                        @auth
                        <div class="relative" id="notification-wrapper">
                            <button id="notification-bell" class="relative p-2 rounded-md hover:bg-gray-100 transition" title="Notificaciones" aria-label="Notificaciones">
                                <svg class="h-5 w-5 text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0h6z" />
                                </svg>
                                <span id="notification-badge" class="hidden absolute -top-1 -right-1 bg-red-600 text-white text-xs leading-none rounded-full px-1.5 py-0.5">0</span>
                            </button>

                            <div id="notification-dropdown" class="absolute right-0 mt-2 w-96 max-w-[92vw] rounded-2xl border border-gray-100 bg-white shadow-2xl shadow-black/8 hidden z-50">
                                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100">
                                    <div class="flex items-center gap-3">
                                        <strong class="text-sm">Notificaciones</strong>
                                        <span id="notification-dropdown-count" class="text-xs text-gray-500"></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button id="notification-clear-all" class="text-xs text-gray-500 hover:text-gray-700">Limpiar todo</button>
                                        <button id="notification-close" class="text-gray-400 hover:text-gray-600" aria-label="Cerrar">✕</button>
                                    </div>
                                </div>
                                <div id="notification-list" class="max-h-72 overflow-auto show-scrollbar p-2"></div>
                                <div class="px-3 py-2 text-center text-xs text-gray-500">Mostrar más en el panel de mensajes</div>
                            </div>
                        </div>
                        @endauth
                    @auth
                        <div class="relative" data-profile-menu-wrapper>
                            <button type="button" class="flex items-center gap-2 rounded-full border border-transparent px-2 py-1 transition hover:border-gray-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300" data-profile-menu-toggle>
                                <span class="hidden sm:flex flex-col items-end text-sm leading-tight">
                                    @php
                                        $displayName = $user->name;
                                        if ($activeRole === 'proveedor' && $user->perfilProveedor && $user->perfilProveedor->empresa) {
                                            $displayName = $user->perfilProveedor->empresa;
                                        }
                                    @endphp
                                    <span class="font-medium text-gray-800">{{ $displayName }}</span>
                                    @if ($activeRole && isset($roleLabels[$activeRole]))
                                        <span class="text-xs text-gray-500">Modo {{ $roleLabels[$activeRole] }}</span>
                                    @endif
                                </span>
                                <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-indigo-100 via-indigo-200 to-indigo-300 text-indigo-800 text-sm font-semibold shadow-sm ring-1 ring-white/60">
                                    {{ $initials ?: 'EV' }}
                                </span>
                                <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
                                </svg>
                            </button>

                            <div class="absolute right-0 mt-3 w-72 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl shadow-black/10 is-closed hidden" data-profile-menu-panel>
                                <div class="bg-gradient-to-br from-indigo-50 to-white px-5 py-4">
                                    @php
                                        $panelEmpresa = $user->perfilProveedor?->empresa ?? null;
                                    @endphp
                                    @if ($activeRole === 'proveedor' && $panelEmpresa)
                                        <p class="text-sm font-semibold text-gray-900 leading-tight">{{ $panelEmpresa }}</p>
                                    @else
                                        <p class="text-sm font-semibold text-gray-900 leading-tight">{{ $user->name }}</p>
                                    @endif
                                    <p class="text-xs text-gray-500 truncate">{{ $user->email }}</p>
                                    @if ($activeRole && isset($roleLabels[$activeRole]))
                                        <span class="mt-3 inline-flex items-center gap-1 rounded-full bg-indigo-100 px-3 py-1 text-xs font-medium text-indigo-700">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 4.5l5.5 5.5-5.5 5.5" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10h11" />
                                            </svg>
                                            Modo actual: {{ $roleLabels[$activeRole] }}
                                        </span>
                                    @endif
                                </div>

                                <div class="space-y-3 px-3 py-3">
                                    @if ($ctaAction && $ctaTargetRole)
                                        @if ($ctaAction === 'switch')
                                            <form method="POST" action="{{ route('role.switch') }}">
                                                @csrf
                                                <input type="hidden" name="role" value="{{ $ctaTargetRole }}">
                                                <button type="submit" class="flex w-full items-center justify-between rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300">
                                                    <span class="flex items-center gap-2">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8m0 0l-3-3m3 3l-3 3M16 17H8m0 0l3 3m-3-3l3-3" />
                                                        </svg>
                                                        Cambiar a: {{ $roleLabels[$ctaTargetRole] ?? ucfirst($ctaTargetRole) }}
                                                    </span>
                                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M5 10a1 1 0 011-1h6.586l-1.293-1.293a1 1 0 111.414-1.414l3 3a1 1 0 010 1.414l-3 3a1 1 0 11-1.414-1.414L12.586 11H6a1 1 0 01-1-1z" clip-rule="evenodd" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @elseif ($ctaAction === 'activate')
                                                <form method="POST" action="{{ route('role.activate.request') }}">
                                                    @csrf
                                                    <input type="hidden" name="role" value="{{ $ctaTargetRole }}">
                                                    <button type="submit" class="flex w-full items-center justify-between rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-amber-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-200">
                                                        <span class="flex items-center gap-2">
                                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                                            </svg>
                                                            Activar modo: {{ $roleLabels[$ctaTargetRole] ?? ucfirst($ctaTargetRole) }}
                                                        </span>
                                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.536-9.95a.75.75 0 00-1.06-1.06L9 10.465 7.525 8.99a.75.75 0 00-1.06 1.06l2.005 2.006a.75.75 0 001.06 0l4.006-4.006z" clip-rule="evenodd" />
                                                        </svg>
                                                    </button>
                                                </form>
                                        @endif
                                    @elseif (! $hasAnfitrion && ! $hasProveedor)
                                        <p class="rounded-xl bg-gray-50 px-4 py-3 text-xs text-gray-500">
                                            Aún no tienes modos disponibles. Solicita un rol para comenzar.
                                        </p>
                                    @endif

                                    @if ($activeRole === 'anfitrion')
                                        <div class="space-y-1 rounded-2xl bg-white/80 p-2 shadow-sm ring-1 ring-gray-100">
                                            <a href="{{ route('favoritos.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-indigo-50 hover:text-indigo-700">
                                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-500">
                                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 20.5l-6.364-6.364a4.5 4.5 0 116.364-6.364A4.5 4.5 0 1118.364 14L12 20.5z" />
                                                    </svg>
                                                </span>
                                                Favoritos
                                                <svg class="ml-auto h-4 w-4 text-indigo-400" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L9.586 11 7.293 8.707a1 1 0 111.414-1.414L12 10.586l3.293-3.293a1 1 0 111.414 1.414L13.414 11l2.293 2.293a1 1 0 01-1.414 1.414L12 12.414l-3.293 3.293a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </a>
                                            <a href="{{ route('dashboard.anfitrion') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-indigo-50 hover:text-indigo-700">
                                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-500">
                                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 20.25a8.25 8.25 0 0115 0" />
                                                    </svg>
                                                </span>
                                                Mi perfil
                                                <svg class="ml-auto h-4 w-4 text-indigo-400" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L9.586 11 7.293 8.707a1 1 0 111.414-1.414L12 10.586l3.293-3.293a1 1 0 111.414 1.414L13.414 11l2.293 2.293a1 1 0 01-1.414 1.414L12 12.414l-3.293 3.293a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </a>
                                        </div>
                                    @elseif ($activeRole === 'proveedor')
                                        <div class="space-y-1 rounded-2xl bg-white/80 p-2 shadow-sm ring-1 ring-gray-100">
                                            <a href="{{ route('dashboard.proveedor') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-emerald-50 hover:text-emerald-700">
                                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-500">
                                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h10m-10 4h10" />
                                                    </svg>
                                                </span>
                                                Panel de gestión
                                                <svg class="ml-auto h-4 w-4 text-emerald-400" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L9.586 11 7.293 8.707a1 1 0 111.414-1.414L12 10.586l3.293-3.293a1 1 0 111.414 1.414L13.414 11l2.293 2.293a1 1 0 01-1.414 1.414L12 12.414l-3.293 3.293a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </a>
                                        </div>
                                    @endif

                                    @if ($hasAnfitrion || $hasProveedor)
                                        <div class="flex flex-wrap items-center gap-2 rounded-2xl bg-white px-3 py-2 text-xs font-medium text-gray-600 shadow-sm ring-1 ring-gray-100">
                                            <span class="text-[11px] uppercase tracking-wider text-gray-400">Roles activos</span>
                                            @if ($hasAnfitrion)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs text-indigo-600">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 4l9 6.5v9a.5.5 0 01-.5.5H3.5a.5.5 0 01-.5-.5v-9z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 21V12h6v9" />
                                                    </svg>
                                                    Anfitrión
                                                </span>
                                            @endif
                                            @if ($hasProveedor)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs text-emerald-600">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 20h17M4 16l3-9h10l3 9M9 16v-4m6 4v-4" />
                                                    </svg>
                                                    Proveedor
                                                </span>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="space-y-1 rounded-2xl bg-gray-50/60 p-2">
                                        <a href="{{ route('settings.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-white hover:text-indigo-600">
                                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                                                <svg class="h-5 w-5 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.297.07 2.573-1.065z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </span>
                                            Configuración
                                            <svg class="ml-auto h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 8l3 3 3-3" />
                                            </svg>
                                        </a>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-red-600 transition hover:bg-white">
                                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white shadow-sm ring-1 ring-red-100">
                                                    <svg class="h-5 w-5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3m12 0l-3 3m3-3l-3-3" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5V4a1 1 0 011-1h9a1 1 0 011 1v16a1 1 0 01-1 1h-9a1 1 0 01-1-1v-1" />
                                                    </svg>
                                                </span>
                                                Cerrar sesión
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-3">
                            <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 text-white text-sm font-semibold shadow hover:opacity-95 transition">Iniciar sesión</a>
                            <a href="{{ route('register') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-white text-indigo-700 border border-indigo-200 text-sm font-semibold shadow hover:bg-indigo-50 hover:text-indigo-900 transition">Registrarse</a>
                        </div>
                    @endauth
                    </div>

                    {{-- Mobile: Profile Avatar Only --}}
                    <div class="flex lg:hidden items-center gap-3">
                        @auth
                            {{-- Mobile Profile Avatar (compact) --}}
                            <a href="#" data-mobile-profile-toggle class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-indigo-100 via-indigo-200 to-indigo-300 text-indigo-800 text-xs font-semibold shadow-sm ring-1 ring-white/60">
                                {{ $initials ?: 'EV' }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 text-white text-sm font-semibold shadow hover:opacity-95 transition">Iniciar sesión</a>
                            <a href="{{ route('register') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-white text-indigo-700 border border-indigo-200 text-sm font-semibold shadow hover:bg-indigo-50 hover:text-indigo-900 transition">Registrarse</a>
                        @endauth
                    </div>
                </div>

                {{-- Mobile Menu Panel (Profile dropdown for mobile) --}}
                @auth
                <div class="hidden lg:hidden" id="mobile-profile-panel">
                    <div class="px-2 pt-4 pb-3 space-y-3 border-t border-gray-200">
                        {{-- User Info --}}
                        <div class="px-3 py-3 bg-gradient-to-br from-indigo-50 to-white rounded-xl">
                            @php $mobileDisplay = $user->name; if ($activeRole === 'proveedor' && $user->perfilProveedor && $user->perfilProveedor->empresa) { $mobileDisplay = $user->perfilProveedor->empresa; } @endphp
                            <p class="text-sm font-semibold text-gray-900">{{ $mobileDisplay }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ $user->email }}</p>
                            @if ($activeRole && isset($roleLabels[$activeRole]))
                                <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-medium text-indigo-700">
                                    Modo {{ $roleLabels[$activeRole] }}
                                </span>
                            @endif
                        </div>

                        {{-- Role Switch/Activate Button --}}
                        @if ($ctaAction && $ctaTargetRole)
                            @if ($ctaAction === 'switch')
                                <form method="POST" action="{{ route('role.switch') }}">
                                    @csrf
                                    <input type="hidden" name="role" value="{{ $ctaTargetRole }}">
                                    <button type="submit" class="flex w-full items-center justify-between rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-500">
                                        <span class="flex items-center gap-2">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8m0 0l-3-3m3 3l-3 3M16 17H8m0 0l3 3m-3-3l3-3" />
                                            </svg>
                                            Cambiar a: {{ $roleLabels[$ctaTargetRole] ?? ucfirst($ctaTargetRole) }}
                                        </span>
                                    </button>
                                </form>
                            @elseif ($ctaAction === 'activate')
                                <form method="POST" action="{{ route('role.activate.request') }}">
                                    @csrf
                                    <input type="hidden" name="role" value="{{ $ctaTargetRole }}">
                                    <button type="submit" class="flex w-full items-center justify-between rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-amber-400">
                                        <span class="flex items-center gap-2">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                            </svg>
                                            Activar: {{ $roleLabels[$ctaTargetRole] ?? ucfirst($ctaTargetRole) }}
                                        </span>
                                    </button>
                                </form>
                            @endif
                        @endif

                        {{-- Settings & Logout --}}
                        <div class="space-y-1 pt-3 border-t border-gray-200">
                            <a href="{{ route('settings.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.297.07 2.573-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                Configuración
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3m12 0l-3 3m3-3l-3-3" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5V4a1 1 0 011-1h9a1 1 0 011 1v16a1 1 0 01-1 1h-9a1 1 0 01-1-1v-1" />
                                    </svg>
                                    Cerrar sesión
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @endauth
            </div>

            {{-- Mobile: Bottom Dock Navigation (only on dashboard pages) --}}
            @hasSection('dashboard_tabs')
            <div class="lg:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-lg border-t border-gray-200 shadow-[0_-4px_16px_-4px_rgba(0,0,0,0.1)] z-50 pb-safe">
                <div class="flex items-center justify-around px-2 py-2">
                    @yield('dashboard_tabs')
                </div>
            </div>
            @endif
        </nav>
    @endif

    <main class="@yield('main_class', 'min-h-[70vh] max-w-4xl mx-auto px-4 py-10')">
        @yield('content')
    </main>
    {{-- Modals injected by pages --}}
    @yield('modals')
    <script>
        // Notifications bell + dropdown: fetch unread count, render dropdown and actions
        (function(){
            const bell = document.getElementById('notification-bell');
            const badge = document.getElementById('notification-badge');
            const wrapper = document.getElementById('notification-wrapper');
            const dropdown = document.getElementById('notification-dropdown');
            const listEl = document.getElementById('notification-list');
            const clearBtn = document.getElementById('notification-clear-all');
            const closeBtn = document.getElementById('notification-close');
            const dropdownCount = document.getElementById('notification-dropdown-count');
            const messagesUrl = @json($messagesUrl ?? route('login'));
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (!bell || !badge || !wrapper || !dropdown || !listEl) return;

            let isOpen = false;

            async function updateUnread(){
                try{
                    const res = await fetch('/notificaciones/unread-count', { credentials: 'same-origin' });
                    if (!res.ok) return;
                    const json = await res.json();
                    const n = parseInt(json.unread || 0, 10);
                    if (n > 0){ badge.textContent = n > 99 ? '99+' : String(n); badge.classList.remove('hidden'); }
                    else { badge.classList.add('hidden'); }
                    if (dropdownCount) dropdownCount.textContent = n ? `· ${n}` : '';
                }catch(e){ /* ignore transient errors */ }
            }

            async function fetchNotifications(){
                try{
                    const res = await fetch('/notificaciones', { credentials: 'same-origin' });
                    if (!res.ok) return [];
                    const json = await res.json();
                    return json.notificaciones || [];
                }catch(e){ return []; }
            }

            function renderNotifications(items){
                listEl.innerHTML = '';
                if (!items.length){
                    listEl.innerHTML = '<div class="p-4 text-sm text-gray-500">No hay notificaciones recientes.</div>';
                    return;
                }

                for (const it of items){
                    const el = document.createElement('div');
                    el.className = 'flex items-start gap-3 p-3 rounded-md hover:bg-gray-50';
                    el.dataset.id = it.id_notificacion;

                    const role = (it.rol_origen || '').toLowerCase();
                    const roleBadge = role === 'proveedor' ? '<span class="inline-flex items-center text-xs rounded-full bg-emerald-50 text-emerald-700 px-2 py-0.5">Proveedor</span>' : (role === 'anfitrion' ? '<span class="inline-flex items-center text-xs rounded-full bg-indigo-50 text-indigo-700 px-2 py-0.5">Anfitrión</span>' : '');

                    const preview = (it.datos && it.datos.preview) ? (it.datos.preview) : '';
                    const unread = !it.leido;

                    el.innerHTML = `
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 text-sm ${unread ? 'font-semibold text-gray-800' : 'text-gray-700'}">${escapeHtml(it.mensaje || '')}</div>
                                <div class="text-xs text-gray-400">${it.contador ? it.contador : ''}</div>
                            </div>
                            <div class="mt-1 text-xs text-gray-500 truncate">${escapeHtml(preview)}</div>
                            <div class="mt-2 flex items-center gap-2">
                                ${roleBadge}
                                <a href="#" class="notification-open text-xs text-indigo-600">Abrir</a>
                                <button class="notification-mark-read text-xs text-gray-500">Marcar leído</button>
                                <button class="notification-delete text-xs text-red-500">Eliminar</button>
                            </div>
                        </div>
                    `;

                    // click open
                    el.querySelector('.notification-open').addEventListener('click', async function(ev){
                        ev.preventDefault();
                        // mark read then navigate
                        await markRead(it.id_notificacion);
                        window.location.href = it.url_destino || messagesUrl;
                    });

                    el.querySelector('.notification-mark-read').addEventListener('click', async function(ev){ ev.preventDefault(); await markRead(it.id_notificacion); await refresh(); });
                    el.querySelector('.notification-delete').addEventListener('click', async function(ev){ ev.preventDefault(); await destroy(it.id_notificacion); await refresh(); });

                    listEl.appendChild(el);
                }
            }

            async function markRead(id){
                try{
                    const res = await fetch('/notificaciones/' + id + '/read', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf } });
                    return res.ok;
                }catch(e){ return false; }
            }

            async function destroy(id){
                try{
                    const res = await fetch('/notificaciones/' + id, { method: 'DELETE', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf } });
                    return res.ok;
                }catch(e){ return false; }
            }

            async function clearAll(){
                try{
                    const res = await fetch('/notificaciones/clear', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf } });
                    return res.ok;
                }catch(e){ return false; }
            }

            async function refresh(){
                const items = await fetchNotifications();
                renderNotifications(items);
                await updateUnread();
            }

            // Simple HTML escape to avoid injecting server strings
            function escapeHtml(s){ return String(s || '').replace(/[&<>"'`]/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;","`":"&#96;"})[c]; }); }

            // initial fetch and periodic polling
            updateUnread();
            setInterval(updateUnread, 20000);

            // open/close logic
            async function openDropdown(){
                if (messagesUrl && messagesUrl.indexOf('/login') !== -1) {
                    // unauthenticated: go to login
                    window.location.href = messagesUrl; return;
                }
                if (isOpen) return;
                dropdown.classList.remove('hidden'); isOpen = true;
                await refresh();
            }

            function closeDropdown(){ if (!isOpen) return; dropdown.classList.add('hidden'); isOpen = false; }

            bell.addEventListener('click', function(e){ e.preventDefault(); if (isOpen) closeDropdown(); else openDropdown(); });
            closeBtn?.addEventListener('click', function(e){ e.preventDefault(); closeDropdown(); });
            clearBtn?.addEventListener('click', async function(e){ e.preventDefault(); if (confirm('¿Limpiar todas las notificaciones?')){ await clearAll(); await refresh(); } });

            // close when clicking outside
            document.addEventListener('click', function(e){ if (isOpen && !wrapper.contains(e.target)) closeDropdown(); });
            document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeDropdown(); });
        })();
        // Mobile Search Overlay: clone the header search form into a full-screen overlay on mobile
        (function(){
            const toggle = document.getElementById('mobile-search-toggle');
            const overlay = document.getElementById('mobile-search-overlay');
            const closeBtn = document.getElementById('mobile-search-close');
            const container = document.getElementById('mobile-search-container');
            if (!toggle || !overlay || !container) return;

            toggle.addEventListener('click', function(e){
                e.preventDefault();
                // find the header search form (if present on this page)
                const source = document.querySelector('[data-header-search]');
                container.innerHTML = '';
                if (source) {
                    // clone to avoid moving it from the header
                    const clone = source.cloneNode(true);
                    // ensure any interactive elements don't have duplicate ids
                    clone.querySelectorAll('[id]').forEach(el=> el.removeAttribute('id'));
                    container.appendChild(clone);
                    // focus first input
                    const firstInput = clone.querySelector('input,button,select,textarea');
                    if (firstInput) setTimeout(()=> firstInput.focus(), 60);
                } else {
                    container.innerHTML = '<div class="text-sm text-gray-600">Formulario de búsqueda no disponible en esta página.</div>';
                }
                overlay.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            });

            function closeSearch(){ overlay.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); container.innerHTML = ''; }
            closeBtn?.addEventListener('click', function(e){ e.preventDefault(); closeSearch(); });
            // close when tapping backdrop area
            overlay.addEventListener('click', function(e){ if (e.target === overlay) closeSearch(); });
        })();

        // Mobile Profile Toggle
        (function(){
            const profileToggle = document.querySelector('[data-mobile-profile-toggle]');
            const profilePanel = document.getElementById('mobile-profile-panel');

            if (profileToggle && profilePanel) {
                profileToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    const isOpen = !profilePanel.classList.contains('hidden');
                    
                    if (isOpen) {
                        profilePanel.classList.add('hidden');
                    } else {
                        profilePanel.classList.remove('hidden');
                    }
                });

                // Close panel when clicking on a link/button inside
                const panelLinks = profilePanel.querySelectorAll('a, button[type="submit"]');
                panelLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        profilePanel.classList.add('hidden');
                    });
                });

                // Close when clicking outside
                document.addEventListener('click', function(e) {
                    if (!profilePanel.contains(e.target) && !profileToggle.contains(e.target)) {
                        profilePanel.classList.add('hidden');
                    }
                });
            }
        })();

        // Profile Menu Toggle (Desktop)
        (function(){
            const wrappers = Array.from(document.querySelectorAll('[data-profile-menu-wrapper]'));
            if (!wrappers.length) return;

            const getPanel = (wrapper) => wrapper.querySelector('[data-profile-menu-panel]');

            const closePanel = (wrapper) => {
                const panel = getPanel(wrapper);
                if (!panel || panel.classList.contains('hidden')) return;
                panel.classList.remove('is-open');
                panel.classList.add('is-closed');
                const finalize = () => {
                    panel.classList.add('hidden');
                    panel.removeEventListener('transitionend', finalize);
                };
                panel.addEventListener('transitionend', finalize);
                wrapper.classList.remove('is-open');
            };

            const openPanel = (wrapper) => {
                const panel = getPanel(wrapper);
                if (!panel) return;
                panel.classList.remove('hidden', 'is-closed');
                requestAnimationFrame(() => {
                    panel.classList.add('is-open');
                });
                wrapper.classList.add('is-open');
            };

            wrappers.forEach((wrapper) => {
                const toggleButton = wrapper.querySelector('[data-profile-menu-toggle]');
                const panel = getPanel(wrapper);
                if (!toggleButton || !panel) return;

                toggleButton.addEventListener('click', (event) => {
                    event.preventDefault();
                    const isHidden = panel.classList.contains('hidden');
                    wrappers.forEach((other) => {
                        if (other !== wrapper) {
                            closePanel(other);
                        }
                    });
                    if (isHidden) {
                        openPanel(wrapper);
                    } else {
                        closePanel(wrapper);
                    }
                });
            });

            document.addEventListener('click', (event) => {
                wrappers.forEach((wrapper) => {
                    if (!wrapper.contains(event.target)) {
                        closePanel(wrapper);
                    }
                });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    wrappers.forEach((wrapper) => closePanel(wrapper));
                }
            });
        })();
    </script>
    {{-- Move server-set device cookie into localStorage for saved-accounts feature (runs once) --}}
    <script>
        (function(){
            try {
                const cookieName = 'trusted_device';
                const storageKey = 'evify_saved_accounts_v1';
                function getCookie(name){
                    const m = document.cookie.match('(^|;)\\s*' + name + '\\s*=\\s*([^;]+)');
                    return m ? decodeURIComponent(m.pop()) : null;
                }
                const payload = getCookie(cookieName);
                async function handlePayload(j){
                    if(!j || !j.email) return;
                    console.debug('evify_device cookie payload (before upsert):', j);
                    let list = [];
                    try{ list = JSON.parse(localStorage.getItem(storageKey) || '[]'); }catch(e){ list = []; }

                    // try to find existing entry by email
                    const idx = list.findIndex(a => a.email === j.email);
                    if(idx >= 0){
                        // update existing entry with any new signed URL or token
                        list[idx].signed = j.signed || list[idx].signed || null;
                        list[idx].token = j.token || list[idx].token || null;
                        list[idx].device = j.device || list[idx].device || null;
                        // move to front
                        const entry = list.splice(idx,1)[0];
                        list.unshift(entry);
                    } else {
                        // prefer signed URL when available (one-click link), else token fallback
                        list.unshift({ email: j.email, signed: j.signed || null, token: j.token || null, device: j.device || null });
                    }

                    if(list.length>6) list.length = 6;
                    localStorage.setItem(storageKey, JSON.stringify(list));
                    console.debug('evify_saved_accounts_v1 after upsert:', list);

                    // extra verification log for debugging: read back immediately
                    try{ console.debug('localStorage readback:', JSON.parse(localStorage.getItem(storageKey) || 'null')); }catch(e){ console.debug('localStorage readback parse error', e); }

                    // remove cookie so we don't duplicate again
                    document.cookie = cookieName + '=; Path=/; Expires=Thu, 01 Jan 1970 00:00:01 GMT;';
                }

                if(payload){
                    // try to parse JSON first (cookie may be unencrypted JSON)
                    let j = null;
                    try{ j = JSON.parse(payload); }catch(e){ j = null; }

                    if(j && j.email && (j.token || j.signed || j.device)){
                        handlePayload(j);
                    } else {
                        // fallback: cookie exists but not JSON (likely encrypted). Ask server to decrypt
                        try {
                                const resp = await fetch('/trusted-devices', { method: 'GET', credentials: 'same-origin' });
                                    if(resp.ok){
                                        const body = await resp.json();
                                        // controller returns { trusted: [ ... ] }
                                        if(body && Array.isArray(body.trusted) && body.trusted.length){
                                                    console.debug('/trusted-devices returned', body.trusted.length, 'entries');
                                                    try{
                                                        // Merge all returned trusted entries into localStorage in one atomic operation
                                                        let existing = [];
                                                        try{ existing = JSON.parse(localStorage.getItem(storageKey) || '[]'); }catch(e){ existing = []; }

                                                        for(const entry of body.trusted){
                                                            console.debug('merging trusted entry from server:', { email: entry.email, has_signed: !!entry.signed, has_token: !!entry.token });
                                                            const idx = existing.findIndex(a => a.email === entry.email);
                                                            const normalized = { email: entry.email || null, signed: entry.signed || null, token: entry.token || null, device: entry.device || null };
                                                            if(idx >= 0){
                                                                // update and move to front
                                                                existing[idx].signed = normalized.signed || existing[idx].signed || null;
                                                                existing[idx].token = normalized.token || existing[idx].token || null;
                                                                existing[idx].device = normalized.device || existing[idx].device || null;
                                                                const el = existing.splice(idx,1)[0];
                                                                existing.unshift(el);
                                                            } else {
                                                                existing.unshift(normalized);
                                                            }
                                                        }

                                                        if(existing.length > 6) existing.length = 6;
                                                        localStorage.setItem(storageKey, JSON.stringify(existing));
                                                        console.debug('evify_saved_accounts_v1 after merge:', existing);
                                                        try{ console.debug('localStorage readback:', JSON.parse(localStorage.getItem(storageKey) || 'null')); }catch(e){ console.debug('localStorage readback parse error', e); }
                                                    }catch(e){ console.debug('trusted-devices merge failed', e); }
                                                } else if(body && body.email){
                                                    // legacy single-object response
                                                    console.debug('/trusted-devices returned single entry', body);
                                                    try{ await handlePayload(body); }catch(e){ console.debug('handlePayload failed for legacy body', e); }
                                                }
                                    }
                        } catch(e){ console.debug('trusted device payload fetch failed', e); }
                    }
                } else {
                    // no client-side cookie; still attempt server-side payload fetch in case cookie name differs
                    try {
                        const resp2 = await fetch('/trusted-devices', { method: 'GET', credentials: 'same-origin' });
                        if(resp2.ok){
                            const body2 = await resp2.json();
                            if(body2 && Array.isArray(body2.trusted) && body2.trusted.length){
                                for(const entry of body2.trusted){ try{ await handlePayload(entry); }catch(e){} }
                            } else if(body2 && body2.email){
                                handlePayload(body2);
                            }
                        }
                    } catch(e){ /* ignore */ }
                }
            } catch(e) { console.error('device cookie migration failed', e); }
        })();
    </script>
    @stack('scripts')
</body>
</html>
