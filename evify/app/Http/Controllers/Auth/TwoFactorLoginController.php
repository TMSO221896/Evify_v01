<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Services\TwoFactorCodeService;
use App\Services\TrustedDeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TwoFactorLoginController extends Controller
{
    public function __construct(
        private readonly TwoFactorCodeService $twoFactorCodes,
        private readonly TrustedDeviceService $trustedDeviceService,
    )
    {
    }

    public function show(Request $request): RedirectResponse|View
    {
        $pending = $request->session()->get('two_factor:login');

        if (! $pending || empty($pending['user_id'])) {
            return redirect()->route('login');
        }

        $user = User::find($pending['user_id']);

        if (! $user || ! $user->two_factor_enabled) {
            $this->clearPending($request);
            return redirect()->route('login');
        }

        $record = $user->twoFactorCodes()->latest('id')->first();

        if (! $record || $record->expires_at->isPast()) {
            $generated = $this->twoFactorCodes->createCode($user, 5, 2, false);
            $record = $user->twoFactorCodes()->latest('id')->first();

            try {
                $user->notify(new TwoFactorCodeNotification($generated['code'], $generated['expires_at']));
            } catch (\Throwable $exception) {
                Log::error('Two-factor login email resend (show) failed', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }

            $this->storeMeta($request, $generated['expires_at']->toIso8601String(), 0, $generated['max_attempts']);
        }

        $meta = $request->session()->get('two_factor:login_meta');

        $payload = [
            'email' => $pending['email'],
            'expires_at' => $meta['expires_at'] ?? $record?->expires_at?->toIso8601String(),
            'attempts' => $meta['attempts'] ?? $record?->attempts ?? 0,
            'max_attempts' => $meta['max_attempts'] ?? $record?->max_attempts ?? 2,
        ];

        return view('auth.twofactor.challenge', [
            'payload' => $payload,
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $pending = $request->session()->get('two_factor:login');

        if (! $pending || empty($pending['user_id'])) {
            return response()->json([
                'status' => 'expired-session',
                'message' => 'La sesión de verificación caducó. Inicia sesión nuevamente.',
            ], 440);
        }

        $user = User::find($pending['user_id']);

        if (! $user || ! $user->two_factor_enabled) {
            $this->clearPending($request);

            return response()->json([
                'status' => 'missing-user',
                'message' => 'No se pudo validar la cuenta. Inicia sesión nuevamente.',
            ], 410);
        }

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $record = $user->twoFactorCodes()->latest('id')->first();

        if (! $record) {
            return response()->json([
                'status' => 'missing',
                'message' => 'No hay un código activo. Solicita uno nuevo.',
                'attempts' => null,
                'max_attempts' => 2,
            ], 410);
        }

        if ($record->expires_at->isPast()) {
            $this->storeMeta($request, $record->expires_at->toIso8601String(), $record->attempts, $record->max_attempts);
            $record->delete();

            return response()->json([
                'status' => 'expired',
                'message' => 'El código ha expirado. Solicita uno nuevo.',
                'attempts' => $record->attempts,
                'max_attempts' => $record->max_attempts,
            ], 410);
        }

        if ($record->attempts >= $record->max_attempts) {
            $this->storeMeta($request, $record->expires_at->toIso8601String(), $record->attempts, $record->max_attempts);

            return response()->json([
                'status' => 'locked',
                'message' => 'Demasiados intentos. Solicita un nuevo código.',
                'attempts' => $record->attempts,
                'max_attempts' => $record->max_attempts,
            ], 423);
        }

        if (! Hash::check($data['code'], $record->code)) {
            $record->increment('attempts');
            $record->refresh();

            $remaining = max(0, $record->max_attempts - $record->attempts);

            $this->storeMeta($request, $record->expires_at->toIso8601String(), $record->attempts, $record->max_attempts);

            return response()->json([
                'status' => 'invalid',
                'message' => $remaining > 0
                    ? 'Código incorrecto. Te queda ' . $remaining . ' intento' . ($remaining === 1 ? '' : 's') . '.'
                    : 'Demasiados intentos. Solicita un nuevo código.',
                'attempts' => $record->attempts,
                'max_attempts' => $record->max_attempts,
            ], $remaining > 0 ? 422 : 423);
        }

        $record->delete();

        $remember = ! empty($pending['remember']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        if ($remember) {
            $roles = $pending['roles'] ?? $user->roles()->pluck('nombre')->map(fn($v) => strtolower($v))->toArray();
            $this->trustedDeviceService->registerTrustedDevice($request, $user, $roles);
        }

        $redirect = $pending['redirect'] ?? ['type' => 'intended', 'fallback' => '/', 'role' => null];

        if (! empty($redirect['role'])) {
            $request->session()->put('active_role', $redirect['role']);
        } else {
            $request->session()->forget('active_role');
        }

        $this->clearPending($request);

        return response()->json([
            'status' => 'ok',
            'redirect' => $this->resolveRedirectUrl($redirect),
        ]);
    }

    public function resend(Request $request): JsonResponse
    {
        $pending = $request->session()->get('two_factor:login');

        if (! $pending || empty($pending['user_id'])) {
            return response()->json([
                'status' => 'expired-session',
                'message' => 'La sesión de verificación caducó. Inicia sesión nuevamente.',
            ], 440);
        }

        $user = User::find($pending['user_id']);

        if (! $user || ! $user->two_factor_enabled) {
            $this->clearPending($request);

            return response()->json([
                'status' => 'missing-user',
                'message' => 'No se pudo validar la cuenta. Inicia sesión nuevamente.',
            ], 410);
        }

        $existing = $user->twoFactorCodes()->latest('id')->first();
        $now = Carbon::now();

        if ($existing && $existing->created_at && $existing->created_at->diffInSeconds($now) < 60) {
            return response()->json([
                'status' => 'throttled',
                'message' => 'Espera unos segundos antes de solicitar otro código.',
            ], 429);
        }

        $generated = $this->twoFactorCodes->createCode($user, 5, 2, false);

        try {
            $user->notify(new TwoFactorCodeNotification($generated['code'], $generated['expires_at']));
        } catch (\Throwable $exception) {
            Log::error('Two-factor login resend failed', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);
        }

        $this->storeMeta($request, $generated['expires_at']->toIso8601String(), 0, $generated['max_attempts']);

        return response()->json([
            'status' => 'ok',
            'expires_at' => $generated['expires_at']->toIso8601String(),
            'attempts' => 0,
            'max_attempts' => $generated['max_attempts'],
        ]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->clearPending($request);

        return redirect()->route('login')->with('status', 'Proceso de verificación cancelado. Ingresa nuevamente.');
    }

    private function clearPending(Request $request): void
    {
        $request->session()->forget(['two_factor:login', 'two_factor:login_meta']);
    }

    private function storeMeta(Request $request, string $expiresAt, int $attempts, int $max): void
    {
        $request->session()->put('two_factor:login_meta', [
            'expires_at' => $expiresAt,
            'attempts' => $attempts,
            'max_attempts' => $max,
        ]);
    }

    private function resolveRedirectUrl(array $instruction): string
    {
        $response = match ($instruction['type'] ?? null) {
            'route' => redirect()->route($instruction['name'], $instruction['params'] ?? []),
            'intended' => redirect()->intended($instruction['fallback'] ?? '/'),
            default => redirect()->to($instruction['fallback'] ?? '/'),
        };

        return $response->getTargetUrl();
    }
}
