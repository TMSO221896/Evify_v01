@extends('layouts.app')

@section('title', 'Seguridad de Cuenta')

@section('content')
<div id="security-root" class="max-w-4xl mx-auto" data-two-factor-enabled="{{ $twoFactorEnabled ? '1' : '0' }}" data-pending-challenge='@json($pendingChallenge)'>
    <div class="mb-8">
        <h1 class="text-3xl font-semibold text-gray-800">Seguridad</h1>
        <p class="text-sm text-gray-500 mt-1">Protege tu cuenta con factores adicionales de seguridad.</p>
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-2xl shadow border border-gray-100 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-indigo-600 font-semibold text-sm uppercase tracking-wide">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-indigo-600">🔐</span>
                    Verificación en dos pasos
                </div>
                <p class="mt-2 text-sm text-gray-600 max-w-xl">
                    Añade una capa extra de protección solicitando un código de 6 dígitos cada vez que actives esta medida. Te enviaremos el código por correo electrónico.
                </p>
                <div class="mt-3 inline-flex items-center gap-2 text-sm" id="two-factor-status">
                    @if($twoFactorEnabled)
                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-emerald-700 font-medium">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            Activa desde {{ $twoFactorConfirmedAt?->format('d/m/Y H:i') ?? 'hoy' }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1 text-red-600 font-medium">
                            <span class="h-2 w-2 rounded-full bg-red-500"></span>
                            Actualmente desactivada
                        </span>
                    @endif
                </div>
            </div>
            <div class="flex flex-col items-start md:items-end gap-2">
                <button
                    id="two-factor-activate"
                    type="button"
                    class="px-5 py-2 rounded-xl font-semibold text-white bg-gradient-to-r transition disabled:opacity-60 disabled:cursor-not-allowed {{ $twoFactorEnabled ? 'from-rose-500 to-red-500 hover:from-rose-600 hover:to-red-600' : 'from-indigo-600 to-purple-500 hover:from-indigo-700 hover:to-purple-600' }}"
                >
                    {{ $twoFactorEnabled ? 'Desactivar verificación en dos pasos' : 'Activar verificación en dos pasos' }}
                </button>
                <small id="two-factor-hint" class="text-xs text-gray-400">
                    {{ $twoFactorEnabled ? 'Se solicitará tu contraseña para desactivar esta medida.' : 'Se solicitará tu contraseña antes de continuar.' }}
                </small>
            </div>
        </div>

        <div id="two-factor-feedback" class="hidden"></div>
    </div>
</div>

<!-- Modal: confirm password -->
<div id="two-factor-password-modal" class="fixed inset-0 z-50 hidden items-center justify-center px-4" aria-hidden="true">
    <div class="absolute inset-0 bg-black/45 backdrop-blur-sm"></div>
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden relative transform opacity-0 scale-95 transition-all duration-300">
        <button type="button" id="two-factor-password-close" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600" aria-label="Cerrar">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <div class="p-8">
            <h2 id="two-factor-password-title" class="text-xl font-semibold text-gray-800">Confirma tu contraseña</h2>
            <p id="two-factor-password-description" class="text-sm text-gray-500 mt-1">Necesitamos verificar que eres tú antes de enviar el código de verificación.</p>
            <form
                id="two-factor-password-form"
                method="POST"
                action="{{ route('security.2fa.initiate') }}"
                data-mode="{{ $twoFactorEnabled ? 'disable' : 'activate' }}"
                data-initiate-action="{{ route('security.2fa.initiate') }}"
                data-disable-action="{{ route('security.2fa.disable') }}"
                class="mt-6 space-y-4"
            >
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700">Contraseña</label>
                    <input type="password" name="password" autocomplete="current-password" required class="mt-1 w-full rounded-lg border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <p id="two-factor-password-error" class="mt-2 text-sm text-red-600 hidden">Contraseña incorrecta.</p>
                </div>
                <button id="two-factor-password-submit" type="submit" class="w-full py-2.5 rounded-lg font-semibold text-white bg-gradient-to-r from-indigo-600 to-purple-500 hover:from-indigo-700 hover:to-purple-600 transition">Continuar</button>
                <div id="two-factor-loading" class="hidden mt-3 flex items-center justify-center gap-2 text-sm font-medium text-indigo-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m7-9h2M3 12H1m16.95 6.95-1.414-1.414M6.464 7.05 5.05 5.636m12.728 0L16.364 7.05M7.05 16.95 5.636 18.364" />
                    </svg>
                    <span>Espera un momento…</span>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: two-factor challenge -->
