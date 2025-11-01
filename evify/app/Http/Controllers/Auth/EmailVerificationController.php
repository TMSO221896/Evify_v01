<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;

class EmailVerificationController extends Controller
{
    // Show verification notice
    public function showNotice(Request $request)
    {
        // The notice page was replaced by a modal; keep for compatibility but redirect to register
        return redirect()->route('register');
    }

    // Handle verification link
    public function verify(Request $request, $id, $hash)
    {
        // Validate signed URL
        if (! $request->hasValidSignature()) {
            return redirect()->route('login')->withErrors(['error' => 'Enlace de verificación inválido o caducado.']);
        }

        $user = User::find($id);

        if (! $user) {
            return redirect()->route('login')->withErrors(['error' => 'Usuario no encontrado.']);
        }

        if (sha1($user->email) !== $hash) {
            return redirect()->route('login')->withErrors(['error' => 'El enlace de verificación no coincide.']);
        }

        if ($user->email_verified_at) {
            // already verified - login and redirect to appropriate dashboard
            Auth::loginUsingId($user->id);
            $roles = $user->roles()->pluck('nombre')->map(fn($v) => strtolower($v))->toArray();
            if (in_array('administrador', $roles, true)) return redirect()->route('dashboard.admin');
            if (in_array('proveedor', $roles, true)) return redirect()->route('dashboard.proveedor');
            if (in_array('anfitrion', $roles, true)) return redirect()->route('dashboard.anfitrion');
            return redirect('/');
        }

        $user->email_verified_at = Carbon::now();
        $user->save();

    Auth::loginUsingId($user->id);

    // Redirect to the most appropriate dashboard instead of choose_role
    $roles = $user->roles()->pluck('nombre')->map(fn($v) => strtolower($v))->toArray();
    if (in_array('administrador', $roles, true)) return redirect()->route('dashboard.admin')->with('status', 'Correo verificado con éxito.');
    if (in_array('proveedor', $roles, true)) return redirect()->route('dashboard.proveedor')->with('status', 'Correo verificado con éxito.');
    if (in_array('anfitrion', $roles, true)) return redirect()->route('dashboard.anfitrion')->with('status', 'Correo verificado con éxito.');

    return redirect('/')->with('status', 'Correo verificado con éxito.');
    }

    // Resend verification email for logged in user
    public function resend(Request $request)
    {
        $user = Auth::user();

        // If not authenticated, allow resend by providing email in the request
        if (! $user) {
            $email = $request->input('email');
            if (! $email) {
                return back()->withErrors(['email' => 'Se requiere el correo para reenviar la verificación.']);
            }

            $user = User::where('email', $email)->first();
            if (! $user) {
                return back()->withErrors(['email' => 'No se encontró una cuenta con ese correo.']);
            }
        }

        if ($user->email_verified_at) {
            return redirect()->route('auth.choose_role');
        }

        // Attempt to send notification and handle failures gracefully
        try {
            $user->notify(new VerifyEmailNotification());
            $status = 'Se ha reenviado el correo de verificación.';
        } catch (\Throwable $e) {
            \Log::error('Verification resend failed: ' . $e->getMessage(), ['exception' => $e]);
            $status = null;
            $error = 'No fue posible enviar el correo de verificación. Intenta de nuevo más tarde.';
        }

        // determine origin to redirect back to the page containing the modal
        $origin = $request->input('origin');
        if ($origin === 'register') {
            if (isset($error)) return redirect()->route('register')->withErrors(['email' => $error]);
            return redirect()->route('register')->with('status', $status)->with('show_verification_modal', true)->with('verification_email', $user->email);
        }

        if ($origin === 'login') {
            if (isset($error)) return redirect()->route('login')->withErrors(['email' => $error]);
            return redirect()->route('login')->with('status', $status)->with('show_verification_modal', true)->with('verification_email', $user->email);
        }

        // fallback to previous page
        if (isset($error)) return back()->withErrors(['email' => $error]);
        return back()->with('status', $status);
    }
}
