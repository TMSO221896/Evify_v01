<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TwoFactorCodeService
{
    public function createCode(User $user, int $ttlMinutes = 5, int $maxAttempts = 2, bool $resetActivationState = false): array
    {
        $expiresAt = Carbon::now()->addMinutes($ttlMinutes);
        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($user, $expiresAt, $plainCode, $maxAttempts, $resetActivationState) {
            $user->twoFactorCodes()->delete();

            $user->twoFactorCodes()->create([
                'code' => Hash::make($plainCode),
                'expires_at' => $expiresAt,
                'attempts' => 0,
                'max_attempts' => $maxAttempts,
            ]);

            if ($resetActivationState) {
                $user->forceFill([
                    'two_factor_enabled' => false,
                    'two_factor_confirmed_at' => null,
                ])->save();
            }
        });

        return [
            'code' => $plainCode,
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'max_attempts' => $maxAttempts,
        ];
    }
}
