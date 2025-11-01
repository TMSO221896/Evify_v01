<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use App\Models\TrustedDevice;
use App\Models\User;

class TrustedDeviceService
{
    /**
     * Try to gather trusted device tokens from given cookie names.
     * Returns an array of normalized entries.
     *
     * @param array $cookieNames
     * @return array
     */
    public function getTokensFromCookieNames(array $cookieNames = ['trusted_device', 'evify_device', 'trusted_devices']): array
    {
        $found = [];

        foreach ($cookieNames as $name) {
            $val = Cookie::get($name);
            if (! $val) continue;

            // try parse JSON first
            $maybe = null;
            try { $maybe = json_decode($val, true); } catch (\Throwable $e) { $maybe = null; }

            if (is_array($maybe)) {
                if (array_values($maybe) === $maybe) {
                    foreach ($maybe as $item) { if (is_array($item) && isset($item['email'])) $found[] = $item; }
                } else {
                    if (isset($maybe['email'])) $found[] = $maybe;
                }
                continue;
            }

            try {
                $dec = decrypt($val);
                $data = json_decode($dec, true);
                if (is_array($data)) {
                    if (array_values($data) === $data) {
                        foreach ($data as $item) { if (is_array($item) && isset($item['email'])) $found[] = $item; }
                    } else {
                        if (isset($data['email'])) $found[] = $data;
                    }
                }
            } catch (\Throwable $e) {
                Log::debug('TrustedDeviceService:getTokensFromCookieNames decrypt failed', ['cookie' => $name, 'err' => $e->getMessage()]);
            }
        }

        // dedupe by email and normalize
        $dedup = [];
        foreach ($found as $f) {
            $email = strtolower($f['email'] ?? '');
            if (! $email) {
                continue;
            }

            if (! isset($dedup[$email])) {
                $dedup[$email] = [
                    'email' => $f['email'] ?? null,
                    'signed' => $f['signed'] ?? null,
                    'token' => $f['token'] ?? null,
                    'device' => $f['device'] ?? null,
                    'expires_at' => $f['expires_at'] ?? null,
                    'last_used_at' => $f['last_used_at'] ?? null,
                    'roles' => $this->normalizeRoles($f['roles'] ?? null),
                ];
                continue;
            }

            foreach (['signed','token','device','expires_at','last_used_at'] as $key) {
                if (empty($dedup[$email][$key]) && ! empty($f[$key])) {
                    $dedup[$email][$key] = $f[$key];
                }
            }

            $existingRoles = $dedup[$email]['roles'] ?? [];
            $incomingRoles = $this->normalizeRoles($f['roles'] ?? null);
            if (! empty($incomingRoles)) {
                $dedup[$email]['roles'] = $this->mergeRoles($existingRoles, $incomingRoles);
            }
        }

        return array_values($dedup);
    }

    /**
     * Enrich entries by looking up the latest TrustedDevice row for each email
     * and adding signed/token/device when missing.
     *
     * @param array $entries
     * @return array
     */
    public function enrichFromDatabase(array $entries): array
    {
        foreach ($entries as $i => $entry) {
            try {
                $user = User::where('email', $entry['email'])->first();
                if (! $user) continue;

                $device = TrustedDevice::where('user_id', $user->id)
                    ->where(function($q){ $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })
                    ->orderByDesc('id')
                    ->first();

                if (! $device) continue;

                $signed = URL::temporarySignedRoute('device.login.signed', now()->addDays(30), ['device' => $device->id]);
                if (empty($entries[$i]['signed'])) {
                    $entries[$i]['signed'] = $signed;
                }
                if (empty($entries[$i]['token'])) {
                    $entries[$i]['token'] = $device->token;
                }
                if (empty($entries[$i]['device'])) {
                    $entries[$i]['device'] = $device->device;
                }
                if (empty($entries[$i]['expires_at'])) {
                    $entries[$i]['expires_at'] = $device->expires_at ? $device->expires_at->toIso8601String() : null;
                }
                if (empty($entries[$i]['last_used_at'])) {
                    $entries[$i]['last_used_at'] = $device->last_used_at ? $device->last_used_at->toIso8601String() : null;
                }

                $existingRoles = $this->normalizeRoles($entries[$i]['roles'] ?? null);
                $dbRoles = $this->normalizeRoles($user->roles()->pluck('nombre')->toArray());
                $entries[$i]['roles'] = $this->mergeRoles($existingRoles, $dbRoles);
            } catch (\Throwable $e) {
                Log::debug('TrustedDeviceService:enrichFromDatabase failed', ['email' => $entry['email'], 'err' => $e->getMessage()]);
            }
        }

        return $entries;
    }

