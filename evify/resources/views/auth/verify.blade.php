@extends('layouts.app')

@section('content')
<div class="min-h-screen flex items-center justify-center">
    <div class="bg-white p-6 rounded-lg shadow">
        <p>La verificación ahora aparece como un modal. Serás redirigido al formulario de registro donde se mostrará el modal.</p>
        <p class="mt-3"><a href="{{ route('register') }}" class="text-indigo-600">Ir al registro</a></p>
    </div>
</div>

<script>
    // Auto-redirect to register which will show the modal (compat fallback)
    window.location.href = "{{ route('register') }}";
</script>

@endsection
