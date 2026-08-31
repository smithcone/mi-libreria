<?php
// routes/web.php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

use Inertia\Inertia;
use Laravel\Fortify\Features;

use App\Http\Controllers\BookReviewController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\UserReservationController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ApprovalPendingController;
use App\Http\Controllers\AcquisitionController;

use App\Http\Controllers\Auth\OtpController;


// ============================================
// RUTAS DE LOGIN OTP (PASSWORDLESS)
// ============================================

Route::post(
    '/login/request-otp',
    [OtpController::class, 'requestOtp']
)->name('login.request-otp');

Route::post(
    '/login/verify-otp',
    [OtpController::class, 'verifyOtp']
)->name('login.verify-otp');


// ============================================
// VERIFICACIÓN PÚBLICA DE QR
// ============================================

/*
|--------------------------------------------------------------------------
| Esta ruta NO requiere iniciar sesión.
|--------------------------------------------------------------------------
|
| Cuando una persona escanee un QR, llegará aquí.
|
| El parámetro {acquisition} será resuelto automáticamente
| mediante el public_id/UUID definido en BookAcquisition.
|
*/

Route::get(
    '/verify/acquisitions/{acquisition}',
    [AcquisitionController::class, 'verify']
)->name('acquisitions.verify');


// ============================================
// RUTA PRINCIPAL
// ============================================

Route::get('/', function () {
    if (Auth::check()) {
        return redirect('/dashboard');
    }

    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(
            Features::registration()
        ),
    ]);
})->name('home');


// ============================================
// HOME / WELCOME
// ============================================

Route::get('/welcome', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(
            Features::registration()
        ),
        'isAuthenticated' => Auth::check(),
    ]);
})->name('welcome.page');


// ============================================
// PÁGINAS LEGALES
// ============================================

Route::get('/terms', function () {
    return Inertia::render('legal/Terms', [
        'canRegister' => Features::enabled(
            Features::registration()
        ),
    ]);
})->name('terms');


Route::get('/privacy', function () {
    return Inertia::render('legal/Privacy', [
        'canRegister' => Features::enabled(
            Features::registration()
        ),
    ]);
})->name('privacy');


Route::get('/cookies', function () {
    return Inertia::render('legal/Cookies', [
        'canRegister' => Features::enabled(
            Features::registration()
        ),
    ]);
})->name('cookies');


Route::get('/usage-policies', function () {
    return Inertia::render('legal/UsagePolicies', [
        'canRegister' => Features::enabled(
            Features::registration()
        ),
    ]);
})->name('usage-policies');


// ============================================
// RECLAMACIONES
// ============================================

Route::get(
    '/claims/create',
    [ClaimController::class, 'create']
)->name('claims.create');


Route::post(
    '/claims',
    [ClaimController::class, 'store']
)->name('claims.store');


// ============================================
// DASHBOARD
// ============================================

Route::get(
    '/dashboard',
    [DashboardController::class, 'index']
)
    ->middleware([
        'auth',
        'ensure_active',
    ])
    ->name('dashboard');


// ============================================
// USUARIOS PENDIENTES DE APROBACIÓN
// ============================================

Route::get(
    '/approval-pending',
    [ApprovalPendingController::class, 'show']
)
    ->middleware(['auth'])
    ->name('approval.pending');


// ============================================
// CATÁLOGO DE LIBROS - PÚBLICO
// ============================================

// Listado de libros
Route::get(
    '/books',
    [BookController::class, 'index']
)->name('books.index');


// Detalle del libro
Route::get(
    '/books/{book}',
    [BookController::class, 'show']
)->name('books.show');


// ============================================
// BÚSQUEDA - USUARIO AUTENTICADO
// ============================================

