<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\TrustedDeviceService;

class TrustedDeviceController extends Controller
{
    /**
     * Return the decrypted trusted device payload stored in the cookie.
     * This endpoint is intentionally unauthenticated: the browser will only
     * receive the decrypted payload if it sends the cookie with the request
     * (same-origin). The client uses this to migrate the server-side cookie
     * into localStorage for one-click login cards.
     */
    public function payload(Request $request)
    {
        $service = new TrustedDeviceService();
        $tokens = $service->getTokensFromCookieNames(['trusted_device','evify_device']);

        if (empty($tokens)) {
            return response()->json(null, 204);
        }

        // If a single payload object was stored, return it directly (legacy)
        if (count($tokens) === 1) {
            return response()->json($tokens[0]);
        }

        return response()->json($tokens);
    }

    /**
     * Try to gather trusted device tokens from known cookies and return them.
     * The method will attempt to JSON-decode the cookie value first (in case
     * the cookie was stored as plain JSON), otherwise it will attempt to
     * decrypt() the cookie value and decode the result. Returns a JSON object
     * with key `trusted` containing an array of device payloads.
     */
    public function getTrustedTokens(Request $request)
    {
        $service = new TrustedDeviceService();
        $result = $service->getTokensFromCookieNames(['trusted_device','evify_device','trusted_devices']);
        $result = $service->enrichFromDatabase($result);

        return response()->json(['trusted' => $result]);
    }

    /**
     * Debug helper: return the latest TrustedDevice for an email (debug only).
     * Use: /trusted-device/debug?email=proveedor@evify.com
     */
    public function debugForEmail(Request $request)
    {
        if (! config('app.debug')) {
            abort(404);
        }

        $email = $request->query('email');
        if (! $email) {
            return response()->json(['error' => 'email required'], 400);
        }

        try {
            $user = User::where('email', $email)->first();
            if (! $user) return response()->json(['error' => 'user not found'], 404);

            $device = TrustedDevice::where('user_id', $user->id)
                ->where(function($q){ $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })
                ->orderByDesc('id')
                ->first();

            if (! $device) return response()->json(['error' => 'no trusted device found'], 404);

            $signed = URL::temporarySignedRoute('device.login.signed', now()->addDays(30), ['device' => $device->id]);

            $out = [
                'id' => $device->id,
                'user_id' => $device->user_id,
                'device' => $device->device,
                'signed' => $signed,
                'created_at' => (string) $device->created_at,
                'expires_at' => $device->expires_at ? (string) $device->expires_at : null,
            ];

            if (config('app.debug')) {
                $out['token'] = $device->token;
            }

            return response()->json($out);
        } catch (\Throwable $e) {
            \Log::debug('TrustedDeviceController: debugForEmail failed', ['err' => $e->getMessage()]);
            return response()->json(['error' => 'internal error'], 500);
        }
    }
}
