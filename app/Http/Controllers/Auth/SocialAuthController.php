<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\AuthProviderStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * Handles OAuth 2.0 / OpenID Connect login and account linking for Google, Apple,
 * and Facebook using Laravel Socialite (plus a local-only Mock Mode for learning).
 */
class SocialAuthController extends Controller
{
    public function __construct(
        private readonly AuthProviderStatus $providerStatus,
    ) {}

    /**
     * Step 1 of OAuth: Send the user's browser to the provider's consent screen.
     *
     * - If real `.env` keys are configured -> redirect via Socialite.
     * - Else if local Mock Mode is allowed (`APP_ENV=local` && `AUTH_DEMO_MOCK=true`)
     *   -> redirect to our simulated local mock endpoint.
     * - Otherwise -> return to `/login` with a helpful error listing the missing `.env` keys.
     */
    public function redirect(string $provider): RedirectResponse
    {
        $this->validateProvider($provider);

        if ($this->providerStatus->isConfigured($provider)) {
            return Socialite::driver($provider)->redirect();
        }

        if ($this->providerStatus->isMockModeAllowed()) {
            return redirect()->route('auth.social.mock', $provider);
        }

        $missingKeys = implode(', ', $this->providerStatus->requiredEnvKeys($provider));

        return redirect()
            ->route('login')
            ->with(
                'error',
                ucfirst($provider)." OAuth is not configured yet. Add {$missingKeys} to your .env file (or set AUTH_DEMO_MOCK=true locally)."
            );
    }

    /**
     * Step 2 of OAuth: Handle the callback from Google, Facebook (GET), or Apple (POST).
     *
     * Socialite exchanges the authorization `code` for an access token, verifies
     * the OAuth `state` parameter against CSRF, and fetches the user's profile.
     */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        $this->validateProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('login')
                ->with('error', ucfirst($provider).' sign-in was cancelled or could not be verified. Please try again.');
        }

        return $this->handleSocialUser(
            request: $request,
            provider: $provider,
            providerUserId: (string) $socialUser->getId(),
            email: $socialUser->getEmail(),
            name: $socialUser->getName() ?: $socialUser->getNickname(),
            avatar: $socialUser->getAvatar(),
        );
    }

    /**
     * Local-only simulated OAuth login so learners can test account linking,
     * unlinking, and the dashboard without registering OAuth apps first.
     *
     * Strictly returns 404 outside `APP_ENV=local` or when `AUTH_DEMO_MOCK=false`.
     */
    public function mockLogin(Request $request, string $provider): RedirectResponse
    {
        $this->validateProvider($provider);
        abort_unless($this->providerStatus->isMockModeAllowed(), 404);

        return $this->handleSocialUser(
            request: $request,
            provider: $provider,
            providerUserId: "mock-{$provider}-user-001",
            email: "demo.{$provider}@example.test",
            name: 'Demo '.ucfirst($provider).' User',
            avatar: null,
        );
    }

    /**
     * Unlink a connected social provider from the authenticated user's account.
     *
     * Lockout Guard:
     * If the user does NOT have a local password AND has only 1 linked social
     * account left, unlinking it would lock them out of their account permanently!
     * We block that action and show a clear error message.
     */
    public function unlink(Request $request, string $provider): RedirectResponse
    {
        $this->validateProvider($provider);

        /** @var User $user */
        $user = $request->user();

        if (! $user->hasPassword() && $user->socialAccounts()->count() <= 1) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'You cannot unlink your only sign-in method because your account does not have a local password.');
        }

        $user->socialAccounts()
            ->where('provider', $provider)
            ->delete();

        return redirect()
            ->route('dashboard')
            ->with('status', ucfirst($provider).' account unlinked.');
    }

    /**
     * Shared identity resolution & account-linking logic used by BOTH real OAuth
     * callbacks and local Mock Mode logins:
     *
     * (a) Look up an existing `SocialAccount` by `(provider, provider_user_id)`.
     * (b) If not found, link to the currently signed-in user (if any), or find an
     *     existing `User` by email, or create a brand-new `User` (nullable password;
     *     falls back to the email prefix if Apple omits `name` on repeat logins).
     * (c) Create or update the `SocialAccount` row.
     * (d) Log the user in with `Auth::login($user, true)` and regenerate the session.
     * (e) Redirect to the dashboard with a status flash message.
     */
    private function handleSocialUser(
        Request $request,
        string $provider,
        string $providerUserId,
        ?string $email,
        ?string $name,
        ?string $avatar,
    ): RedirectResponse {
        // (a) Check if this exact (provider, provider_user_id) has signed in before.
        $socialAccount = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', $providerUserId)
            ->first();

        if ($socialAccount) {
            $user = $socialAccount->user;
        } elseif (Auth::check()) {
            // (b1) An authenticated user clicked "Link Account" from the dashboard.
            /** @var User $user */
            $user = Auth::user();
        } else {
            // (b2) Match by email to link to an existing account, or create a new User.
            if (empty($email)) {
                return redirect()
                    ->route('login')
                    ->with('error', ucfirst($provider).' did not provide an email address. Please allow email access or use another sign-in method.');
            }

            $user = User::query()->where('email', $email)->first();

            if (! $user) {
                // Apple only sends the user's name on their very first authorization.
                // Falling back to the email prefix guarantees `users.name` is never null.
                $displayName = $name ?: Str::before($email, '@');

                $user = User::create([
                    'name' => $displayName,
                    'email' => $email,
                    'password' => null,
                    'avatar' => $avatar,
                ]);

                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }

        // Backfill avatar on the User if they didn't have one yet.
        if (empty($user->avatar) && ! empty($avatar)) {
            $user->update(['avatar' => $avatar]);
        }

        // (c) Create or update the linked SocialAccount record.
        SocialAccount::updateOrCreate(
            [
                'provider' => $provider,
                'provider_user_id' => $providerUserId,
            ],
            [
                'user_id' => $user->id,
                'provider_email' => $email,
                'avatar' => $avatar,
            ]
        );

        // (d) Sign the user in and regenerate the session ID to prevent session fixation.
        Auth::login($user, true);
        $request->session()->regenerate();

        // (e) Send them to the authenticated dashboard.
        return redirect()
            ->route('dashboard')
            ->with('status', 'Signed in with '.ucfirst($provider).'!');
    }

    /**
     * Reject unsupported `{provider}` slugs with a clean 404 response.
     */
    private function validateProvider(string $provider): void
    {
        $allowed = config('auth_demo.providers', ['google', 'apple', 'facebook']);

        abort_unless(in_array($provider, $allowed, true), 404);
    }
}
