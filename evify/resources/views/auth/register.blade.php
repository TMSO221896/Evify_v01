@extends('layouts.app')

@section('hide_nav')
@endsection

@section('title', 'Crear Cuenta')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-50 py-12">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
        <div class="text-center mb-6">
            <div class="w-14 h-14 rounded-full mx-auto flex items-center justify-center text-white" style="background:linear-gradient(90deg,#6b46c1,#b832d6);">👥</div>
            <h2 class="text-2xl font-semibold mt-3">Crear Cuenta</h2>
            <p class="text-sm text-gray-500">Únete a EventConnect y comienza a organizar</p>
        </div>

        <form method="POST" action="{{ route('register.post') }}">
            @csrf

            <p class="text-sm text-gray-700 mb-3">¿Qué tipo de cuenta necesitas?</p>
            <div class="grid grid-cols-1 gap-3 mb-4">
                <label class="role-item p-3 rounded-xl border flex items-start gap-3 cursor-pointer" data-value="anfitrion" tabindex="0" role="button" aria-pressed="false">
                    <input type="radio" name="role" value="anfitrion" class="hidden" {{ old('role')=='anfitrion' ? 'checked' : '' }}>
                    <div class="text-2xl">👤</div>
                    <div>
                        <div class="font-semibold">Anfitrión</div>
                        <div class="text-sm text-gray-500">Organiza eventos y contrata servicios</div>
                    </div>
                </label>

                <label class="role-item p-3 rounded-xl border flex items-start gap-3 cursor-pointer" data-value="proveedor" tabindex="0" role="button" aria-pressed="false">
                    <input type="radio" name="role" value="proveedor" class="hidden" {{ old('role')=='proveedor' ? 'checked' : '' }}>
                    <div class="text-2xl">💜</div>
                    <div>
                        <div class="font-semibold">Proveedor de Servicios</div>
                        <div class="text-sm text-gray-500">Ofrece servicios para eventos</div>
                    </div>
                </label>
            </div>

            {{-- Selection animation styles --}}
            <style>
                .role-item{ transition: transform 180ms cubic-bezier(.2,.8,.2,1), box-shadow 180ms ease, border-color 180ms ease, background-color 220ms ease; }
                .role-item:focus{ outline: none; box-shadow: 0 6px 18px rgba(124,58,237,0.09); transform: translateY(-3px); }
                .role-item.active{ box-shadow: 0 18px 40px rgba(124,58,237,0.14); transform: translateY(-8px) scale(1.02); border-color: #7c3aed; background: linear-gradient(90deg, rgba(124,58,237,0.06), rgba(124,58,237,0.02)); }
                .role-item .text-2xl{ transition: transform 200ms ease; }
                .role-item.active .text-2xl{ transform: translateY(-2px) scale(1.05); }
            </style>

            {{-- Common fields --}}
            <div id="common-fields">
                <div class="grid grid-cols-2 gap-3 mb-3">
                    <div>
                        <label class="block text-sm text-gray-700">Nombre</label>
                        <input name="name" type="text" value="{{ old('name') }}" class="w-full px-3 py-2 rounded-lg border" required>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-700">Apellido</label>
                        <input name="apellido" type="text" value="{{ old('apellido') }}" class="w-full px-3 py-2 rounded-lg border">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="block text-sm text-gray-700">Correo electrónico</label>
                    <input name="email" type="email" value="{{ old('email') }}" required class="w-full px-3 py-2 rounded-lg border">
                    @error('email')<div class="text-red-600 text-sm mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="block text-sm text-gray-700">Teléfono</label>
                    <input name="telefono" type="text" value="{{ old('telefono') }}" class="w-full px-3 py-2 rounded-lg border">
                </div>

                <div class="grid grid-cols-2 gap-3 mb-3">
                    <div>
                        <label class="block text-sm text-gray-700">Contraseña</label>
                        <input name="password" type="password" required class="w-full px-3 py-2 rounded-lg border">
                        @error('password')<div class="text-red-600 text-sm mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="block text-sm text-gray-700">Confirmar contraseña</label>
                        <input name="password_confirmation" type="password" required class="w-full px-3 py-2 rounded-lg border">
                    </div>
                </div>
            </div>

            {{-- Provider extra fields --}}
            <div id="provider-fields" style="display:none;">
                <div class="mb-3">
                    <label class="block text-sm text-gray-700">Empresa</label>
                    <input name="empresa" type="text" value="{{ old('empresa') }}" class="w-full px-3 py-2 rounded-lg border">
                    @error('empresa')<div class="text-red-600 text-sm mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="block text-sm text-gray-700">Contacto teléfono</label>
                    <input name="contacto_telefono" type="text" value="{{ old('contacto_telefono') }}" class="w-full px-3 py-2 rounded-lg border">
                    @error('contacto_telefono')<div class="text-red-600 text-sm mt-1">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="flex items-center mt-3">
                <input type="checkbox" name="terms" id="terms" class="mr-2">
                <label for="terms" class="text-sm text-gray-600">Acepto los <a href="#" class="text-indigo-600">términos y condiciones</a> y la <a href="#" class="text-indigo-600">política de privacidad</a></label>
            </div>

            <button type="submit" class="w-full mt-5 py-3 rounded-lg font-semibold text-white bg-gradient-to-r from-pink-500 to-purple-500 hover:from-pink-600 hover:to-purple-600 transition">Crear Cuenta</button>

            <div class="text-center mt-4 text-sm text-gray-500">¿Ya tienes una cuenta? <a href="{{ route('login') }}" class="text-indigo-600">Inicia sesión</a></div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function(){
            const roleItems = document.querySelectorAll('.role-item');
            const providerFields = document.getElementById('provider-fields');
            const providerInputs = providerFields ? providerFields.querySelectorAll('input, select, textarea') : [];

            function setRole(role){
                roleItems.forEach(i => i.classList.remove('active'));
                const selected = Array.from(roleItems).find(i => i.dataset.value === role);
                if(selected){ selected.classList.add('active'); const inp = selected.querySelector('input'); if(inp) inp.checked = true; }

                if(role === 'proveedor'){
                    providerFields.style.display = 'block';
                    Array.prototype.forEach.call(providerInputs, function(input){
                        input.disabled = false;
                        input.setAttribute('required', 'required');
                    });
                } else {
                    providerFields.style.display = 'none';
                    Array.prototype.forEach.call(providerInputs, function(input){
                        input.removeAttribute('required');
                        input.disabled = true;
                    });
                }
            }

            roleItems.forEach(i => {
                i.addEventListener('click', () => setRole(i.dataset.value));
                i.addEventListener('keydown', (e) => { if(e.key==='Enter' || e.key===' ') { e.preventDefault(); setRole(i.dataset.value); } });
            });

            // initialize from old input if present
            const oldRole = '{{ old('role') }}';
            if(oldRole) setRole(oldRole);
            else setRole('anfitrion');
        });
    </script>
