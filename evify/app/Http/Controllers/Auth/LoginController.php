<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Notifications\TwoFactorCodeNotification;
use App\Services\TwoFactorCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\PerfilesProveedor;
use App\Models\Role;
use App\Models\User;
use App\Services\TrustedDeviceService;

class LoginController extends Controller
{
    public function __construct(
        private readonly TwoFactorCodeService $twoFactorCodes,
        private readonly TrustedDeviceService $trustedDeviceService,
    )
    {
    }

    /** Show the login form */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /** Show admin-only login */
    public function showAdminLoginForm()
    {
        if (Auth::check()) {
            $user = Auth::user();
            $hasAdmin = $user->roles()->whereRaw('LOWER(nombre) = ?', ['administrador'])->exists();

            if ($hasAdmin) {
                session(['active_role' => 'administrador']);
                return redirect()->route('dashboard.admin');
            }
        }

        return view('auth.admin_login');
    }

    /** Handle a login attempt */
    public function login(Request $request)
    {
        $request->session()->forget('pending_role_activation');
        $request->session()->forget(['two_factor:login', 'two_factor:login_meta']);

        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'preferred_role' => 'required|string|in:anfitrion,proveedor',
        ], [
            'preferred_role.required' => 'Selecciona un rol antes de continuar.',
            'preferred_role.in' => 'Selecciona un rol válido.',
        ]);

        $credentials = $request->only('email', 'password');

        $remember = boolval($request->input('remember'));

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            $user = Auth::user();

            // If email not verified, prevent login and redirect back to login showing the modal
            if (empty($user->email_verified_at)) {
                Auth::logout();
                return redirect()->route('login')->with([
                    'show_verification_modal' => true,
                    'verification_email' => $user->email,
                    'error' => 'Debes verificar tu correo antes de iniciar sesión.'
                ]);
            }

            // gather current role slugs once for later use
            $roles = $user->roles()->pluck('nombre')->map(fn($v) => Str::lower($v))->toArray();

            $preferred = $request->input('preferred_role');

            if ($preferred && ! in_array($preferred, $roles, true)) {
                $request->session()->put('pending_role_activation', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'requested_role' => $preferred,
                    'remember' => $remember,
                ]);

                Auth::logout();

                return redirect()->route('login')
                    ->withInput($request->only('email', 'preferred_role'))
                    ->with([
                        'show_role_activation_modal' => true,
                    ]);
            }

            $redirectInstruction = $this->determineRedirectInstruction($roles, $preferred);

            // If the user checked 'remember' create a device token and set a cookie so client-side can persist it
            if ($remember && ! $user->two_factor_enabled) {
                $this->trustedDeviceService->registerTrustedDevice($request, $user, $roles);
            }

            if ($user->two_factor_enabled) {
                $challenge = $this->twoFactorCodes->createCode($user, 5, 2, false);

                try {
                    $user->notify(new TwoFactorCodeNotification($challenge['code'], $challenge['expires_at']));
                } catch (\Throwable $exception) {
                    \Log::error('Two-factor login notification failed', [
                        'user_id' => $user->id,
                        'error' => $exception->getMessage(),
                    ]);
                }

                Auth::logout();

                $request->session()->put('two_factor:login', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'remember' => $remember,
                    'roles' => $roles,
                    'preferred_role' => $preferred,
                    'redirect' => $redirectInstruction,
                ]);

                $request->session()->put('two_factor:login_meta', [
                    'expires_at' => $challenge['expires_at']->toIso8601String(),
                    'attempts' => 0,
                    'max_attempts' => $challenge['max_attempts'],
                ]);

                return redirect()->route('twofactor.challenge');
            }

            if ($remember) {
                $this->trustedDeviceService->registerTrustedDevice($request, $user, $roles);
            }

            return $this->fulfillRedirectInstruction($redirectInstruction);
        }

        return back()->withErrors(["email" => trans('auth.failed')])->onlyInput('email');
    }

    /** Handle administrator-only login */
    public function loginAdmin(Request $request)
    {
        $request->session()->forget(['pending_role_activation', 'two_factor:login', 'two_factor:login_meta']);

        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = boolval($request->input('remember'));

        if (! Auth::attempt($credentials, $remember)) {
            return back()->withErrors(['email' => trans('auth.failed')])->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if (empty($user->email_verified_at)) {
            Auth::logout();
            return redirect()->route('login.admin')->withErrors([
                'email' => 'Debes verificar tu correo antes de iniciar sesión.',
            ])->withInput($request->only('email'));
        }

        $roles = $user->roles()->pluck('nombre')->map(fn ($v) => Str::lower($v))->toArray();

        if (! in_array('administrador', $roles, true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login.admin')
                ->withErrors(['email' => 'Esta cuenta no tiene acceso administrativo.'])
                ->withInput($request->only('email'));
        }

        $redirectInstruction = ['type' => 'route', 'name' => 'dashboard.admin', 'role' => 'administrador'];

        if ($remember && ! $user->two_factor_enabled) {
            $this->trustedDeviceService->registerTrustedDevice($request, $user, $roles);
        }

        if ($user->two_factor_enabled) {
            $challenge = $this->twoFactorCodes->createCode($user, 5, 2, false);

            try {
                $user->notify(new TwoFactorCodeNotification($challenge['code'], $challenge['expires_at']));
            } catch (\Throwable $exception) {
                \Log::error('Two-factor admin login notification failed', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }

            Auth::logout();

            $request->session()->put('two_factor:login', [
                'user_id' => $user->id,
                'email' => $user->email,
                'remember' => $remember,
                'roles' => $roles,
                'preferred_role' => 'administrador',
                'redirect' => $redirectInstruction,
            ]);

            $request->session()->put('two_factor:login_meta', [
                'expires_at' => $challenge['expires_at']->toIso8601String(),
                'attempts' => 0,
                'max_attempts' => $challenge['max_attempts'],
            ]);

            return redirect()->route('twofactor.challenge');
        }

        if ($remember) {
            $this->trustedDeviceService->registerTrustedDevice($request, $user, $roles);
        }

        return $this->fulfillRedirectInstruction($redirectInstruction);
    }

    /** Show role chooser when user has multiple roles */
    public function showChooseRole()
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $roles = $user->roles()->pluck('nombre')->map(fn($v) => Str::lower($v))->toArray();

        return view('auth.choose_role', ['roles' => $roles]);
    }

    /** Choose role and redirect accordingly */
    public function chooseRole(Request $request)
    {
        $request->validate([
            'role' => 'required|string',
        ]);

        $role = Str::lower($request->input('role'));

        if ($role === 'anfitrion') {
            $request->session()->put('active_role', 'anfitrion');
            return redirect()->route('dashboard.anfitrion');
        }

        if ($role === 'proveedor') {
            $request->session()->put('active_role', 'proveedor');
            return redirect()->route('dashboard.proveedor');
        }

        $request->session()->forget('active_role');

        return redirect('/');
    }

    /** Activate an additional role for the authenticated user (after prompt). */
    public function activateRole(Request $request)
    {
        $pending = $request->session()->get('pending_role_activation');

        if (! $pending) {
            return redirect()->route('login')->withErrors([
                'email' => 'No se encontró una solicitud de activación de rol. Intenta iniciar sesión nuevamente.',
            ]);
        }

        $requested = Str::lower($pending['requested_role'] ?? '');
        if (! in_array($requested, ['anfitrion', 'proveedor'], true)) {
            $request->session()->forget('pending_role_activation');
            return redirect()->route('login');
        }

        $user = User::find($pending['user_id'] ?? null);
        if (! $user) {
            $request->session()->forget('pending_role_activation');
            return redirect()->route('login')->withErrors([
                'email' => 'No se pudo localizar la cuenta para activar el rol. Intenta nuevamente.',
            ]);
        }

        $roleModel = Role::firstOrCreate(
            ['nombre' => $requested],
            ['descripcion' => ucfirst($requested) . ' generado automáticamente']
        );

        $user->roles()->syncWithoutDetaching([$roleModel->id]);

        if ($requested === 'proveedor') {
            $empresa = trim((string) $request->input('empresa', ''));
            $perfil = PerfilesProveedor::firstOrCreate(['user_id' => $user->id], []);
            if (! empty($empresa)) {
                $perfil->empresa = $empresa;
                $perfil->save();
            }
        }

        $updatedRoles = $user->roles()->pluck('nombre')->map(fn($v) => Str::lower($v))->toArray();

        if (! empty($pending['remember'])) {
            $this->trustedDeviceService->registerTrustedDevice($request, $user, $updatedRoles);
        }

        $request->session()->forget('pending_role_activation');

        Auth::login($user, !empty($pending['remember']));
        $request->session()->regenerate();

    $redirectRoute = $requested === 'anfitrion' ? 'dashboard.anfitrion' : 'dashboard.proveedor';

        $request->session()->put('active_role', $requested);

        return redirect()->route($redirectRoute)->with('status', 'Rol activado correctamente.');
    }

    /** Cancel an in-progress role activation prompt. */
    public function cancelRoleActivation(Request $request)
    {
        $pending = $request->session()->pull('pending_role_activation');

        $response = redirect()->route('login')->with('status', 'Puedes iniciar sesión con tu rol actual cuando quieras.');

        if (! empty($pending['email'])) {
            $response->withInput(['email' => $pending['email']]);
        }

        return $response;
    }
    /** Logout the user */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->forget('active_role');
        return redirect()->route('login');
    }

    public function switchRole(Request $request)
    {
        $request->validate([
            'role' => 'required|string|in:anfitrion,proveedor',
        ]);

        $target = Str::lower($request->input('role'));
        $user = $request->user();

        $roles = $user->roles()->pluck('nombre')->map(fn($v) => Str::lower($v))->toArray();

        if (! in_array($target, $roles, true)) {
            return back()->with('status', 'Aún no tienes acceso a ese rol.');
        }

        $request->session()->put('active_role', $target);

        if ($target === 'anfitrion') {
            return redirect()->route('dashboard.anfitrion');
        }

        return redirect()->route('dashboard.proveedor');
    }

    public function requestRoleActivation(Request $request)
    {
        $request->validate([
            'role' => 'required|string|in:anfitrion,proveedor',
        ]);

        $target = Str::lower($request->input('role'));
        $user = $request->user();
        $roles = $user->roles()->pluck('nombre')->map(fn($v) => Str::lower($v))->toArray();

        if (in_array($target, $roles, true)) {
            return back()->with('status', 'Ese modo ya está disponible en tu cuenta.');
        }

        $pending = [
            'user_id' => $user->id,
            'email' => $user->email,
            'requested_role' => $target,
            'remember' => false,
        ];

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('pending_role_activation', $pending);

        return redirect()->route('login')
            ->withInput(['email' => $user->email, 'preferred_role' => $target])
            ->with(['show_role_activation_modal' => true]);
    }

    private function determineRedirectInstruction(array $roles, ?string $preferred): array
    {
        $roles = array_map(fn ($value) => Str::lower($value), $roles);
        $preferred = $preferred ? Str::lower($preferred) : null;

        $hasAdmin = in_array('administrador', $roles, true);
        if ($hasAdmin) {
            return ['type' => 'route', 'name' => 'dashboard.admin', 'role' => 'administrador'];
        }

        $hasAnfitrion = in_array('anfitrion', $roles, true);
        $hasProveedor = in_array('proveedor', $roles, true);

        if ($hasAnfitrion && $hasProveedor) {
            if ($preferred === 'anfitrion') {
                return ['type' => 'route', 'name' => 'dashboard.anfitrion', 'role' => 'anfitrion'];
            }

            if ($preferred === 'proveedor') {
                return ['type' => 'route', 'name' => 'dashboard.proveedor', 'role' => 'proveedor'];
            }

            return ['type' => 'route', 'name' => 'auth.choose_role', 'role' => null];
        }

        if ($hasAnfitrion) {
            return ['type' => 'route', 'name' => 'dashboard.anfitrion', 'role' => 'anfitrion'];
        }

        if ($hasProveedor) {
            return ['type' => 'route', 'name' => 'dashboard.proveedor', 'role' => 'proveedor'];
        }

        return ['type' => 'intended', 'fallback' => '/', 'role' => null];
    }

    private function fulfillRedirectInstruction(array $instruction)
    {
        $this->storeActiveRole($instruction['role'] ?? null);

        return match ($instruction['type'] ?? null) {
            'route' => redirect()->route($instruction['name'], $instruction['params'] ?? []),
            'intended' => redirect()->intended($instruction['fallback'] ?? '/'),
            default => redirect()->to('/'),
        };
    }

    private function storeActiveRole(?string $role): void
    {
        if ($role) {
            session(['active_role' => $role]);
        } else {
            session()->forget('active_role');
        }
    }
}
