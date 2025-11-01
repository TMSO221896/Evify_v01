@extends('layouts.app')

@section('hide_nav')
@endsection

@section('title', 'Acceso administrador')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-50 py-16">
    <div class="w-full max-w-md space-y-6 rounded-2xl border border-gray-200 bg-white p-8 shadow-xl">
        <div class="text-center space-y-2">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-slate-900 to-indigo-700 text-white shadow-lg">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v5c0 5.25-3.5 9.75-8 11-4.5-1.25-8-5.75-8-11V7l8-4z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
                </svg>
            </div>
            <h1 class="text-2xl font-semibold text-gray-900">Panel administrativo</h1>
            <p class="text-sm text-gray-500">Ingresa con una cuenta con privilegios de administrador.</p>
        </div>

        <form method="POST" action="{{ route('login.admin.post') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-lg border border-gray-200 px-4 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                @error('email')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Contraseña</label>
                <input id="password" name="password" type="password" required class="mt-1 w-full rounded-lg border border-gray-200 px-4 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                @error('password')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between text-sm text-gray-600">
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    Recordar acceso
                </label>
                <a href="{{ route('login') }}" class="text-indigo-600 hover:text-indigo-700">Volver al login estándar</a>
            </div>

            <button type="submit" class="w-full rounded-lg bg-slate-900 py-2.5 text-sm font-semibold text-white shadow transition hover:bg-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300">
                Ingresar como administrador
            </button>
        </form>

        <div class="rounded-xl bg-slate-900/90 p-4 text-sm text-slate-100 shadow-inner">
            <p class="font-semibold">Aviso de seguridad</p>
            <p class="mt-1 text-slate-200/80">Este acceso está restringido a cuentas con el rol <span class="font-semibold text-white">administrador</span>. Se registrarán intentos no autorizados.</p>
        </div>
    </div>
</div>
@endsection
