@extends('layouts.app')

@section('hide_nav')
@endsection

@section('title', 'Login')

@section('content')
@php
    $pendingActivation = session('pending_role_activation');
    $activationRole = $pendingActivation['requested_role'] ?? null;
    $activationEmail = $pendingActivation['email'] ?? null;
    $showRoleActivationModal = session('show_role_activation_modal') || !empty($activationRole);
    $preferredOld = old('preferred_role', $activationRole);
    $activationRoleLabel = null;
    $activationRoleEmoji = '✨';
    if ($activationRole === 'anfitrion') {
        $activationRoleLabel = 'Anfitrión';
        $activationRoleEmoji = '👤';
    } elseif ($activationRole === 'proveedor') {
        $activationRoleLabel = 'Proveedor';
        $activationRoleEmoji = '💜';
    }
@endphp
<div class="min-h-screen flex items-center justify-center bg-gray-50 py-12">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8 relative overflow-hidden">
        <div class="text-center mb-4">
            <div class="w-14 h-14 rounded-lg mx-auto flex items-center justify-center text-white font-bold" style="background:linear-gradient(90deg,#6b46c1,#b832d6);">📅</div>
            <h2 class="text-2xl font-semibold mt-3">Iniciar Sesión</h2>
            <p class="text-sm text-gray-500">Accede a tu cuenta Evify</p>
        </div>

        <div id="quick-access-bar" class="mb-4 flex items-center justify-between hidden">
            <div class="text-sm text-gray-700 font-medium">Acceso Rápido</div>
            <button id="toggle-saved" type="button" class="text-sm text-indigo-500 font-semibold transition-colors duration-150 hover:text-indigo-700 focus:outline-none">Usar otra cuenta</button>
        </div>

        <button id="back-to-saved" type="button" class="w-full mb-4 flex items-center justify-center gap-2 py-2 rounded-xl border border-indigo-200 text-indigo-600 font-semibold bg-indigo-50/40 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-300 transition">
            <span aria-hidden="true">&#8592;</span>
            <span>Volver a cuentas guardadas</span>
        </button>

        <!-- Saved accounts area (hidden by default) -->
        <div id="saved-accounts" class="mb-4 hidden">
            <div id="saved-list" class="space-y-3"></div>
            <div class="mt-2">
                <button id="add-other" type="button" class="text-sm text-indigo-500 font-semibold transition-colors duration-150 hover:text-indigo-700 focus:outline-none">+ Agregar otra cuenta</button>
            </div>
        </div>

        <form id="login-form" method="POST" action="{{ route('login.post') }}" novalidate>
            @csrf

            {{-- Account type toggle (preferred) --}}
            <div class="role-toggle grid grid-cols-2 gap-3 mb-4">
                <label class="role-item flex flex-col items-center justify-center p-3 rounded-xl border transition transform cursor-pointer" data-value="anfitrion" tabindex="0">
                    <input type="radio" name="preferred_role" value="anfitrion" class="hidden" {{ $preferredOld=='anfitrion' ? 'checked' : '' }} required>
                    <div class="text-2xl">👤</div>
                    <div class="font-semibold mt-2 text-sm">Anfitrión</div>
                </label>

                <label class="role-item flex flex-col items-center justify-center p-3 rounded-xl border-2 transition transform cursor-pointer bg-gradient-to-b from-white to-purple-50" data-value="proveedor" tabindex="0">
                    <input type="radio" name="preferred_role" value="proveedor" class="hidden" {{ $preferredOld=='proveedor' ? 'checked' : '' }}>
                    <div class="text-2xl">💜</div>
                    <div class="font-semibold mt-2 text-sm">Proveedor</div>
                </label>
            </div>
            @php $roleErrorMessage = $errors->first('preferred_role'); @endphp
            <div id="role-error" class="mb-2 text-sm text-red-600 {{ $roleErrorMessage ? '' : 'hidden' }}">
                {{ $roleErrorMessage ?: 'Selecciona un rol antes de continuar.' }}
            </div>

            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Correo electrónico</label>
                <input id="login-email" name="email" type="email" value="{{ old('email', $activationEmail) }}" required class="w-full px-4 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                @error('email')<div class="text-red-600 text-sm mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Contraseña</label>
                <input name="password" type="password" required class="w-full px-4 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                @error('password')<div class="text-red-600 text-sm mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="flex items-center justify-between mb-4">
                <label class="flex items-center text-sm text-gray-700"><input id="remember-checkbox" type="checkbox" name="remember" class="mr-2"> Recordar sesión</label>
                <a href="#" class="text-sm text-indigo-600">¿Olvidaste tu contraseña?</a>
            </div>

            <button type="submit" class="w-full py-2 rounded-lg text-white font-semibold bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 transition transform hover:-translate-y-0.5">Iniciar Sesión</button>

            <div class="text-center mt-4 text-sm text-gray-500">
                ¿No tienes una cuenta? <a href="{{ route('register') }}" class="text-indigo-600">Regístrate aquí</a>
            </div>
        </form>

        {{-- Inline fallback styles for animation if Tailwind not compiled --}}
        <style>
            .role-item.active{ box-shadow: 0 8px 24px rgba(99,102,241,0.18); transform: translateY(-4px) scale(1.02); border-color: #7c3aed !important; }
            .role-item { transition: all 180ms cubic-bezier(.2,.8,.2,1); }
        </style>

        {{-- Small script to make role toggles interactive and accessible --}}
        <script>
            document.addEventListener('DOMContentLoaded', function(){
                const items = document.querySelectorAll('.role-toggle .role-item');
                const roleInputs = document.querySelectorAll('input[name="preferred_role"]');
                const roleError = document.getElementById('role-error');
                const form = document.getElementById('login-form');

                function hideRoleError(){
                    if (! roleError) return;
                    roleError.classList.add('hidden');
                    roleError.textContent = 'Selecciona un rol antes de continuar.';
                }

                function hasRoleSelected(){
                    return Array.prototype.some.call(roleInputs, function(radio){ return radio.checked; });
                }

                function setActive(target){
                    items.forEach(i => i.classList.remove('active'));
                    target.classList.add('active');
                    const input = target.querySelector('input[type="radio"]');
                    if(input) input.checked = true;
                    hideRoleError();
                }

                items.forEach(i => {
                    // initialize from checked
                    const inp = i.querySelector('input[type="radio"]');
                    if(inp && inp.checked){
                        i.classList.add('active');
                        hideRoleError();
                    }

                    i.addEventListener('click', function(e){ setActive(i); });
                    i.addEventListener('keydown', function(e){ if(e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setActive(i); } });
                });

                if(form){
                    form.addEventListener('submit', function(e){
                        if(!hasRoleSelected()){
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            if(roleError){
                                roleError.textContent = 'Selecciona un rol antes de continuar.';
                                roleError.classList.remove('hidden');
                            }
                            const toggle = document.querySelector('.role-toggle');
                            if(toggle){
                                toggle.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        }
                    });
                }
            });
        </script>
    </div>
</div>
@endsection

@section('modals')
<!-- Verification Modal for login (improved backdrop, blur, animations) -->
<div id="verification-modal" class="fixed inset-0 z-50 hidden items-center justify-center px-4" aria-hidden="true">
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
                    <input type="hidden" name="origin" value="login">
                    <button type="submit" class="w-full py-3 px-4 rounded-lg font-medium text-white bg-gradient-to-r from-indigo-600 to-pink-500 hover:from-indigo-700 hover:to-pink-600 transform transition hover:-translate-y-0.5 shadow-lg">Reenviar correo de verificación</button>
                </form>

                <a href="{{ route('register') }}" class="w-full inline-flex items-center justify-center py-3 px-4 border border-gray-200 rounded-lg text-gray-700 hover:bg-gray-50 transition">Cancelar y registrarme</a>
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

        modal.addEventListener('click', function(e){ if(e.target === modal) closeModal(); });

        @if(session('show_verification_modal'))
            openModal();
        @endif

        const closeBtn = document.getElementById('verification-close');
        if(closeBtn){ closeBtn.addEventListener('click', function(e){ e.preventDefault(); closeModal(); }); }
    });
