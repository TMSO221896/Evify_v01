@extends('layouts.app')

@section('title', 'Verificación en dos pasos')

@section('content')
<div id="twofactor-login-root" class="max-w-lg mx-auto" data-email="{{ $payload['email'] }}" data-expires-at="{{ $payload['expires_at'] }}" data-attempts="{{ $payload['attempts'] }}" data-max-attempts="{{ $payload['max_attempts'] }}">
    <div class="bg-white rounded-3xl shadow-xl p-10">
        <div class="w-16 h-16 rounded-2xl bg-gradient-to-r from-indigo-600 to-purple-500 text-white flex items-center justify-center mx-auto">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 11c1.38 0 2.5-1.12 2.5-2.5S13.38 6 12 6s-2.5 1.12-2.5 2.5S10.62 11 12 11zm0 0c2.21 0 4 1.79 4 4v1H8v-1c0-2.21 1.79-4 4-4z" />
            </svg>
        </div>
        <h1 class="text-2xl font-semibold text-center mt-6">Verificación en dos pasos</h1>
        <p class="text-sm text-gray-600 text-center mt-2">Ingresa el código de 6 dígitos que enviamos a:</p>
        <p class="text-center text-indigo-600 font-semibold text-sm" id="twofactor-email"></p>

        <form id="twofactor-verify-form" method="POST" action="{{ route('twofactor.challenge.verify') }}" class="mt-6">
            @csrf
            <div class="grid grid-cols-6 gap-2 justify-items-center">
                @for ($i = 0; $i < 6; $i++)
                    <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="twofactor-digit w-12 h-12 rounded-xl border text-center text-xl font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500" autocomplete="one-time-code" data-index="{{ $i }}">
                @endfor
            </div>
        </form>

        <div class="mt-6 text-center text-sm text-gray-600">
            El código expira en: <span id="twofactor-countdown" class="font-semibold text-indigo-600">5:00</span>
        </div>
        <div class="mt-2 text-center text-xs text-gray-500" id="twofactor-attempts">Intentos fallidos: 0/2</div>
        <div id="twofactor-alert" class="mt-3 text-center text-sm font-medium"></div>

        <div class="mt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <button id="twofactor-resend" type="button" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">Reenviar código</button>
            <form id="twofactor-cancel-form" method="POST" action="{{ route('twofactor.challenge.cancel') }}" class="inline">
                @csrf
                <button type="submit" class="text-sm text-gray-500 hover:text-gray-700">Cancelar y volver al inicio de sesión</button>
            </form>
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

<form id="twofactor-resend-form" method="POST" action="{{ route('twofactor.challenge.resend') }}" class="hidden">
    @csrf
