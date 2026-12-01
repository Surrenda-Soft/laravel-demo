<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthProviderStatus;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/**
 * Handles classic Email + Password authentication:
 * - Login & Logout (session-based authentication)
 * - Registration (creating a new User with a hashed password)
 * - Forgot Password & Reset Password (using Laravel's Password Broker)
 */
class EmailAuthController extends Controller
{
    public function __construct(
        private readonly AuthProviderStatus $providerStatus,
    ) {}

    /**
     * Show the login form (alongside the Social OAuth buttons).
     */
    public function showLogin(): View
    {
        return view('auth.login', [
            'providers' => $this->providerStatus->all(),
        ]);
    }

    /**
     * Authenticate an existing user by email and password.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // `Auth::attempt()` verifies the plain-text password against the bcrypt/argon2
        // hash stored in `users.password`. Passing `$request->boolean('remember')`
        // issues a long-lived "remember me" cookie when the checkbox is ticked.
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Security best practice: always regenerate the session ID after login
            // to prevent Session Fixation attacks.
            $request->session()->regenerate();

            // `intended()` redirects the user back to the protected page they tried
            // to visit before being sent to `/login`, or falls back to `dashboard`.
            return redirect()
                ->intended(route('dashboard'))
                ->with('status', 'Welcome back! You are signed in.');
        }

        // Authentication failed: return to the form with a generic error message
        // (never reveal whether the email or the password was wrong).
        return back()
            ->withErrors(['email' => __('auth.failed')])
            ->onlyInput('email');
    }

    /**
     * Show the registration form.
     */
    public function showRegister(): View
    {
        return view('auth.register', [
            'providers' => $this->providerStatus->all(),
        ]);
    }

    /**
     * Create a new user account with email + password and sign them in.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Hash the password explicitly before storing (never store plain-text passwords).
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);

        // Regenerate the session ID immediately after authenticating the new user.
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', 'Account created! Welcome to Laravel Multi-Auth Demo.');
    }

    /**
     * Sign the user out and completely invalidate their session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        // Invalidate the current session data and rotate the CSRF token so the
        // old session cookie and CSRF token can never be replayed.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('status', 'You have been signed out.');
    }

    /**
     * Show the "Forgot your password?" form.
     */
    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Send a password reset link to the given email address.
     *
     * Locally, `.env` sets `MAIL_MAILER=log`, so the reset email (and clickable
     * reset URL) is written straight to `storage/logs/laravel.log`.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    /**
     * Show the password reset form after the user clicks the emailed reset link.
     */
    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Verify the reset token and update the user's password.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