Route::middleware([
    'auth',
    'verified',
    'ensure_active',
])->group(function () {

    Route::get(
        '/search',
        [BookController::class, 'search']
    )->name('books.search');

    Route::post('/books/{book}/reviews', [BookReviewController::class, 'store'])
        ->name('books.reviews.store');

    Route::put('/books/{book}/reviews/{review}', [BookReviewController::class, 'update'])
        ->name('books.reviews.update');

    Route::delete('/books/{book}/reviews/{review}', [BookReviewController::class, 'destroy'])
        ->name('books.reviews.destroy');

});


// ============================================
// ÁREA DEL USUARIO AUTENTICADO
// ============================================

Route::middleware([
    'auth',
    'verified',
    'ensure_active',
])->group(function () {


    // ========================================
    // CARRITO
    // ========================================

    Route::get(
        '/cart',
        [CartController::class, 'index']
    )->name('cart.index');


    Route::post(
        '/cart/add/{book}',
        [CartController::class, 'add']
    )->name('cart.add');


    Route::delete(
        '/cart/remove/{book}',
        [CartController::class, 'remove']
    )->name('cart.remove');


    Route::get(
        '/cart/items',
        [CartController::class, 'getItems']
    )->name('cart.items');


    Route::post(
        '/cart/checkout',
        [CartController::class, 'checkout']
    )->name('cart.checkout');


    Route::delete(
        '/cart/clear',
        [CartController::class, 'clear']
    )->name('cart.clear');


    // ========================================
    // PRÉSTAMOS
    // ========================================

    Route::get(
        '/loans',
        [\App\Http\Controllers\LoanController::class, 'index']
    )->name('loans.index');


    Route::post(
        '/loans/{loan}/renew',
        [
            \App\Http\Controllers\LoanController::class,
            'requestRenewal'
        ]
    )->name('loans.renew');


    Route::post(
        '/loans/{loan}/return',
        [
            \App\Http\Controllers\LoanController::class,
            'markAsReturned'
        ]
    )->name('loans.return');


    // ========================================
    // ADQUISICIONES / QR
    // ========================================

    /*
    |--------------------------------------------------------------------------
    | Mis adquisiciones
    |--------------------------------------------------------------------------
    |
    | Aquí el usuario autenticado podrá consultar
    | todos los QR generados para sus operaciones.
    |
    */

    Route::get(
        '/acquisitions',
        [AcquisitionController::class, 'index']
    )->name('acquisitions.index');


    // ========================================
    // RESERVAS
    // ========================================

    Route::get(
        '/reservations',
        [UserReservationController::class, 'index']
    )->name('reservations.index');


    Route::post(
        '/reservations',
        [ReservationController::class, 'store']
    )->name('reservations.store');


    Route::delete(
        '/reservations/{reservation}',
        [UserReservationController::class, 'destroy']
    )->name('reservations.destroy');


    // ========================================
    // DESCARGAS DIGITALES
    // ========================================

    Route::post(
        '/downloads',
        [DownloadController::class, 'download']
    )->name('downloads.register');


    Route::get(
        '/downloads/{book}/stream',
        [DownloadController::class, 'stream']
    )->name('downloads.stream');

});


// ============================================
// HERRAMIENTAS DEL SISTEMA - SOLO ADMIN
// ============================================

Route::middleware([
    'auth',
    'verified',
    'role:admin',
])->group(function () {

    Route::get('/clear', function () {

        try {

            Artisan::call('config:clear');
            Artisan::call('cache:clear');
            Artisan::call('view:clear');
            Artisan::call('config:cache');

            return response()->json([
                'status' => 'success',
                'message' => 'Clear aplicado correctamente',
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);

        }

    });


    Route::get('/admin/system/migrate', function () {

        try {

            Artisan::call('migrate', [
                '--force' => true,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Migraciones ejecutadas correctamente',
                'output' => Artisan::output(),
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);

        }

    });

});


// ============================================
// RUTAS ADMINISTRATIVAS
// ============================================

require_once __DIR__ . '/admin.php';


// ============================================
// CONFIGURACIÓN DE USUARIO
// ============================================

require_once __DIR__ . '/settings.php';