</form>
<script>
(function(){
    const root = document.getElementById('twofactor-login-root');
    if (!root) return;

    const emailLabel = document.getElementById('twofactor-email');
    const digitInputs = root.querySelectorAll('.twofactor-digit');
    const countdownEl = document.getElementById('twofactor-countdown');
    const attemptsEl = document.getElementById('twofactor-attempts');
    const alertBox = document.getElementById('twofactor-alert');
    const resendBtn = document.getElementById('twofactor-resend');
    const resendForm = document.getElementById('twofactor-resend-form');
    const verifyForm = document.getElementById('twofactor-verify-form');

    emailLabel.textContent = root.dataset.email || '';

    const state = {
        expiresAt: Date.parse(root.dataset.expiresAt || new Date().toISOString()),
        timer: null,
        attempts: Number(root.dataset.attempts || 0),
        maxAttempts: Number(root.dataset.maxAttempts || 2),
        locked: false,
    };

    state.locked = state.attempts >= state.maxAttempts;

    const formatCountdown = (ms) => {
        const totalSeconds = Math.max(0, Math.floor(ms / 1000));
        const minutes = Math.floor(totalSeconds / 60);
        const seconds = totalSeconds % 60;
        return minutes + ':' + (seconds < 10 ? '0' + seconds : seconds);
    };

    const updateAttempts = () => {
        attemptsEl.textContent = 'Intentos fallidos: ' + state.attempts + '/' + state.maxAttempts;
    };

    const stopTimer = () => {
        if (state.timer) {
            clearInterval(state.timer);
            state.timer = null;
        }
    };

    const startTimer = () => {
        stopTimer();
        const tick = () => {
            const remaining = state.expiresAt - Date.now();
            countdownEl.textContent = formatCountdown(remaining);
            if (remaining <= 0) {
                stopTimer();
                handleExpired();
            }
        };
        tick();
        state.timer = setInterval(tick, 1000);
    };

    const handleExpired = () => {
        alertBox.textContent = 'El código ha expirado. Solicita uno nuevo.';
        alertBox.className = 'mt-3 text-center text-sm font-semibold text-red-600';
        digitInputs.forEach(input => input.disabled = true);
        state.locked = true;
    };

    const resetDigits = () => {
        digitInputs.forEach(input => {
            input.value = '';
            input.disabled = state.locked;
            input.classList.remove('border-red-500', 'border-emerald-500', 'bg-emerald-50');
        });
        if (!state.locked) {
            digitInputs[0].focus();
        }
    };

    const collectCode = () => Array.from(digitInputs).map(input => input.value).join('');

    const submitCode = (code) => {
        const formData = new FormData(verifyForm);
        formData.append('code', code);
        digitInputs.forEach(i => i.disabled = true);

        fetch(verifyForm.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: formData,
        }).then(async (response) => {
            const data = await response.json().catch(() => ({}));
            if (response.status === 440 || data.status === 'expired-session' || data.status === 'missing-user') {
                window.location.href = '{{ route('login') }}';
                return;
            }
            if (response.ok && data.status === 'ok') {
                alertBox.textContent = 'Verificación completada. Redirigiendo…';
                alertBox.className = 'mt-3 text-center text-sm font-semibold text-emerald-600';
                digitInputs.forEach(input => {
                    input.classList.remove('border-red-500');
                    input.classList.add('border-emerald-500', 'bg-emerald-50');
                });
                stopTimer();
                setTimeout(() => {
                    window.location.href = data.redirect || '/';
                }, 600);
            } else {
                digitInputs.forEach(input => {
                    input.disabled = false;
                    input.classList.remove('border-emerald-500', 'bg-emerald-50');
                    input.classList.add('border-red-500');
                });
                state.attempts = data.attempts ?? state.attempts;
                state.maxAttempts = data.max_attempts ?? state.maxAttempts;
                updateAttempts();
                alertBox.textContent = data.message || 'Código incorrecto.';
                alertBox.className = 'mt-3 text-center text-sm font-semibold text-red-600';

                if (data.status === 'locked' || response.status === 423 || data.status === 'expired' || data.status === 'missing') {
                    digitInputs.forEach(input => input.disabled = true);
                    state.locked = true;
                    stopTimer();
                    countdownEl.textContent = '0:00';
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
            if (response.status === 440 || data.status === 'expired-session' || data.status === 'missing-user') {
                window.location.href = '{{ route('login') }}';
                return;
            }
            if (response.ok && data.status === 'ok') {
                state.attempts = data.attempts || 0;
                state.maxAttempts = data.max_attempts || state.maxAttempts;
                state.locked = false;
                alertBox.textContent = 'Hemos enviado un nuevo código.';
                alertBox.className = 'mt-3 text-center text-sm font-semibold text-indigo-600';
                digitInputs.forEach(input => { input.disabled = false; input.value = ''; input.classList.remove('border-red-500', 'border-emerald-500', 'bg-emerald-50'); });
                state.expiresAt = Date.parse(data.expires_at);
                updateAttempts();
                startTimer();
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

    digitInputs.forEach((input, idx) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '').slice(0, 1);
            if (input.value && idx < digitInputs.length - 1) {
                digitInputs[idx + 1].focus();
            }
            const code = collectCode();
            if (code.length === 6) {
                submitCode(code);
            }
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !input.value && idx > 0) {
                digitInputs[idx - 1].focus();
            }
        });
    });

    resendBtn?.addEventListener('click', handleResend);

    updateAttempts();
    resetDigits();
    if (!state.locked) {
        startTimer();
    } else {
        countdownEl.textContent = '0:00';
    }
})();
</script>
@endsection