<div id="two-factor-challenge-modal" class="fixed inset-0 z-50 hidden items-center justify-center px-4" aria-hidden="true" data-active="0">
    <div class="absolute inset-0 bg-black/55 backdrop-blur-sm"></div>
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden relative transform opacity-0 scale-95 transition-all duration-300">
        <div class="p-8">
            <div class="w-14 h-14 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-500 text-white flex items-center justify-center mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 11c1.38 0 2.5-1.12 2.5-2.5S13.38 6 12 6s-2.5 1.12-2.5 2.5S10.62 11 12 11zm0 0c2.21 0 4 1.79 4 4v1H8v-1c0-2.21 1.79-4 4-4z" />
                </svg>
            </div>
            <h2 class="text-2xl font-semibold text-center mt-6">Verificación en dos pasos</h2>
            <p class="text-sm text-gray-600 text-center mt-2">Ingresa el código de 6 dígitos que enviamos a:</p>
            <p class="text-center text-indigo-600 font-semibold text-sm">{{ $user->email }}</p>

            <form id="two-factor-verify-form" method="POST" action="{{ route('security.2fa.verify') }}" class="mt-6">
                @csrf
                <div class="grid grid-cols-6 gap-2 justify-items-center">
                    @for ($i = 0; $i < 6; $i++)
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="two-factor-digit w-12 h-12 rounded-xl border text-center text-xl font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500" autocomplete="one-time-code" data-index="{{ $i }}">
                    @endfor
                </div>
            </form>

            <div class="mt-6 text-center text-sm text-gray-600">
                El código expira en: <span id="two-factor-countdown" class="font-semibold text-indigo-600">5:00</span>
            </div>
            <div class="mt-2 text-center text-xs text-gray-500" id="two-factor-attempts">Intentos fallidos: 0/2</div>
            <div id="two-factor-alert" class="mt-3 text-center text-sm font-medium"></div>

            <div class="mt-6 text-center">
                <button id="two-factor-resend" type="button" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">Reenviar código</button>
            </div>

            <div class="mt-6 bg-indigo-50 rounded-2xl p-4 text-sm text-indigo-700">
                <p class="font-semibold mb-2">Consejos de seguridad:</p>
                <ul class="list-disc list-inside space-y-1 text-xs">
                    <li>No compartas este código con nadie.</li>
                    <li>El código expira en 5 minutos.</li>
                    <li>Revisa tu bandeja de entrada y spam.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<form id="two-factor-resend-form" method="POST" action="{{ route('security.2fa.resend') }}" class="hidden">
    @csrf
