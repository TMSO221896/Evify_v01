<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Role;
use App\Models\PerfilesProveedor;
use Illuminate\Support\Str;
use App\Notifications\VerifyEmailNotification;

class RegisterController extends Controller
{
    public function show()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $roleInput = Str::lower($request->input('role', ''));

        $rules = [
            'role' => ['required', 'in:anfitrion,proveedor'],
            'name' => ['required', 'string', 'max:150'],
            'apellido' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'empresa' => ['nullable', 'string', 'max:150'],
            'contacto_telefono' => ['nullable', 'string', 'max:40'],
        ];

        if ($roleInput === 'proveedor') {
            $rules['empresa'][0] = 'required';
            $rules['contacto_telefono'][0] = 'required';
        }

        $validated = $request->validate($rules);

        // Wrap in transaction
        DB::beginTransaction();
        try {
            $fullName = trim(($validated['name'] ?? '') . ' ' . ($validated['apellido'] ?? ''));
            if ($fullName === '') {
                $fullName = $validated['empresa'] ?? 'Usuario';
            }

            $user = User::create([
                'name' => $fullName,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'telefono' => $validated['telefono'] ?? null,
            ]);

            // find or create role (normalize to lowercase nombre)
            $roleName = $roleInput;
            $role = Role::firstOrCreate(
                ['nombre' => $roleName],
                ['descripcion' => ucfirst($roleName)]
            );

            // attach role without duplicating pivot entries
            $user->roles()->syncWithoutDetaching([$role->id]);

            // if proveedor, create profile
            if ($roleName === 'proveedor') {
                PerfilesProveedor::create([
                    'user_id' => $user->id,
                    'empresa' => $validated['empresa'] ?? null,
                    'contacto_telefono' => $validated['contacto_telefono'] ?? null,
                ]);
            }

            DB::commit();

            // Send verification email and DO NOT auto-login until verified
            try {
                $user->notify(new VerifyEmailNotification());

                // Redirect to register with modal flags in the session and keep old email in input
                return redirect()->route('register')->with([
                    'show_verification_modal' => true,
                    'verification_email' => $user->email,
                    'status' => 'Se ha enviado un correo de verificación. Por favor revisa tu bandeja.'
                ])->withInput(['email' => $user->email]);
            } catch (\Throwable $e) {
                \Log::error('Register (notify) error: ' . $e->getMessage());
                // In case mail fails, fallback to prompting the user to contact support
                return redirect()->back()->with('error', 'Cuenta creada pero no fue posible enviar el correo de verificación.');
            }

        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('RegisterController error: ' . $e->getMessage(), ['exception' => $e]);
            // Return error message for local debugging; in production you may hide the exception message
            return back()->withInput()->withErrors(['error' => 'No se pudo crear la cuenta: ' . $e->getMessage()]);
        }
    }
}
