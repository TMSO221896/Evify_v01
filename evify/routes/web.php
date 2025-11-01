<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Admin\ServicioController;
use App\Http\Controllers\ProveedorDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\EvifyController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\Auth\TwoFactorLoginController;

Route::get('/', function () {
    return view('welcome');
});

// Dashboards (require auth)
Route::middleware(['web'])->group(function () {
    // Auth routes (simple implementation)
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
    Route::get('/login/admin', [LoginController::class, 'showAdminLoginForm'])->name('login.admin');
    Route::post('/login/admin', [LoginController::class, 'loginAdmin'])->name('login.admin.post');
    Route::post('/activate-role', [LoginController::class, 'activateRole'])->name('role.activate');
    Route::post('/activate-role/cancel', [LoginController::class, 'cancelRoleActivation'])->name('role.activate.cancel');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/choose-role', [LoginController::class, 'showChooseRole'])->name('auth.choose_role');
    Route::post('/choose-role', [LoginController::class, 'chooseRole'])->name('auth.choose_role.post');

    // Registration
    Route::get('/register', [App\Http\Controllers\Auth\RegisterController::class, 'show'])->name('register');
    Route::post('/register', [App\Http\Controllers\Auth\RegisterController::class, 'register'])->name('register.post');

    // Email verification routes - notice is shown as a modal, not a separate page
    Route::get('/email/verify/{id}/{hash}', [App\Http\Controllers\Auth\EmailVerificationController::class, 'verify'])
        ->name('verification.verify');

    Route::post('/email/resend', [App\Http\Controllers\Auth\EmailVerificationController::class, 'resend'])
        ->name('verification.resend');

    // Keep a lightweight route for the middleware to redirect to; it will redirect to login and open modal.
    Route::get('/email/verify', function () {
        $email = auth()->check() ? auth()->user()->email : session('verification_email');
        return redirect()->route('login')->with([ 'show_verification_modal' => true, 'verification_email' => $email ]);
    })->name('verification.notice');

    // Device login (one-click) for saved devices
    Route::post('/device-login', [App\Http\Controllers\Auth\DeviceAuthController::class, 'login'])->name('device.login');
    // Trusted server-side login by user id (debug/trusted flow)
    Route::post('/trusted-login', [App\Http\Controllers\Auth\DeviceAuthController::class, 'trustedLogin'])->name('trusted.login');
    // Signed URL device login (one-click direct link)
    Route::get('/device-login/signed/{device}', [App\Http\Controllers\Auth\DeviceAuthController::class, 'loginWithSigned'])->name('device.login.signed');

    // Endpoint to return decrypted trusted-device cookie payload to the browser
    Route::get('/trusted-device/payload', [App\Http\Controllers\Auth\TrustedDeviceController::class, 'payload'])->name('trusted.device.payload');

    // New: endpoint that returns one or more trusted device entries as JSON
    Route::get('/trusted-devices', [App\Http\Controllers\Auth\TrustedDeviceController::class, 'getTrustedTokens'])->name('trusted.devices');

    // Debug helper: return the latest trusted_device for an email (only when APP_DEBUG=true)
    Route::get('/trusted-device/debug', [App\Http\Controllers\Auth\TrustedDeviceController::class, 'debugForEmail'])->name('trusted.device.debug');

    Route::get('/evify', [EvifyController::class, 'landing'])->name('evify');
    Route::post('/favoritos/toggle', [EvifyController::class, 'toggleFavorito'])->middleware('auth')->name('favoritos.toggle');
    Route::get('/favoritos', [EvifyController::class, 'favoritos'])->middleware('auth')->name('favoritos.index');
    // Eventos: list and create (for modal)
    Route::get('/eventos', [App\Http\Controllers\EventoController::class, 'index'])->middleware('auth')->name('eventos.index');
    Route::post('/eventos', [App\Http\Controllers\EventoController::class, 'store'])->middleware('auth')->name('eventos.store');
    Route::delete('/eventos/{id}', [App\Http\Controllers\EventoController::class, 'destroy'])->middleware('auth')->name('eventos.destroy');
    // Upload cover image for an evento (owner only)
    Route::post('/eventos/{id}/cover', [App\Http\Controllers\EventoController::class, 'uploadCover'])->middleware('auth')->name('eventos.cover');
    // Return solicitudes (solicitud_servicio) for a given evento (used by frontend details modal)
    Route::get('/eventos/{id}/solicitudes', [EvifyController::class, 'solicitudes'])->middleware('auth')->name('eventos.solicitudes');
    // JSON endpoint used by the frontend modal to load servicio details asynchronously
    Route::get('/servicios/{id}.json', [EvifyController::class, 'showJson'])->name('servicios.json');
    // Availability endpoint: returns aggregated booking counts per date for a servicio
    Route::get('/servicios/{id}/availability', [EvifyController::class, 'availability'])->name('servicios.availability');
    // Create a solicitud (cotización / reservación) from frontend modal
    Route::post('/solicitudes', [EvifyController::class, 'storeSolicitud'])->middleware('auth')->name('solicitudes.store');
    Route::post('/solicitudes/{id}/accept', [EvifyController::class, 'acceptSolicitud'])->middleware(['auth'])->name('solicitudes.accept');
    Route::post('/solicitudes/{id}/reject', [EvifyController::class, 'rejectSolicitud'])->middleware(['auth'])->name('solicitudes.reject');
    // Mensajes (chat) between cliente and proveedor
    Route::get('/mensajes/contacts', [App\Http\Controllers\MensajeController::class, 'contacts'])->middleware('auth');
        Route::get('/mensajes/solicitud/{id}/partner', [App\Http\Controllers\MensajeController::class, 'partnerForSolicitud'])->middleware('auth');
        Route::get('/mensajes/{user}/conversation', [App\Http\Controllers\MensajeController::class, 'conversation'])->middleware('auth');
    Route::post('/mensajes', [App\Http\Controllers\MensajeController::class, 'store'])->middleware('auth');
    Route::post('/mensajes/{id}/read', [App\Http\Controllers\MensajeController::class, 'markRead'])->middleware('auth');
    // Notifications: simple unread count (used by header bell)
    Route::get('/notificaciones/unread-count', [App\Http\Controllers\NotificationController::class, 'unreadCount'])->middleware('auth');
    Route::get('/notificaciones', [App\Http\Controllers\NotificationController::class, 'index'])->middleware('auth');
    Route::post('/notificaciones/{id}/read', [App\Http\Controllers\NotificationController::class, 'markRead'])->middleware('auth');
    Route::delete('/notificaciones/{id}', [App\Http\Controllers\NotificationController::class, 'destroy'])->middleware('auth');
    Route::post('/notificaciones/clear', [App\Http\Controllers\NotificationController::class, 'clearAll'])->middleware('auth');
    Route::get('/evify/categoria/{id}', [EvifyController::class, 'categoria'])->name('evify.categoria');

    Route::get('/seguridad', [SecurityController::class, 'index'])->name('security.index');
    Route::post('/seguridad/af2/iniciar', [SecurityController::class, 'initiate'])->name('security.2fa.initiate');
    Route::post('/seguridad/af2/verificar', [SecurityController::class, 'verify'])->name('security.2fa.verify');
    Route::post('/seguridad/af2/reenviar', [SecurityController::class, 'resend'])->name('security.2fa.resend');
    Route::post('/seguridad/af2/desactivar', [SecurityController::class, 'disable'])->name('security.2fa.disable');

    Route::get('/configuracion', function () {
        return view('settings.index');
    })->middleware('auth')->name('settings.index');
    // Update profile (AJAX inline edit)
    // Accept both POST and PATCH for inline profile updates. Some proxies or environments block
    // direct PATCH requests, so we register a POST route that uses the same controller method.
    Route::post('/settings/profile', [EvifyController::class, 'updateProfile'])
        ->middleware('auth')
        ->name('settings.profile.update.post');
    Route::patch('/settings/profile', [EvifyController::class, 'updateProfile'])
        ->middleware('auth')
        ->name('settings.profile.update');

    Route::get('/login/seguridad', [TwoFactorLoginController::class, 'show'])->name('twofactor.challenge');
    Route::post('/login/seguridad/verificar', [TwoFactorLoginController::class, 'verify'])->name('twofactor.challenge.verify');
    Route::post('/login/seguridad/reenviar', [TwoFactorLoginController::class, 'resend'])->name('twofactor.challenge.resend');
    Route::post('/login/seguridad/cancelar', [TwoFactorLoginController::class, 'cancel'])->name('twofactor.challenge.cancel');

    Route::post('/rol/cambiar', [LoginController::class, 'switchRole'])->middleware('auth')->name('role.switch');
    Route::post('/rol/activar', [LoginController::class, 'requestRoleActivation'])->middleware('auth')->name('role.activate.request');

    Route::get('/dashboard/admin', [AdminDashboardController::class, 'index'])
        ->middleware(['auth','verified','role:administrador','not.suspended'])
        ->name('dashboard.admin');

    // Admin: servicios API for dashboard (AJAX)
    Route::middleware(['auth','verified','role:administrador','not.suspended'])->prefix('admin')->group(function () {
        Route::get('/servicios', [ServicioController::class, 'index'])->name('admin.servicios.index');
        Route::get('/servicios/{id}', [ServicioController::class, 'show'])->name('admin.servicios.show');
        Route::patch('/servicios/{id}/estado', [ServicioController::class, 'updateEstado'])->name('admin.servicios.update_estado');
        Route::delete('/servicios/{id}', [ServicioController::class, 'destroy'])->name('admin.servicios.destroy');

        // Admin: users management
        Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index'])->name('admin.users.index');
        Route::get('/users/{id}', [App\Http\Controllers\Admin\UserController::class, 'show'])->name('admin.users.show');
        Route::patch('/users/{id}/suspend', [App\Http\Controllers\Admin\UserController::class, 'suspend'])->name('admin.users.suspend');
        Route::delete('/users/{id}', [App\Http\Controllers\Admin\UserController::class, 'destroy'])->name('admin.users.destroy');

        // Admin: políticas de cancelación
        Route::prefix('politicas/cancelacion')->name('admin.politicas.cancelacion.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\PoliticaCancelacionController::class, 'index'])->name('index');
            Route::get('{id}', [App\Http\Controllers\Admin\PoliticaCancelacionController::class, 'show'])->name('show');
            Route::post('/', [App\Http\Controllers\Admin\PoliticaCancelacionController::class, 'store'])->name('store');
            Route::patch('{id}', [App\Http\Controllers\Admin\PoliticaCancelacionController::class, 'update'])->name('update');
            Route::delete('{id}', [App\Http\Controllers\Admin\PoliticaCancelacionController::class, 'destroy'])->name('destroy');
        });

        // Admin: políticas de pago
        Route::prefix('politicas/pago')->name('admin.politicas.pago.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\PoliticaPagoController::class, 'index'])->name('index');
            Route::get('{id}', [App\Http\Controllers\Admin\PoliticaPagoController::class, 'show'])->name('show');
            Route::post('/', [App\Http\Controllers\Admin\PoliticaPagoController::class, 'store'])->name('store');
            Route::patch('{id}', [App\Http\Controllers\Admin\PoliticaPagoController::class, 'update'])->name('update');
            Route::delete('{id}', [App\Http\Controllers\Admin\PoliticaPagoController::class, 'destroy'])->name('destroy');
        });

        // Admin: idiomas
        Route::prefix('idiomas')->name('admin.idiomas.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\IdiomaController::class, 'index'])->name('index');
            Route::get('{id}', [App\Http\Controllers\Admin\IdiomaController::class, 'show'])->name('show');
            Route::post('/', [App\Http\Controllers\Admin\IdiomaController::class, 'store'])->name('store');
            Route::patch('{id}', [App\Http\Controllers\Admin\IdiomaController::class, 'update'])->name('update');
            Route::delete('{id}', [App\Http\Controllers\Admin\IdiomaController::class, 'destroy'])->name('destroy');
        });

        // Admin: características
        Route::prefix('caracteristicas')->name('admin.caracteristicas.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\CaracteristicaController::class, 'index'])->name('index');
            Route::get('{id}', [App\Http\Controllers\Admin\CaracteristicaController::class, 'show'])->name('show');
            Route::post('/', [App\Http\Controllers\Admin\CaracteristicaController::class, 'store'])->name('store');
            Route::patch('{id}', [App\Http\Controllers\Admin\CaracteristicaController::class, 'update'])->name('update');
            Route::delete('{id}', [App\Http\Controllers\Admin\CaracteristicaController::class, 'destroy'])->name('destroy');
        });

        // Admin: categorías
        Route::prefix('categorias')->name('admin.categorias.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\CategoriaController::class, 'index'])->name('index');
            Route::get('{id}', [App\Http\Controllers\Admin\CategoriaController::class, 'show'])->name('show');
            Route::post('/', [App\Http\Controllers\Admin\CategoriaController::class, 'store'])->name('store');
            Route::patch('{id}', [App\Http\Controllers\Admin\CategoriaController::class, 'update'])->name('update');
            Route::delete('{id}', [App\Http\Controllers\Admin\CategoriaController::class, 'destroy'])->name('destroy');
        });
    });

    // Proveedor API routes
    Route::prefix('proveedor')->middleware(['auth', 'verified', 'role:proveedor', 'not.suspended'])->group(function () {
        Route::get('servicios', [App\Http\Controllers\Proveedor\ServicioController::class, 'index'])->name('proveedor.servicios.index');
        Route::get('servicios/{id}', [App\Http\Controllers\Proveedor\ServicioController::class, 'show'])->name('proveedor.servicios.show');
        Route::post('servicios', [App\Http\Controllers\Proveedor\ServicioController::class, 'store'])->name('proveedor.servicios.store');
        Route::put('servicios/{id}', [App\Http\Controllers\Proveedor\ServicioController::class, 'update'])->name('proveedor.servicios.update');
        Route::delete('servicios/{id}', [App\Http\Controllers\Proveedor\ServicioController::class, 'destroy'])->name('proveedor.servicios.destroy');
        Route::patch('servicios/{id}/estado', [App\Http\Controllers\Proveedor\ServicioController::class, 'updateEstado'])->name('proveedor.servicios.update_estado');
        // Provider: reservas JSON for dashboard (AJAX)
        Route::get('reservas', [App\Http\Controllers\ProveedorDashboardController::class, 'reservasJson'])->name('proveedor.reservas.json');
        // Proveedor: actualizar perfil de empresa (AJAX)
        Route::post('perfil', [App\Http\Controllers\ProveedorProfileController::class, 'update'])->name('proveedor.perfil.update');
    });

    // API route for categorias (accessible by authenticated users)
    Route::get('/api/categorias', function() {
        return response()->json(\App\Models\Categoria::select('id_categoria', 'nombre')->orderBy('nombre')->get());
    })->middleware(['auth']);

    Route::get('/dashboard/anfitrion', [EvifyController::class, 'dashboard'])
        ->middleware(['auth','verified','role:anfitrion','not.suspended'])
        ->name('dashboard.anfitrion');

    Route::get('/dashboard/proveedor', [ProveedorDashboardController::class, 'index'])
        ->middleware(['auth','verified','role:proveedor','not.suspended'])
        ->name('dashboard.proveedor');
});