</div>
@endsection

@section('modals')
<!-- Verification Modal -->
<div id="verification-modal" class="fixed inset-0 z-50 hidden items-center justify-center px-4">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity duration-300" aria-hidden="true"></div>
    <div class="w-full max-w-lg bg-white rounded-2xl shadow-xl overflow-hidden relative transform opacity-0 scale-95 transition-all duration-300">
        <button id="verification-close" aria-label="Cerrar" class="absolute top-3 right-3 text-gray-400 hover:text-gray-700">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <div class="p-6 bg-gradient-to-r from-indigo-600 to-pink-500 text-white flex items-center gap-4 justify-center">
            <div class="h-16 w-16 rounded-full bg-white/20 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </div>
        </div>
    <div class="p-6">
            <h3 class="text-xl font-semibold">Verifica tu correo electrónico</h3>
            <p class="text-sm text-gray-600 mt-2">Hemos enviado un enlace de verificación a:</p>
            <div class="mt-3 p-4 bg-gray-50 rounded-md text-sm">
                <strong id="verification-email">{{ session('verification_email', old('email')) }}</strong>
            </div>

            <div class="mt-4 bg-blue-50 p-4 rounded-md text-sm text-gray-700">
                <ol class="list-decimal list-inside space-y-1">
                    <li>Revisa tu bandeja de entrada.</li>
                    <li>Busca el correo de Evify / EventConnect.</li>
                    <li>Haz click en el enlace de verificación.</li>
                    <li>Regresa para iniciar sesión.</li>
                </ol>
            </div>

            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-3 items-center">
                <form id="resend-form" method="POST" action="{{ route('verification.resend') }}" class="col-span-1">
                    @csrf
                    <input type="hidden" name="email" value="{{ session('verification_email', old('email')) }}">
                    <input type="hidden" name="origin" value="register">
                    <button type="submit" class="w-full py-3 px-4 rounded-lg font-medium text-white bg-gradient-to-r from-indigo-600 to-pink-500 hover:from-indigo-700 hover:to-pink-600 transform transition hover:-translate-y-0.5 shadow-lg">Reenviar correo de verificación</button>
                </form>

                <a href="{{ route('login') }}" class="w-full inline-flex items-center justify-center py-3 px-4 border border-gray-200 rounded-lg text-gray-700 hover:bg-gray-50 transition">Cancelar y volver al inicio</a>
            </div>

            @if(session('status'))
                <div class="mt-4 p-3 bg-green-50 text-green-800 rounded">{{ session('status') }}</div>
            @endif
            @if($errors->has('email'))
                <div class="mt-4 p-3 bg-red-50 text-red-800 rounded">{{ $errors->first('email') }}</div>
            @endif
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function(){
        const modal = document.getElementById('verification-modal');
        function openModal(){
            modal.classList.remove('hidden'); modal.classList.add('flex');
            const panel = modal.querySelector('.w-full.max-w-lg');
            // allow paint then animate
            requestAnimationFrame(() => {
                panel.style.opacity = '1';
                panel.style.transform = 'translateY(0) scale(1)';
            });
            document.body.style.overflow = 'hidden';
        }

        function closeModal(){
            const panel = modal.querySelector('.w-full.max-w-lg');
            panel.style.opacity = '0';
            panel.style.transform = 'translateY(8px) scale(.98)';
            setTimeout(() => { modal.classList.add('hidden'); modal.classList.remove('flex'); }, 220);
            document.body.style.overflow = '';
        }

        // Close when clicking outside modal content
        modal.addEventListener('click', function(e){ if(e.target === modal) closeModal(); });

        // Show modal if session indicates
        @if(session('show_verification_modal'))
            openModal();
        @endif

        // Wire close button
        const closeBtn = document.getElementById('verification-close');
        if(closeBtn){ closeBtn.addEventListener('click', function(e){ e.preventDefault(); closeModal(); }); }
    });
</script>
@endsection

