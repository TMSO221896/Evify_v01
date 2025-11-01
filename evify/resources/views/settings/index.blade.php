@extends('layouts.app')

@section('title', 'Configuración')

@section('content')
    <div class="space-y-8">
        <header class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Centro de configuración</p>
            <h1 class="text-3xl font-bold text-gray-900">Configura tu experiencia</h1>
            <p class="text-sm text-gray-600 max-w-2xl">Administra la seguridad y los modos disponibles en tu cuenta. Aquí encontrarás accesos directos a las funciones clave para mantener tu perfil al día.</p>
        </header>

        <section>
            <h2 class="text-lg font-semibold text-gray-900">Preferencias principales</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <a href="{{ route('security.index') }}" class="group flex items-start gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v5c0 5.25-3.5 9.75-8 11-4.5-1.25-8-5.75-8-11V7l8-4z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
                        </svg>
                    </span>
                    <span class="space-y-1">
                        <span class="flex items-center gap-2">
                            <span class="text-base font-semibold text-gray-900">Seguridad</span>
                            <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-600">AF2 disponible</span>
                        </span>
                        <span class="block text-sm text-gray-600">Gestiona la autenticación en dos pasos, dispositivos confiables y alertas de acceso.</span>
                        <span class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 group-hover:gap-2">Ir a Seguridad
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M12.293 3.293a1 1 0 011.414 0l4 4a.997.997 0 01.083 1.32l-.083.094-4 4a1 1 0 01-1.497-1.32l.083-.094L14.586 9H4a1 1 0 010-2h10.586l-2.293-2.293a1 1 0 011.32-1.497z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </span>
                </a>
            </div>
        </section>
    </div>
@endsection