</script>
<!-- Modal for choosing role when remembered account has multiple roles -->
<div id="role-choice-modal" class="fixed inset-0 z-50 hidden items-center justify-center px-4" aria-hidden="true">
    <div class="absolute inset-0 bg-black/45 backdrop-blur-sm transition-opacity duration-300"></div>
    <div class="role-modal-panel w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden relative transform opacity-0 scale-95 transition-all duration-300">
        <button id="role-choice-close" aria-label="Cerrar" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <div class="p-8 text-center">
            <div class="mx-auto h-16 w-16 rounded-full bg-gradient-to-r from-indigo-600 to-purple-500 text-white flex items-center justify-center text-2xl mb-4">👤</div>
            <h3 class="text-xl font-semibold">Selecciona tu rol</h3>
            <p class="text-sm text-gray-500 mt-1"><span id="role-modal-name">Usuario</span>, tienes acceso a múltiples roles</p>
            <p class="text-xs text-gray-400" id="role-modal-email">usuario@correo.com</p>
            <div class="mt-6 space-y-3">
                <button type="button" data-role-option="anfitrion" class="w-full text-left px-4 py-3 rounded-xl border border-indigo-100 hover:border-indigo-300 hover:bg-indigo-50 transition flex items-start gap-3">
                    <span class="text-indigo-500 text-xl">👤</span>
                    <span>
                        <span class="block font-semibold text-sm text-gray-800">Anfitrión</span>
                        <span class="block text-xs text-gray-500">Organiza eventos y contrata servicios</span>
                    </span>
                </button>
                <button type="button" data-role-option="proveedor" class="w-full text-left px-4 py-3 rounded-xl border border-pink-100 hover:border-pink-300 hover:bg-pink-50 transition flex items-start gap-3">
                    <span class="text-pink-500 text-xl">💜</span>
                    <span>
                        <span class="block font-semibold text-sm text-gray-800">Proveedor</span>
                        <span class="block text-xs text-gray-500">Ofrece servicios para eventos</span>
                    </span>
                </button>
            </div>
            <button id="role-choice-cancel" type="button" class="mt-6 inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-700">Cancelar</button>
        </div>
    </div>