</form>
<script>
(function(){
    const root = document.getElementById('security-root');
    if(!root) return;

    const passwordModal = document.getElementById('two-factor-password-modal');
    const challengeModal = document.getElementById('two-factor-challenge-modal');
    const passwordForm = document.getElementById('two-factor-password-form');
    const passwordClose = document.getElementById('two-factor-password-close');
    const passwordError = document.getElementById('two-factor-password-error');
    const passwordTitle = document.getElementById('two-factor-password-title');
    const passwordDescription = document.getElementById('two-factor-password-description');
    const passwordSubmit = document.getElementById('two-factor-password-submit');
    const passwordInput = passwordForm?.querySelector('input[name="password"]');
    const activateBtn = document.getElementById('two-factor-activate');
    const statusContainer = document.getElementById('two-factor-status');
    const feedbackBox = document.getElementById('two-factor-feedback');
    const actionHint = document.getElementById('two-factor-hint');
    const loadingNotice = document.getElementById('two-factor-loading');
    const digitInputs = challengeModal.querySelectorAll('.two-factor-digit');
    const countdownEl = document.getElementById('two-factor-countdown');
    const attemptsEl = document.getElementById('two-factor-attempts');
    const alertBox = document.getElementById('two-factor-alert');
    const resendBtn = document.getElementById('two-factor-resend');
    const resendForm = document.getElementById('two-factor-resend-form');
    const verifyForm = document.getElementById('two-factor-verify-form');

    const modalShow = (modal) => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        const panel = modal.querySelector('.transform');
        requestAnimationFrame(() => {
            panel.style.opacity = '1';
            panel.style.transform = 'translateY(0) scale(1)';
        });
        document.body.style.overflow = 'hidden';
    };
    const modalHide = (modal) => {
        const panel = modal.querySelector('.transform');
        panel.style.opacity = '0';
        panel.style.transform = 'translateY(12px) scale(.96)';
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }, 200);
    };

    const challengeState = {
        active: false,
        expiresAt: null,
        timer: null,
        attempts: 0,
        maxAttempts: 2,
    };

    const formatCountdown = (ms) => {
        const totalSeconds = Math.max(0, Math.floor(ms / 1000));
        const minutes = Math.floor(totalSeconds / 60);
        const seconds = totalSeconds % 60;
        return minutes + ':' + (seconds < 10 ? '0' + seconds : seconds);
    };

    const stopTimer = () => {
        if (challengeState.timer) {
            clearInterval(challengeState.timer);
            challengeState.timer = null;
        }
    };

    const gradientActivate = ['from-indigo-600', 'to-purple-500', 'hover:from-indigo-700', 'hover:to-purple-600'];
    const gradientDisable = ['from-rose-500', 'to-red-500', 'hover:from-rose-600', 'hover:to-red-600'];

    const clearFeedback = () => {
        if (!feedbackBox) return;
        feedbackBox.textContent = '';
        feedbackBox.className = 'hidden';
    };

    const setLoading = (show) => {
        if (!loadingNotice) return;
        if (show) {
            loadingNotice.classList.remove('hidden');
        } else {
            loadingNotice.classList.add('hidden');
        }
    };

    const setActionButtonMode = (enabled) => {
        if (!activateBtn) return;
        const add = enabled ? gradientDisable : gradientActivate;
        const remove = enabled ? gradientActivate : gradientDisable;
        activateBtn.classList.remove(...remove);
        activateBtn.classList.add(...add);
        activateBtn.textContent = enabled
            ? 'Desactivar verificación en dos pasos'
            : 'Activar verificación en dos pasos';
        if (actionHint) {
            actionHint.textContent = enabled
                ? 'Se solicitará tu contraseña para desactivar esta medida.'
                : 'Se solicitará tu contraseña antes de continuar.';
        }
        activateBtn.dataset.mode = enabled ? 'disable' : 'activate';
        if (passwordForm) {
            passwordForm.dataset.mode = enabled ? 'disable' : 'activate';
        }
    };

    const configurePasswordModal = (mode) => {
        if (!passwordForm) return;
        passwordForm.dataset.mode = mode;
        const targetAction = mode === 'disable'
            ? passwordForm.dataset.disableAction
            : passwordForm.dataset.initiateAction;
        if (targetAction) {
            passwordForm.action = targetAction;
        }
        if (passwordTitle) {
            passwordTitle.textContent = mode === 'disable'
                ? 'Introduce tu contraseña para desactivar'
                : 'Confirma tu contraseña';
        }
        if (passwordDescription) {
            passwordDescription.textContent = mode === 'disable'
                ? 'Necesitamos confirmar tu identidad antes de desactivar la verificación en dos pasos.'
                : 'Necesitamos verificar que eres tú antes de enviar el código de verificación.';
        }
        if (passwordSubmit) {
            passwordSubmit.classList.remove(...gradientActivate, ...gradientDisable);
            passwordSubmit.classList.add(...(mode === 'disable' ? gradientDisable : gradientActivate));
            passwordSubmit.textContent = mode === 'disable' ? 'Desactivar' : 'Continuar';
        }
        if (passwordError) {
            passwordError.classList.add('hidden');
            passwordError.textContent = 'Contraseña incorrecta.';
        }
        if (passwordInput) {
            passwordInput.value = '';
        }
        setLoading(false);
    };

    setActionButtonMode(root.dataset.twoFactorEnabled === '1');

    const resetDigits = (focus = true) => {
        digitInputs.forEach(input => {
            input.value = '';
            input.classList.remove('border-red-500', 'border-emerald-500', 'bg-emerald-50');
            input.disabled = false;
        });
        if (focus) {
            digitInputs[0].focus();
        }
    };

    const blockNavigationHandler = (event) => {
        if (!challengeState.active) return;
        event.preventDefault();
        event.returnValue = 'Completa la verificación antes de salir.';
        return 'Completa la verificación antes de salir.';
    };

    const documentClickGuard = (event) => {
        if (!challengeState.active) return;
        const link = event.target.closest('a');
        if (link && !link.dataset.allowChallenge) {
            event.preventDefault();
            alertBox.textContent = 'Completa la verificación en dos pasos antes de navegar.';
            alertBox.className = 'mt-3 text-center text-sm font-semibold text-red-600';
        }
    };

    const setChallengeActive = (active) => {
        challengeState.active = active;
        if (active) {
            window.addEventListener('beforeunload', blockNavigationHandler);
            document.addEventListener('click', documentClickGuard, true);
        } else {
            window.removeEventListener('beforeunload', blockNavigationHandler);
            document.removeEventListener('click', documentClickGuard, true);
        }
    };

    const updateAttemptsLabel = () => {
        attemptsEl.textContent = 'Intentos fallidos: ' + challengeState.attempts + '/' + challengeState.maxAttempts;
    };

    const showFeedback = (message, type = 'success') => {
        feedbackBox.textContent = message;
        feedbackBox.className = 'mt-4 text-sm rounded-lg px-3 py-2 ' + (type === 'success'
            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
            : 'bg-red-50 text-red-600 border border-red-200');
    };

    const updateStatusBadge = (enabled, timestampText = null) => {
        if (enabled) {
            statusContainer.innerHTML = '<span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-emerald-700 font-medium"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> Activada' + (timestampText ? ' desde ' + timestampText : '') + '</span>';
        } else {
            statusContainer.innerHTML = '<span class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1 text-red-600 font-medium"><span class="h-2 w-2 rounded-full bg-red-500"></span> Actualmente desactivada</span>';
        }
        root.dataset.twoFactorEnabled = enabled ? '1' : '0';
        setActionButtonMode(enabled);
    };

    const startCountdown = () => {
        stopTimer();
        const tick = () => {
            const remaining = challengeState.expiresAt - Date.now();
            countdownEl.textContent = formatCountdown(remaining);
            if (remaining <= 0) {
                stopTimer();
                handleExpired();
            }
        };
        tick();
        challengeState.timer = setInterval(tick, 1000);
    };

    const handleExpired = () => {
        alertBox.textContent = 'El código ha expirado. Solicita uno nuevo.';
        alertBox.className = 'mt-3 text-center text-sm font-semibold text-red-600';
        digitInputs.forEach(input => input.disabled = true);
        setChallengeActive(true);
    };

    const openChallenge = (meta) => {
        clearFeedback();
        challengeState.expiresAt = Date.parse(meta.expires_at);
        challengeState.attempts = meta.attempts || 0;
    challengeState.maxAttempts = meta.max_attempts || 2;
        updateAttemptsLabel();
        alertBox.textContent = '';
        alertBox.className = 'mt-3 text-center text-sm font-medium';
        resendBtn.classList.remove('pointer-events-none', 'opacity-40');
        resetDigits(false);
        if (challengeState.attempts >= challengeState.maxAttempts) {
            digitInputs.forEach(input => input.disabled = true);
            alertBox.textContent = 'Demasiados intentos. Solicita un nuevo código.';
            alertBox.className = 'mt-3 text-center text-sm font-semibold text-red-600';
        } else {
            digitInputs[0].focus();
        }
        modalShow(challengeModal);
        setChallengeActive(true);
        startCountdown();
    };

    const closeChallenge = () => {
        stopTimer();
        setChallengeActive(false);
        modalHide(challengeModal);
        setLoading(false);
    };

    const submitPassword = (form) => {
        if (!form) return;
        passwordError.classList.add('hidden');
        const formData = new FormData(form);
        const mode = form.dataset.mode || (root.dataset.twoFactorEnabled === '1' ? 'disable' : 'activate');
        const actionUrl = mode === 'disable'
            ? form.dataset.disableAction || form.action
            : form.dataset.initiateAction || form.action;

        if (mode === 'activate') {
            setLoading(true);
        }

        fetch(actionUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
            },
            body: formData,
        }).then(async (response) => {
            const data = await response.json().catch(() => ({}));
            if (response.ok) {
                form.reset();
                modalHide(passwordModal);

                if (mode === 'disable') {
                    if (challengeModal && challengeModal.classList.contains('flex')) {
                        closeChallenge();
                    }
                    challengeState.attempts = 0;
                    challengeState.expiresAt = null;
                    updateAttemptsLabel();
                    countdownEl.textContent = '5:00';
                    alertBox.textContent = '';
                    digitInputs.forEach(input => {
                        input.disabled = false;
                        input.value = '';
                        input.classList.remove('border-red-500', 'border-emerald-500', 'bg-emerald-50');
                    });
                    root.dataset.pendingChallenge = '';
                    updateStatusBadge(false);
                    showFeedback(data.message || 'La verificación en dos pasos se desactivó.');
                } else {
                    clearFeedback();
                    openChallenge(data);
                }
            } else if (response.status === 422) {
                const message = data?.errors?.password?.[0] || data.message || 'La contraseña no coincide.';
                passwordError.textContent = message;
                passwordError.classList.remove('hidden');
            } else if (response.status === 409) {
                const fallback409 = mode === 'disable'
                    ? 'La verificación en dos pasos ya está desactivada.'
                    : 'La verificación en dos pasos ya se encuentra activa.';
                passwordError.textContent = data.message || fallback409;
                passwordError.classList.remove('hidden');
            } else {
                const fallback = mode === 'disable'
                    ? 'No se pudo desactivar la verificación. Inténtalo más tarde.'
                    : 'No se pudo iniciar la verificación. Inténtalo más tarde.';
                passwordError.textContent = data.message || fallback;
                passwordError.classList.remove('hidden');
            }
            if (mode === 'activate') {
                setLoading(false);
            }
        }).catch(() => {
            passwordError.textContent = 'Error de conexión. Inténtalo nuevamente.';
            passwordError.classList.remove('hidden');
            setLoading(false);
        });
    };

    const collectCode = () => Array.from(digitInputs).map(input => input.value).join('');

    const handleVerification = (code) => {
        const formData = new FormData(verifyForm);
        formData.append('code', code);
        digitInputs.forEach(i => i.disabled = true);

        fetch(verifyForm.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: formData,
        }).then(async (response) => {
            const data = await response.json().catch(() => ({}));
            if (response.ok && data.status === 'ok') {
                alertBox.textContent = data.message || 'Verificación completada.';
                alertBox.className = 'mt-3 text-center text-sm font-semibold text-emerald-600';
                digitInputs.forEach(input => {
                    input.classList.remove('border-red-500');
                    input.classList.add('border-emerald-500', 'bg-emerald-50');
                });
                setTimeout(() => {
                    closeChallenge();
                    updateStatusBadge(true, new Date().toLocaleString());
                    showFeedback(data.message || 'La verificación en dos pasos está activa.');
                }, 900);
            } else {
                digitInputs.forEach(input => {
                    input.disabled = false;
                    input.classList.remove('border-emerald-500', 'bg-emerald-50');
                    input.classList.add('border-red-500');
                });
                challengeState.attempts = data.attempts ?? challengeState.attempts;
                updateAttemptsLabel();
                alertBox.textContent = data.message || 'Código incorrecto.';
                alertBox.className = 'mt-3 text-center text-sm font-semibold text-red-600';

                if (data.status === 'locked' || response.status === 423) {
                    digitInputs.forEach(input => input.disabled = true);
                } else if (data.status === 'missing' || data.status === 'expired') {
                    digitInputs.forEach(input => input.disabled = true);
                    challengeState.attempts = data.attempts ?? challengeState.maxAttempts;
                    updateAttemptsLabel();
                    stopTimer();
                    challengeState.expiresAt = Date.now();
                    countdownEl.textContent = '0:00';
                    root.dataset.pendingChallenge = '';
                } else {
                    setTimeout(() => resetDigits(), 250);
                }
            }
        }).catch(() => {
            alertBox.textContent = 'No pudimos validar el código. Revisa tu conexión.';
            alertBox.className = 'mt-3 text-center text-sm font-semibold text-red-600';
            digitInputs.forEach(input => input.disabled = false);
        });
    };

    const handleResend = () => {
        resendBtn.classList.add('pointer-events-none', 'opacity-40');
        const formData = new FormData(resendForm);
        fetch(resendForm.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: formData,
        }).then(async (response) => {
            const data = await response.json().catch(() => ({}));
            if (response.ok && data.status === 'ok') {
                challengeState.attempts = data.attempts || 0;
                challengeState.maxAttempts = data.max_attempts || challengeState.maxAttempts;
                updateAttemptsLabel();
                alertBox.textContent = 'Hemos enviado un nuevo código.';
                alertBox.className = 'mt-3 text-center text-sm font-semibold text-indigo-600';
                digitInputs.forEach(input => { input.disabled = false; input.value = ''; input.classList.remove('border-red-500'); });
                challengeState.expiresAt = Date.parse(data.expires_at);
                startCountdown();
                digitInputs[0].focus();
            } else {
                alertBox.textContent = data.message || 'No pudimos reenviar el código.';
                alertBox.className = 'mt-3 text-center text-sm font-semibold text-red-600';
            }
        }).catch(() => {
            alertBox.textContent = 'Error de conexión al reenviar el código.';
            alertBox.className = 'mt-3 text-center text-sm font-semibold text-red-600';
        }).finally(() => {
            resendBtn.classList.remove('pointer-events-none', 'opacity-40');
        });
    };

    activateBtn?.addEventListener('click', () => {
        const mode = root.dataset.twoFactorEnabled === '1' ? 'disable' : 'activate';
        configurePasswordModal(mode);
        modalShow(passwordModal);
        passwordInput?.focus();
    });

    passwordForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        submitPassword(passwordForm);
    });

    passwordModal?.addEventListener('click', (e) => {
        if (e.target === passwordModal) {
            modalHide(passwordModal);
        }
    });

    passwordClose?.addEventListener('click', () => modalHide(passwordModal));

    digitInputs.forEach((input, idx) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '').slice(0, 1);
            if (input.value && idx < digitInputs.length - 1) {
                digitInputs[idx + 1].focus();
            }
            const code = collectCode();
            if (code.length === 6) {
                handleVerification(code);
            }
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !input.value && idx > 0) {
                digitInputs[idx - 1].focus();
            }
        });
    });

    resendBtn?.addEventListener('click', handleResend);

    const pending = root.dataset.pendingChallenge ? JSON.parse(root.dataset.pendingChallenge) : null;
    if (pending && root.dataset.twoFactorEnabled !== '1') {
        openChallenge(pending);
    }
})();
</script>
@endsection
