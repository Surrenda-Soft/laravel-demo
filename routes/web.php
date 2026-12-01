<?php

use App\Http\Controllers\Auth\EmailAuthController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Every route here is automatically wrapped in Laravel's `web` middleware
| group (encrypted cookies, sessions, and CSRF protection).
|
*/

// Public Landing Page: shows all 4 auth methods and their .env / Mock status.
Route::get('/', [DashboardController::class, 'welcome'])->name('home');

// -------------------------------------------------------------------------
// Guest-Only Email & Password Routes
// -------------------------------------------------------------------------
// The `guest` middleware redirects already-authenticated users to `/dashboard`
// so signed-in users don't accidentally land back on `/login` or `/register`.
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [EmailAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [EmailAuthController::class, 'login'])->name('login.store');

    Route::get('/register', [EmailAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [EmailAuthController::class, 'register'])->name('register.store');

    Route::get('/forgot-password', [EmailAuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [EmailAuthController::class, 'sendResetLink'])->name('password.email');

    Route::get('/reset-password/{token}', [EmailAuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [EmailAuthController::class, 'resetPassword'])->name('password.update');
});

// -------------------------------------------------------------------------
// Social OAuth Routes (Google, Apple, Facebook)
// -------------------------------------------------------------------------
// Intentionally outside `middleware('guest')` because BOTH guests (signing in)
// AND authenticated users (linking a second provider from `/dashboard`) use
// these routes.
Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
    ->name('auth.social.redirect');

// `match(['get', 'post'], ...)` supports BOTH:
// - Google & Facebook: GET redirect with `?code=...&state=...`
// - Apple Sign In: cross-site POST `form_post` (CSRF-exempted in `bootstrap/app.php`)
Route::match(['get', 'post'], '/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
    ->name('auth.social.callback');

// Local-only simulated OAuth endpoint (returns 404 unless APP_ENV=local & AUTH_DEMO_MOCK=true).
Route::get('/auth/{provider}/mock', [SocialAuthController::class, 'mockLogin'])
    ->name('auth.social.mock');

// -------------------------------------------------------------------------
// Authenticated User Routes
// -------------------------------------------------------------------------
// The `auth` middleware requires a valid logged-in session; unauthenticated
// visitors are automatically redirected to `route('login')`.
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [EmailAuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::delete('/profile/social/{provider}', [SocialAuthController::class, 'unlink'])
        ->name('auth.social.unlink');
});