</div>
@if($activationRoleLabel)
<div id="role-upgrade-modal" class="fixed inset-0 z-50 {{ $showRoleActivationModal ? 'flex' : 'hidden' }} items-center justify-center px-4" aria-hidden="{{ $showRoleActivationModal ? 'false' : 'true' }}" data-open="{{ $showRoleActivationModal ? '1' : '0' }}">
    <div class="absolute inset-0 bg-black/45 backdrop-blur-sm transition-opacity duration-300"></div>
    <div class="role-upgrade-panel w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden relative transform {{ $showRoleActivationModal ? '' : 'opacity-0 scale-95' }} transition-all duration-300">
        <button type="button" id="role-upgrade-close" aria-label="Cerrar" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <div class="p-8 text-center">
            <div class="mx-auto h-16 w-16 rounded-full bg-gradient-to-r from-indigo-600 to-purple-500 text-white flex items-center justify-center text-2xl mb-4">{{ $activationRoleEmoji }}</div>
            <h3 class="text-xl font-semibold">¿Quieres iniciar sesión como {{ $activationRoleLabel }}?</h3>
            <p class="text-sm text-gray-500 mt-2">Activa tu cuenta ahora para desbloquear la experiencia de {{ strtolower($activationRoleLabel) }}.</p>
            <p class="text-xs text-gray-400 mt-1">Esta acción añadirá el rol a tu perfil actual.</p>
            @if($activationRole === 'proveedor')
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700">Nombre de la empresa (se mostrará como tu perfil de proveedor)</label>
                    <input name="empresa" form="role-activate-form" id="role-activate-empresa" type="text" value="{{ old('empresa') }}" class="mt-2 w-full px-4 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400" placeholder="Nombre de tu empresa" required />
                </div>
            @endif
            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-3">
                <button type="submit" form="role-activate-form" class="w-full inline-flex items-center justify-center px-4 py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-500 text-white font-semibold shadow hover:from-indigo-700 hover:to-purple-600 transition">Activar</button>
                <button type="submit" form="role-activate-cancel-form" class="w-full inline-flex items-center justify-center px-4 py-3 rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-50 transition">Cancelar</button>
            </div>
        </div>
    </div>
</div>
<form id="role-activate-form" method="POST" action="{{ route('role.activate') }}" class="hidden">
    @csrf
