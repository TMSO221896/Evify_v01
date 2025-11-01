<?php

namespace App\Http\Controllers;

use App\Notifications\TwoFactorCodeNotification;
use App\Services\TwoFactorCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SecurityController extends Controller
{
    public function __construct(private readonly TwoFactorCodeService $twoFactorCodes)
    {
        $this->middleware(['auth', 'verified']);
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $pending = null;
        if (! $user->two_factor_enabled) {
            $pendingCode = $user->twoFactorCodes()
                ->latest('id')
                ->first();

            if ($pendingCode && $pendingCode->expires_at && $pendingCode->expires_at->isFuture()) {
                $pending = [
                    'expires_at' => $pendingCode->expires_at->toIso8601String(),
                    'attempts' => $pendingCode->attempts,
                    'max_attempts' => $pendingCode->max_attempts,
                ];
            }
        }

        return view('security.index', [
            'user' => $user,
            'twoFactorEnabled' => (bool) $user->two_factor_enabled,
            'twoFactorConfirmedAt' => $user->two_factor_confirmed_at,
            'pendingChallenge' => $pending,
        ]);
    }

    public function initiate(Request $request)
    {
        $user = $request->user();

        if ($user->two_factor_enabled) {
            return response()->json([
                'status' => 'already_enabled',
                'message' => 'La verificación en dos pasos ya se encuentra activa.',
            ], 409);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'La contraseña no coincide.',
            ]);
        }

        $generated = $this->twoFactorCodes->createCode($user, 5, 2, true);
        $expiresAt = $generated['expires_at'];
        $plainCode = $generated['code'];

        try {
            $user->notify(new TwoFactorCodeNotification($plainCode, $expiresAt));
        } catch (\Throwable $e) {
            Log::error('Two-factor email send failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }

        return response()->json([
            'status' => 'ok',
            'expires_at' => $expiresAt->toIso8601String(),
            'attempts' => 0,
            'max_attempts' => 2,
        ]);
    }

    public function verify(Request $request)
    {
        $user = $request->user();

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
                'server_now' => Carbon::now()->toIso8601String(),
            ], 410);
        }

        $now = Carbon::now();

        Log::debug('two-factor verify state', [
            'user_id' => $user->id,
            'attempts' => $record->attempts,
            'max_attempts' => $record->max_attempts,
            'expires_at' => $record->expires_at?->toIso8601String(),
            'now' => $now->toIso8601String(),
            'diff_seconds' => $record->expires_at?->diffInSeconds($now, false),
        ]);

        if ($record->expires_at->isPast()) {
            $diffSeconds = $record->expires_at->diffInSeconds($now, false);

            Log::debug('two-factor verify expired', [
                'user_id' => $user->id,
                'expires_at' => $record->expires_at->toIso8601String(),
                'now' => $now->toIso8601String(),
                'diff_seconds' => $diffSeconds,
                'attempts' => $record->attempts,
                'max_attempts' => $record->max_attempts,
            ]);

            $record->delete();

            return response()->json([
                'status' => 'expired',
                'message' => 'El código ha expirado. Solicita uno nuevo.',
                'attempts' => $record->attempts,
                'max_attempts' => $record->max_attempts,
                'expired_at' => $record->expires_at->toIso8601String(),
                'server_now' => $now->toIso8601String(),
                'diff_seconds' => $diffSeconds,
            ], 410);
        }

        if ($record->attempts >= $record->max_attempts) {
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

            return response()->json([
                'status' => 'invalid',
                'message' => $remaining > 0
                    ? 'Código incorrecto. Te quedan ' . $remaining . ' intento' . ($remaining === 1 ? '' : 's') . '.'
                    : 'Demasiados intentos. Solicita un nuevo código.',
                'attempts' => $record->attempts,
                'max_attempts' => $record->max_attempts,
            ], $remaining > 0 ? 422 : 423);
        }

        DB::transaction(function () use ($user) {
            $user->forceFill([
                'two_factor_enabled' => true,
                'two_factor_confirmed_at' => Carbon::now(),
            ])->save();

            $user->twoFactorCodes()->delete();
        });

        return response()->json([
            'status' => 'ok',
            'message' => 'La verificación en dos pasos está activa.',
        ]);
    }

    public function disable(Request $request)
    {
        $user = $request->user();

        if (! $user->two_factor_enabled) {
            return response()->json([
                'status' => 'already_disabled',
                'message' => 'La verificación en dos pasos ya está desactivada.',
            ], 409);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'La contraseña no coincide.',
            ]);
        }

        DB::transaction(function () use ($user) {
            $user->forceFill([
                'two_factor_enabled' => false,
                'two_factor_confirmed_at' => null,
            ])->save();

            $user->twoFactorCodes()->delete();
        });

        return response()->json([
            'status' => 'ok',
            'message' => 'La verificación en dos pasos se desactivó correctamente.',
        ]);
    }

    public function resend(Request $request)
    {
        $user = $request->user();

        if ($user->two_factor_enabled) {
            return response()->json([
                'status' => 'already_enabled',
                'message' => 'La verificación en dos pasos ya está activa.',
            ], 409);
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
        $expiresAt = $generated['expires_at'];
        $plainCode = $generated['code'];

        try {
            $user->notify(new TwoFactorCodeNotification($plainCode, $expiresAt));
        } catch (\Throwable $e) {
            Log::error('Two-factor resend email failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }

        return response()->json([
            'status' => 'ok',
            'expires_at' => $expiresAt->toIso8601String(),
            'attempts' => 0,
            'max_attempts' => 2,
        ]);
    }
}