    /**
     * Save tokens into the 'trusted_device' cookie. Keeps up to 2 tokens and stores plain JSON.
     */
    public function setTokensToCookie(array $tokens): void
    {
        // Normalize incoming payloads (ensure array of hashes with required keys)
        $normalized = [];
        foreach ($tokens as $token) {
            if (! is_array($token)) {
                continue;
            }

            $email = $token['email'] ?? null;
            if (! $email) {
                continue;
            }

            $normalized[] = [
                'email' => $email,
                'device' => $token['device'] ?? null,
                'signed' => $token['signed'] ?? null,
                'token' => $token['token'] ?? null,
                'expires_at' => $this->normalizeDateValue($token['expires_at'] ?? null),
                'last_used_at' => $this->normalizeDateValue($token['last_used_at'] ?? null),
                'roles' => $this->normalizeRoles($token['roles'] ?? null),
            ];
        }

        if (empty($normalized)) {
            Cookie::queue(Cookie::forget('trusted_device'));
            return;
        }

        // remove duplicate emails preserving first occurrence order and limit to two entries
        $unique = [];
        $seen = [];
        foreach ($normalized as $entry) {
            $key = strtolower($entry['email']);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $entry;
            if (count($unique) >= 2) {
                break;
            }
        }

        try {
            $payload = json_encode($unique, JSON_UNESCAPED_SLASHES);
            Cookie::queue(cookie('trusted_device', $payload, 60 * 24 * 30, '/', null, false, false));
        } catch (\Throwable $e) {
            Log::debug('TrustedDeviceService:setTokensToCookie failed', ['err' => $e->getMessage()]);
        }
    }

    public function registerTrustedDevice(Request $request, User $user, array $roles): void
    {
        try {
            $plain = Str::random(64);
            $device = TrustedDevice::create([
                'user_id' => $user->id,
                'token' => $plain,
                'device' => substr($request->userAgent() ?? 'unknown', 0, 191),
                'last_used_at' => now(),
                'expires_at' => now()->addDays(30),
            ]);

            $signed = URL::temporarySignedRoute('device.login.signed', now()->addDays(30), ['device' => $device->id]);

            $payloadArr = [
                'email' => $user->email,
                'signed' => $signed,
                'device' => $device->device,
                'expires_at' => $device->expires_at ? $device->expires_at->toIso8601String() : null,
                'last_used_at' => $device->last_used_at ? $device->last_used_at->toIso8601String() : null,
                'roles' => $roles,
            ];

            if (config('app.debug')) {
                $payloadArr['token'] = $plain;
            }

            $fingerprint = substr(sha1($plain), 0, 12);
            Log::debug('TrustedDevice created', ['id' => $device->id, 'user_id' => $user->id, 'signed' => $signed, 'token_fp' => $fingerprint]);
            if (config('app.debug')) {
                Log::debug('TrustedDevice plaintext token (debug only)', ['id' => $device->id, 'token' => $plain]);
            }

            $existing = $this->getTokensFromCookieNames(['trusted_device','evify_device','trusted_devices']);

            $merged = [$payloadArr];
            $seen = [strtolower($user->email) => true];
            foreach ($existing as $entry) {
                $email = strtolower($entry['email'] ?? '');
                if (! $email || isset($seen[$email])) {
                    continue;
                }
                $merged[] = $entry;
                $seen[$email] = true;
            }

            $this->setTokensToCookie($merged);
        } catch (\Throwable $e) {
            Log::error('Device token create failed: ' . $e->getMessage());
        }
    }

    /**
     * Normalize any supported date/time representation into ISO 8601 strings.
     */
    protected function normalizeDateValue($value): ?string
    {
        if (! $value) {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->toIso8601String();
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::parse($value)->toIso8601String();
        }

        if (is_numeric($value)) {
            $numeric = (float) $value;
            if ($numeric < 1_000_000_000_000) {
                $numeric *= 1000; // seconds -> ms
            }

            $seconds = $numeric / 1000;

            try {
                return Carbon::createFromTimestamp($seconds, config('app.timezone'))->toIso8601String();
            } catch (\Throwable $e) {
                return null;
            }
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return null;
            }

            if (ctype_digit($trimmed)) {
                $numeric = (float) $trimmed;
                if ($numeric < 1_000_000_000_000) {
                    $numeric *= 1000;
                }

                $seconds = $numeric / 1000;

                try {
                    return Carbon::createFromTimestamp($seconds, config('app.timezone'))->toIso8601String();
                } catch (\Throwable $e) {
                    return null;
                }
            }

            try {
                return Carbon::parse($trimmed)->toIso8601String();
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    /**
     * Normalize a list/string of roles into unique lowercase slugs.
     */
    protected function normalizeRoles($value): array
    {
        if ($value instanceof \Illuminate\Support\Collection) {
            $value = $value->all();
        }

        if (is_string($value)) {
            $value = [$value];
        }

        if (! is_array($value)) {
            return [];
        }

        $normalized = [];
        foreach ($value as $entry) {
            if (! is_string($entry)) {
                continue;
            }
            $lower = function_exists('mb_strtolower') ? mb_strtolower($entry, 'UTF-8') : strtolower($entry);
            $slug = trim($lower);
            if ($slug === '') {
                continue;
            }
            $normalized[$slug] = true;
        }

        return $this->sortRoles(array_keys($normalized));
    }

    /**
     * Merge multiple role arrays while preserving canonical order.
     */
    protected function mergeRoles(array ...$sets): array
    {
        $flat = [];
        foreach ($sets as $set) {
            foreach ($set as $role) {
                $flat[] = $role;
            }
        }

        return $this->normalizeRoles($flat);
    }

    /**
     * Provide deterministic ordering for known roles so UI badges remain consistent.
     */
    protected function sortRoles(array $roles): array
    {
        $priority = [
            'anfitrion' => 1,
            'proveedor' => 2,
            'administrador' => 3,
        ];

        usort($roles, function ($a, $b) use ($priority) {
            $pa = $priority[$a] ?? 99;
            $pb = $priority[$b] ?? 99;
            if ($pa === $pb) {
                return strcmp($a, $b);
            }
            return $pa <=> $pb;
        });

        return $roles;
    }
}