</form>
</form>
<form id="role-activate-cancel-form" method="POST" action="{{ route('role.activate.cancel') }}" class="hidden">
    @csrf
</form>
@endif
<script>
    // Saved accounts feature (client-side localStorage)
    (function(){
        const storageKey = 'evify_saved_accounts_v1';
        const toggleBtn = document.getElementById('toggle-saved');
        const backToSaved = document.getElementById('back-to-saved');
        const quickAccessBar = document.getElementById('quick-access-bar');
        const savedSection = document.getElementById('saved-accounts');
        const savedList = document.getElementById('saved-list');
        const addOther = document.getElementById('add-other');
        const loginForm = document.getElementById('login-form');
        const emailInput = document.getElementById('login-email');
        const rememberCheckbox = document.getElementById('remember-checkbox');
        const roleError = document.getElementById('role-error');
        const roleModal = document.getElementById('role-choice-modal');
        const roleModalPanel = roleModal ? roleModal.querySelector('.role-modal-panel') : null;
        const upgradeModal = document.getElementById('role-upgrade-modal');
        const upgradePanel = upgradeModal ? upgradeModal.querySelector('.role-upgrade-panel') : null;
        const upgradeClose = document.getElementById('role-upgrade-close');
        const upgradeCancelForm = document.getElementById('role-activate-cancel-form');
        const roleModalName = document.getElementById('role-modal-name');
        const roleModalEmail = document.getElementById('role-modal-email');
        const roleChoiceClose = document.getElementById('role-choice-close');
        const roleChoiceCancel = document.getElementById('role-choice-cancel');
        const roleChoiceButtons = roleModal ? roleModal.querySelectorAll('[data-role-option]') : [];
        let hydrating = false;
        let pendingAccount = null;
        let pendingCard = null;

        function dismissRoleError(){
            if (! roleError) return;
            roleError.classList.add('hidden');
            roleError.textContent = 'Selecciona un rol antes de continuar.';
        }

        function loadSaved(){
            try {
                const raw = localStorage.getItem(storageKey);
                if (! raw) return [];
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) return parsed;
                if (parsed && typeof parsed === 'object') return Object.values(parsed);
                return [];
            } catch (e) {
                console.debug('loadSaved parse failed', e);
                return [];
            }
        }

        function saveSaved(list){
            localStorage.setItem(storageKey, JSON.stringify(list));
        }

        function escapeHtml(str){
            return String(str).replace(/[&<>"']/g, function(s){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"})[s]; });
        }

        function normalizeRoles(raw){
            if (! raw) return [];
            const arr = Array.isArray(raw) ? raw : [raw];
            return arr.map(function(role){
                return String(role || '').toLowerCase().trim();
            }).filter(Boolean);
        }

        function activatePreferredRole(roleSlug){
            if (! roleSlug) return;
            const items = document.querySelectorAll('.role-toggle .role-item');
            items.forEach(function(item){ item.classList.remove('active'); });
            const radio = document.querySelector('.role-toggle input[type="radio"][value="' + roleSlug + '"]');
            if (radio) {
                radio.checked = true;
                const parent = radio.closest('.role-item');
                if (parent) parent.classList.add('active');
                dismissRoleError();
            }
        }

        function openRoleModal(acc, cardEl){
            if (! roleModal || ! roleModalPanel) {
                proceedWithAccount(acc, cardEl, null);
                return;
            }

            pendingAccount = acc;
            pendingCard = cardEl;

            const friendlyName = acc.name ? acc.name : (acc.email ? acc.email.split('@')[0] : 'Usuario');
            if (roleModalName) roleModalName.textContent = friendlyName;
            if (roleModalEmail) roleModalEmail.textContent = acc.email || '';

            roleModal.classList.remove('hidden');
            roleModal.classList.add('flex');

            requestAnimationFrame(function(){
                roleModalPanel.style.opacity = '1';
                roleModalPanel.style.transform = 'translateY(0) scale(1)';
            });

            document.body.style.overflow = 'hidden';
        }

        function closeRoleModal(){
            if (! roleModal || ! roleModalPanel) return;

            roleModalPanel.style.opacity = '0';
            roleModalPanel.style.transform = 'translateY(12px) scale(.98)';

            setTimeout(function(){
                roleModal.classList.add('hidden');
                roleModal.classList.remove('flex');
                document.body.style.overflow = '';
            }, 220);
        }

        function chooseRole(role){
            const acc = pendingAccount;
            const cardEl = pendingCard;
            closeRoleModal();
            pendingAccount = null;
            pendingCard = null;
            if (acc && cardEl) {
                proceedWithAccount(acc, cardEl, role);
            }
        }

        function proceedWithAccount(acc, cardEl, preferredRole){
            const roleSlug = preferredRole ? String(preferredRole).toLowerCase() : null;

            if (acc.signed) {
                try {
                    const target = new URL(acc.signed, window.location.origin);
                    if (roleSlug) target.searchParams.set('preferred_role', roleSlug);
                    window.location = target.toString();
                } catch (err) {
                    let target = acc.signed;
                    if (roleSlug) {
                        target += (target.indexOf('?') >= 0 ? '&' : '?') + 'preferred_role=' + encodeURIComponent(roleSlug);
                    }
                    window.location = target;
                }
                return;
            }

            if (acc.token) {
                if (cardEl) cardEl.classList.add('opacity-80');
                const token = acc.token;
                const csrfInput = document.querySelector('input[name="_token"]');
                const csrf = csrfInput ? csrfInput.value : '';

                try {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = "{{ route('device.login') }}";
                    form.style.display = 'none';

                    const csrfHidden = document.createElement('input');
                    csrfHidden.type = 'hidden';
                    csrfHidden.name = '_token';
                    csrfHidden.value = csrf;

                    const emailHidden = document.createElement('input');
                    emailHidden.type = 'hidden';
                    emailHidden.name = 'email';
                    emailHidden.value = acc.email;

                    const tokenHidden = document.createElement('input');
                    tokenHidden.type = 'hidden';
                    tokenHidden.name = 'token';
                    tokenHidden.value = token;

                    form.appendChild(csrfHidden);
                    form.appendChild(emailHidden);
                    form.appendChild(tokenHidden);

                    if (roleSlug) {
                        const roleHidden = document.createElement('input');
                        roleHidden.type = 'hidden';
                        roleHidden.name = 'preferred_role';
                        roleHidden.value = roleSlug;
                        form.appendChild(roleHidden);
                    }

                    document.body.appendChild(form);
                    form.submit();
                } catch (err) {
                    console.error('device-login form submit error', err);
                    emailInput.value = acc.email;
                    if (roleSlug) activatePreferredRole(roleSlug);
                    const pwd = document.querySelector('input[name="password"]');
                    if (pwd) pwd.focus();
                    hideSaved();
                } finally {
                    setTimeout(function(){ if (cardEl) cardEl.classList.remove('opacity-80'); }, 600);
                }

                return;
            }

            emailInput.value = acc.email;
            if (roleSlug) activatePreferredRole(roleSlug);
            const pwdFallback = document.querySelector('input[name="password"]');
            if (pwdFallback) pwdFallback.focus();
            hideSaved();
        }

        function handleAccountAction(acc, cardEl, preferredRole){
            const roles = normalizeRoles(acc.roles || []);
            let chosenRole = preferredRole ? String(preferredRole).toLowerCase() : null;

            if (! chosenRole) {
                const hasAnfitrion = roles.includes('anfitrion');
                const hasProveedor = roles.includes('proveedor');
                if (hasAnfitrion && hasProveedor) {
                    openRoleModal(acc, cardEl);
                    return;
                }

                if (hasAnfitrion && ! hasProveedor) chosenRole = 'anfitrion';
                if (hasProveedor && ! hasAnfitrion) chosenRole = 'proveedor';
            }

            proceedWithAccount(acc, cardEl, chosenRole);
        }

        function setBackButtonEnabled(enabled){
            if (! backToSaved) return;
            backToSaved.disabled = ! enabled;
            if (enabled) {
                backToSaved.style.opacity = '';
                backToSaved.setAttribute('aria-disabled', 'false');
            } else {
                backToSaved.style.opacity = '0.75';
                backToSaved.setAttribute('aria-disabled', 'true');
            }
        }

        function renderSaved(){
            const list = loadSaved();
            const hasSaved = Array.isArray(list) && list.length > 0;
            savedList.innerHTML = '';

            if (! hasSaved) {
                savedList.innerHTML = '<div class="p-4 bg-white border rounded text-sm text-gray-600">No hay cuentas guardadas.</div>';
                setBackButtonEnabled(false);
                if (savedSection.classList.contains('hidden')) {
                    backToSaved.classList.remove('hidden');
                }
                return;
            }

            setBackButtonEnabled(true);

            list.forEach(function(acc, idx){
                const card = document.createElement('div');
                card.className = 'p-3 bg-white border rounded-lg cursor-pointer hover:shadow-md transition relative';
                card.setAttribute('data-idx', idx);

                let expiryText = '';
                if (acc.expires_at) {
                    try {
                        let expValue = acc.expires_at;
                        if (typeof expValue === 'number' && expValue < 1e12) expValue *= 1000;
                        if (typeof expValue === 'string' && /^\d+$/.test(expValue)) {
                            const numeric = Number(expValue);
                            expValue = numeric < 1e12 ? numeric * 1000 : numeric;
                        }
                        const exp = new Date(expValue);
                        if (! Number.isNaN(exp.getTime())) {
                            const diffMs = exp.getTime() - Date.now();
                            if (diffMs <= 0) {
                                expiryText = 'Expirado';
                            } else {
                                const totalHours = Math.floor(diffMs / 3600000);
                                if (totalHours <= 0) {
                                    expiryText = 'Expira en: <1h';
                                } else {
                                    const days = Math.floor(totalHours / 24);
                                    const hours = totalHours % 24;
                                    expiryText = 'Expira en: ' + days + 'd ' + hours + 'h';
                                }
                            }
                        }
                    } catch (err) {
                        expiryText = '';
                    }
                }

                const roles = normalizeRoles(acc.roles || []);
                const hasAnfitrion = roles.includes('anfitrion');
                const hasProveedor = roles.includes('proveedor');
                let roleBadge = '';
                if (hasAnfitrion && hasProveedor) {
                    roleBadge = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gradient-to-r from-indigo-500/10 via-purple-500/10 to-pink-500/10 text-indigo-600">Múltiples roles</span>';
                } else if (hasAnfitrion) {
                    roleBadge = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-600">👤 Anfitrión</span>';
                } else if (hasProveedor) {
                    roleBadge = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-pink-50 text-pink-600">💜 Proveedor</span>';
                }

                const nameSafe = acc.name ? escapeHtml(acc.name) : 'Usuario';
                const emailSafe = acc.email ? escapeHtml(acc.email) : '';
                const initialSafe = escapeHtml((acc.name || acc.email || 'U').charAt(0).toUpperCase());
                const roleMarkup = roleBadge ? '<div class="mt-1">' + roleBadge + '</div>' : '';
                const expiryMarkup = expiryText ? '<div class="text-xs text-gray-400 mt-2">' + escapeHtml(expiryText) + '</div>' : '';

                card.innerHTML = `
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-full bg-gradient-to-r from-indigo-600 to-pink-500 text-white flex items-center justify-center font-medium">${initialSafe}</div>
                            <div>
                                <div class="text-sm font-medium">${nameSafe}</div>
                                <div class="text-xs text-gray-500">${emailSafe}</div>
                                ${roleMarkup}
                                ${expiryMarkup}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button data-idx="${idx}" class="remove-account text-sm text-red-500">✕</button>
                        </div>
                    </div>`;

                card.addEventListener('click', function(e){
                    if (e.target && e.target.classList && e.target.classList.contains('remove-account')) return;
                    const currentList = loadSaved();
                    const current = currentList[idx];
                    if (! current) return;
                    handleAccountAction(current, card, null);
                });

                savedList.appendChild(card);
            });

            savedList.querySelectorAll('.remove-account').forEach(function(btn){
                btn.addEventListener('click', function(e){
                    e.stopPropagation();
                    const idx = parseInt(this.dataset.idx, 10);
                    const list = loadSaved();
                    list.splice(idx, 1);
                    saveSaved(list);
                    renderSaved();
                });
            });
        }

        async function hydrateFromServer(){
            if (hydrating) return;
            hydrating = true;
            try {
                const resp = await fetch('/trusted-devices', { method: 'GET', credentials: 'same-origin' });
                if (resp.status === 204 || ! resp.ok) return;
                const body = await resp.json();
                let payload = [];
                if (body) {
                    if (Array.isArray(body.trusted)) payload = body.trusted;
                    else if (Array.isArray(body)) payload = body;
                    else if (body.trusted) payload = [body.trusted];
                    else payload = [body];
                }
                if (payload && payload.length) {
                    const previouslySaved = loadSaved();
                    const hadSaved = previouslySaved.length > 0;
                    saveSaved(payload);
                    renderSaved();
                    if (! hadSaved) {
                        showSaved();
                    } else {
                        setBackButtonEnabled(true);
                    }
                }
            } catch (err) {
                console.debug('hydrateFromServer failed', err);
            } finally {
                hydrating = false;
            }
        }

        function showSaved(){
            renderSaved();
            savedSection.classList.remove('hidden');
            loginForm.classList.add('hidden');
            quickAccessBar.classList.remove('hidden');
            backToSaved.classList.add('hidden');
        }

        function hideSaved(){
            savedSection.classList.add('hidden');
            loginForm.classList.remove('hidden');
            quickAccessBar.classList.add('hidden');
            backToSaved.classList.remove('hidden');
            // Siempre habilitar el botón para permitir volver
            setBackButtonEnabled(true);
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function(){ hideSaved(); });
        }
        if (backToSaved) {
            backToSaved.addEventListener('click', function(e){ 
                e.preventDefault();
                if (this.disabled) return;
                showSaved(); 
            });
        }
        if (addOther) {
            addOther.addEventListener('click', function(){ hideSaved(); });
        }

        if (roleModal) {
            roleModal.addEventListener('click', function(e){
                if (e.target === roleModal) {
                    closeRoleModal();
                    pendingAccount = null;
                    pendingCard = null;
                }
            });
            document.addEventListener('keydown', function(e){
                if (e.key === 'Escape' && ! roleModal.classList.contains('hidden')) {
                    closeRoleModal();
                    pendingAccount = null;
                    pendingCard = null;
                }
            });
        }
        if (roleChoiceClose) {
            roleChoiceClose.addEventListener('click', function(){
                closeRoleModal();
                pendingAccount = null;
                pendingCard = null;
            });
        }
        if (roleChoiceCancel) {
            roleChoiceCancel.addEventListener('click', function(){
                closeRoleModal();
                pendingAccount = null;
                pendingCard = null;
            });
        }
        Array.prototype.forEach.call(roleChoiceButtons, function(btn){
            btn.addEventListener('click', function(){
                chooseRole(this.dataset.roleOption);
            });
        });

        if (upgradeModal && upgradePanel && upgradeModal.dataset.open === '1') {
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(function(){
                upgradePanel.style.opacity = '1';
                upgradePanel.style.transform = 'translateY(0) scale(1)';
            });
        }

        function submitUpgradeCancel(){
            if (upgradeCancelForm) {
                upgradeCancelForm.submit();
            }
        }

        if (upgradeModal) {
            upgradeModal.addEventListener('click', function(e){
                if (e.target === upgradeModal) {
                    submitUpgradeCancel();
                }
            });
        }
        if (upgradeClose) {
            upgradeClose.addEventListener('click', function(){ submitUpgradeCancel(); });
        }
        document.addEventListener('keydown', function(e){
            if (e.key === 'Escape' && upgradeModal && upgradeModal.dataset.open === '1') {
                submitUpgradeCancel();
            }
        });

        loginForm.addEventListener('submit', function(){
            try {
                if (rememberCheckbox && rememberCheckbox.checked) {
                    const email = (emailInput && emailInput.value || '').trim();
                    if (email) {
                        const list = loadSaved();
                        if (! list.some(function(a){ return a.email === email; })) {
                            list.unshift({ email: email });
                            if (list.length > 6) list.pop();
                            saveSaved(list);
                        }
                    }
                }
            } catch (err) {
                console.error('save remembered failed', err);
            }
        });

        (function init(){
            const old = '{{ old('email') }}';
            const list = loadSaved();
            const hasSaved = Array.isArray(list) && list.length > 0;
            const missingExpiry = hasSaved ? list.some(function(acc){ return ! acc.expires_at; }) : true;

            if (hasSaved) {
                showSaved();
            } else if (old && list.some(function(a){ return a.email === old; })) {
                showSaved();
            } else {
                quickAccessBar.classList.add('hidden');
                backToSaved.classList.remove('hidden');
                // Habilitar el botón para permitir volver aunque no haya cuentas
                setBackButtonEnabled(true);
                savedSection.classList.add('hidden');
                loginForm.classList.remove('hidden');
            }

            if (missingExpiry) {
                hydrateFromServer();
            }
        })();
    })();
