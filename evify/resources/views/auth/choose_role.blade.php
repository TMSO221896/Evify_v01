@extends('layouts.app')

@section('title', 'Elegir Perfil')

@section('content')
<div class="flex items-center justify-center min-h-[70vh]">
    <div class="w-full max-w-3xl bg-white rounded-2xl shadow-md overflow-hidden">
        <div class="p-6 bg-gradient-to-r from-indigo-600 to-pink-500 text-white flex items-center gap-4">
            @if (file_exists(public_path('images/logo.png')))
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-12 w-12 rounded" />
            @else
                <div class="h-12 w-12 rounded bg-white bg-opacity-20 flex items-center justify-center font-bold">E</div>
            @endif
            <div>
                <h2 class="text-2xl font-semibold">¿Con qué perfil quieres entrar?</h2>
                <p class="text-sm opacity-90">Has iniciado sesión con un correo que tiene varios roles activos. Elige el perfil con el que deseas continuar.</p>
            </div>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
            @if(in_array('anfitrion', $roles))
            <form method="POST" action="{{ route('auth.choose_role.post') }}" class="p-4 border rounded-lg hover:shadow-lg transition">
                @csrf
                <input type="hidden" name="role" value="anfitrion">
                <div class="flex flex-col gap-4">
                    <div>
                        <h3 class="text-lg font-medium">Entrar como Anfitrión</h3>
                        <p class="text-sm text-gray-600">Gestiona tus eventos y reservas como anfitrión.</p>
                    </div>
                    <button type="submit" class="mt-2 px-4 py-2 bg-white border border-gray-200 rounded-md text-gray-800 hover:bg-gray-50">Entrar</button>
                </div>
            </form>
            @endif

            @if(in_array('proveedor', $roles))
            <form method="POST" action="{{ route('auth.choose_role.post') }}" class="p-4 border-2 border-pink-500 rounded-lg bg-gradient-to-tr from-white to-pink-50 hover:shadow-lg transition">
                @csrf
                <input type="hidden" name="role" value="proveedor">
                <div class="flex flex-col gap-4">
                    <div>
                        <h3 class="text-lg font-medium">Entrar como Proveedor</h3>
                        <p class="text-sm text-gray-600">Ofrece tus servicios y administra tu perfil de proveedor.</p>
                    </div>
                    <button type="submit" class="mt-2 px-4 py-2 bg-pink-600 text-white rounded-md hover:bg-pink-700">Entrar</button>
                </div>
            </form>
            @endif

        </div>
    </div>
</div>
@endsection
