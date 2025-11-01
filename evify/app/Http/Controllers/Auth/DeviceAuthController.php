<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use App\Models\User;
use App\Models\TrustedDevice;
use Illuminate\Http\RedirectResponse;

class DeviceAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
        ]);

        \Log::debug('DeviceAuth login called', ['email' => $request->input('email')]);

        $user = User::where('email', $request->input('email'))->first();
        if (! $user) {
            \Log::warning('DeviceAuth user not found', ['email' => $request->input('email')]);
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        $token = $request->input('token');
        $device = TrustedDevice::where('user_id', $user->id)->where('token', $token)
            ->where(function($q){ $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })
            ->first();

        if (! $device) {
            \Log::warning('DeviceAuth token invalid or expired', ['user_id' => $user->id, 'token' => $token]);
            return response()->json(['error' => 'Token inválido o caducado'], 403);
        }

        \Log::debug('DeviceAuth token valid, logging in', ['user_id' => $user->id, 'device_id' => $device->id]);
    // login user
    Auth::loginUsingId($user->id);
    // regenerate session to prevent fixation and ensure session cookie is fresh
    $request->session()->regenerate();
    $device->last_used_at = now();
    $device->save();

    // choose best dashboard (allow preferred role hint)
    $roles = $user->roles()->pluck('nombre')->map(fn($v)=>strtolower($v))->toArray();
    $preferred = $request->input('preferred_role');
        $redirect = $this->determineRedirect($roles, $preferred);
        if (! empty($redirect['role'])) {
            $request->session()->put('active_role', $redirect['role']);
        } else {
            $request->session()->forget('active_role');
        }

        // If the client expects JSON (AJAX), return JSON; otherwise perform a server-side redirect
        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'application/json')) {
            return response()->json(['redirect' => $redirect['url']], 200);
        }

        return redirect()->intended($redirect['url']);
    }

    /**
     * Trusted login by user id. Used for server-side trusted flows where
     * the server has validated the device and wants to sign the user in.
     */
    public function trustedLogin(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::find($request->input('user_id'));

        if (! $user) {
            return redirect()->route('login')->withErrors(['msg' => 'Usuario no encontrado.']);
        }

        // Log the user in and persist the session
        Auth::login($user, true);
        $request->session()->regenerate();

    // choose best dashboard
    $roles = $user->roles()->pluck('nombre')->map(fn($v)=>strtolower($v))->toArray();
    $redirect = $this->determineRedirect($roles, null);
    if (! empty($redirect['role'])) {
        $request->session()->put('active_role', $redirect['role']);
    } else {
        $request->session()->forget('active_role');
    }

        return redirect()->intended($redirect['url']);
    }

    /**
     * Read and decrypt the tokens stored in the "trusted_device" cookie.
     * Returns an array of token payloads or an empty array.
     */
    // Cookie read/write and enrichment are handled centrally by TrustedDeviceService.
    // Use App\Services\TrustedDeviceService when needed to read or set tokens.

    /**
     * Login using a temporary signed URL created for a DeviceToken.
     */
    public function loginWithSigned(Request $request, TrustedDevice $device): RedirectResponse
    {
        // verify signature, but ignore the optional preferred_role query param appended client-side
        if (! URL::hasValidSignature($request, true, ['preferred_role'])) {
            abort(403, 'Firma inválida o URL caducada');
        }

        // verify not expired
        if ($device->expires_at && $device->expires_at->isPast()) {
            abort(403, 'Token de dispositivo caducado');
        }

        $user = $device->user;
        if (! $user) abort(404);

        // login and regenerate session
        Auth::loginUsingId($user->id);
        $request->session()->regenerate();

        $device->last_used_at = now();
        $device->save();

        // choose redirect based on roles and optional preference
        $roles = $user->roles()->pluck('nombre')->map(fn($v)=>strtolower($v))->toArray();
        $preferred = $request->query('preferred_role');
        $redirect = $this->determineRedirect($roles, $preferred);
        if (! empty($redirect['role'])) {
            $request->session()->put('active_role', $redirect['role']);
        } else {
            $request->session()->forget('active_role');
        }

        return redirect()->intended($redirect['url']);
    }

    protected function determineRedirect(array $roles, ?string $preferred = null): array
    {
        $preferred = $preferred ? Str::lower($preferred) : null;

        $map = [
            'administrador' => route('dashboard.admin'),
            'proveedor' => route('dashboard.proveedor'),
            'anfitrion' => route('dashboard.anfitrion'),
        ];

        if ($preferred && isset($map[$preferred]) && in_array($preferred, $roles, true)) {
            return ['url' => $map[$preferred], 'role' => $preferred];
        }

        foreach (['administrador','proveedor','anfitrion'] as $role) {
            if (in_array($role, $roles, true)) {
                return ['url' => $map[$role], 'role' => $role];
            }
        }

        return ['url' => url('/'), 'role' => null];
    }
}