</script>
    @if(config('app.debug'))
    <div id="evify-debug" class="fixed bottom-4 right-4 z-50 max-w-md p-3 bg-white border rounded shadow-lg text-xs" style="display:none; font-family:monospace;">
        <strong class="block mb-2">Debug: saved accounts / cookie</strong>
        <div id="evify-debug-content">Cargando...</div>
        <button id="evify-debug-refresh" class="mt-2 text-blue-600 underline text-sm">Refrescar</button>
    </div>
    <script>
        (function(){
            // read cookie helper
            function readCookie(name){ const m = document.cookie.match('(^|;)\\s*' + name + '\\s*=\\s*([^;]+)'); return m ? decodeURIComponent(m.pop()) : null; }

            // Try canonical cookie names and show helpful debug info
            async function refresh(){
                const names = ['trusted_device','evify_device','evify_device_v1'];
                let cookieName = null;
                let cookieVal = null;
                for(const n of names){ const v = readCookie(n); if(v){ cookieName = n; cookieVal = v; break; } }

                // Try to show parsed JSON when possible, otherwise show a short preview (useful when encrypted)
                let cookieParsed = null;
                if(cookieVal){
                    try{ cookieParsed = JSON.parse(cookieVal); }
                    catch(e){ cookieParsed = null; }
                }

                let ls = null; try{ ls = JSON.parse(localStorage.getItem('evify_saved_accounts_v1') || 'null'); }catch(e){ ls = 'parse error'; }

                let out = '';
                if(cookieName){
                    out += 'cookie name: ' + cookieName + '\n';
                    if(cookieParsed){ out += 'cookie json: ' + JSON.stringify(cookieParsed) + '\n\n'; }
                    else { out += 'cookie raw (preview): ' + (cookieVal.length > 120 ? cookieVal.slice(0,120) + '...[len:' + cookieVal.length + ']' : cookieVal) + '\n\n'; }
                } else {
                    out += 'cookie: none found (tried: ' + names.join(',') + ')\n\n';
                }

                out += 'localStorage: ' + JSON.stringify(ls) + '\n\n';

                // Try server-side fallback to decrypt/augment trusted devices
                try{
                    const resp = await fetch('/trusted-devices', { method: 'GET', credentials: 'same-origin' });
                    if(resp.ok){
                        const body = await resp.json();

                        // === GUARDAR EN LOCALSTORAGE ===
                        if (body && Array.isArray(body.trusted)) {
                            try {
                                localStorage.setItem('evify_saved_accounts_v1', JSON.stringify(body.trusted));
                                if (typeof renderSaved === 'function') renderSaved();
                            } catch (e) {
                                // don't break debug UI on quota/serialization errors
                                console.debug('failed to write trusted devices to localStorage', e);
                            }
                        }

                        // Sanitizar solo para debug visible
                        let sanitized = null;
                        if(body && Array.isArray(body.trusted)){
                            sanitized = body.trusted.map(e=>({
                                email: e.email || null,
                                device: e.device || null,
                                has_signed: !!e.signed,
                                expiry: e.expires_at || null,
                                has_token: !!e.token,
                            }));
                        } else if(body && body.email){
                            sanitized = [{ email: body.email, device: body.device || null, has_signed: !!body.signed, expiry: !!body.expires_at, has_token: !!body.token }];
                        }
                        out += '/trusted-devices (sanitized): ' + JSON.stringify(sanitized);
                    } else if(resp.status === 204){
                        out += '/trusted-devices response: 204 (no content)';
                    } else {
                        out += '/trusted-devices response: http ' + resp.status;
                    }
                }catch(e){ out += '/trusted-devices fetch failed: ' + e.message; }

                document.getElementById('evify-debug-content').textContent = out;
            }

            document.getElementById('evify-debug-refresh').addEventListener('click', refresh);
            // initial call
            refresh();
        })();
    </script>
    @endif
@endsection
