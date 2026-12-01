<?php

namespace Tests\Feature\Auth;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Feature tests for Google, Facebook, and Apple OAuth flows.
 *
 * Instead of making real network calls to Google/Facebook/Apple during tests,
 * we mock `Socialite::driver($provider)->user()` using Mockery so tests are
 * deterministic, offline-safe, and fast.
 */
class SocialAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Build a fake Socialite user object implementing Socialite's User contract.
     */
    private function fakeSocialiteUser(
        string $id,
        ?string $name,
        ?string $email,
        ?string $avatar = 'https://example.test/avatar.png',
    ): SocialiteUserContract {
        $socialUser = Mockery::mock(SocialiteUserContract::class);
        $socialUser->shouldReceive('getId')->andReturn($id);
        $socialUser->shouldReceive('getName')->andReturn($name);
        $socialUser->shouldReceive('getNickname')->andReturn(null);
        $socialUser->shouldReceive('getEmail')->andReturn($email);
        $socialUser->shouldReceive('getAvatar')->andReturn($avatar);

        return $socialUser;
    }

    /**
     * Stub `Socialite::driver($provider)->user()` to return the given fake user.
     */
    private function mockSocialiteDriver(string $provider, SocialiteUserContract $socialUser): void
    {
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($socialUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with($provider)
            ->andReturn($driver);
    }

    /**
     * Provider cases: Google & Facebook use GET callbacks; Apple uses POST form_post.
     */
    public static function socialProviders(): array
    {
        return [
            'google' => ['google', 'GET'],
            'facebook' => ['facebook', 'GET'],
            'apple' => ['apple', 'POST'],
        ];
    }

    /**
     * Verify Google, Facebook, and Apple callbacks each create a passwordless User
     * plus a SocialAccount row and log the user into `/dashboard`.
     */
    #[DataProvider('socialProviders')]
    public function test_oauth_callback_creates_user_and_social_account_and_logs_in(
        string $provider,
        string $httpMethod,
    ): void {
        $socialUser = $this->fakeSocialiteUser(
            id: "{$provider}-uid-123",
            name: 'Demo Learner',
            email: "{$provider}.learner@example.test",
        );
        $this->mockSocialiteDriver($provider, $socialUser);

        $url = route('auth.social.callback', ['provider' => $provider]);
        $response = $httpMethod === 'POST' ? $this->post($url) : $this->get($url);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', "{$provider}.learner@example.test")->first();
        $this->assertNotNull($user);
        $this->assertNull($user->password, 'OAuth-only users should have a nullable password.');
        $this->assertFalse($user->hasPassword());

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => $provider,
            'provider_user_id' => "{$provider}-uid-123",
            'provider_email' => "{$provider}.learner@example.test",
        ]);
    }

    /**
     * Verify Apple's cross-site `POST /auth/apple/callback` succeeds WITHOUT a
     * Laravel `_token` CSRF field (verifying the scoped CSRF exemption in
     * `bootstrap/app.php`).
     */
    public function test_apple_post_callback_succeeds_without_csrf_token(): void
    {
        // Even with CSRF middleware active, `auth/apple/callback` is explicitly
        // exempted because Apple sends a cross-site `response_mode=form_post`.
        $socialUser = $this->fakeSocialiteUser(
            id: 'apple-sub-999',
            name: null, // Apple omits name on repeat logins; controller falls back to email prefix
            email: 'apple.repeat@example.test',
            avatar: null,
        );
        $this->mockSocialiteDriver('apple', $socialUser);

        $response = $this->post('/auth/apple/callback', [
            'code' => 'fake-apple-auth-code',
            'state' => 'fake-state',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'apple.repeat@example.test',
        ]);
    }

    /**
     * Verify account linking: when a User with the same email already exists,
     * signing in via OAuth links a new SocialAccount to that existing User
     * instead of creating a duplicate User row.
     */
    public function test_oauth_callback_links_to_existing_user_with_same_email(): void
    {
        $existingUser = User::factory()->create([
            'name' => 'Existing User',
            'email' => 'shared@example.test',
            'password' => Hash::make('MyLocalPassword1!'),
        ]);

        $socialUser = $this->fakeSocialiteUser(
            id: 'google-uid-shared',
            name: 'Existing User',
            email: 'shared@example.test',
        );
        $this->mockSocialiteDriver('google', $socialUser);

        $response = $this->get(route('auth.social.callback', ['provider' => 'google']));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($existingUser);
        $this->assertSame(1, User::where('email', 'shared@example.test')->count());

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $existingUser->id,
            'provider' => 'google',
            'provider_user_id' => 'google-uid-shared',
        ]);
    }

    /**
     * Verify unlinking is BLOCKED when the user has no password and only 1
     * connected social account (preventing permanent account lockout).
     */
    public function test_unlink_is_blocked_when_user_has_no_password_and_one_social_account(): void
    {
        $user = User::factory()->create([
            'password' => null,
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-only-1',
            'provider_email' => $user->email,
        ]);

        $response = $this->actingAs($user)
            ->delete(route('auth.social.unlink', ['provider' => 'google']));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
        ]);
    }

    /**
     * Verify unlinking SUCCEEDS when the user has a local password (or 2+ social accounts).
     */
    public function test_unlink_succeeds_when_user_has_password_or_multiple_social_accounts(): void
    {
        // Case 1: User has a local password + 1 social account
        $userWithPassword = User::factory()->create([
            'password' => Hash::make('Secret123!'),
        ]);
        SocialAccount::create([
            'user_id' => $userWithPassword->id,
            'provider' => 'facebook',
            'provider_user_id' => 'fb-1',
            'provider_email' => $userWithPassword->email,
        ]);

        $this->actingAs($userWithPassword)
            ->delete(route('auth.social.unlink', ['provider' => 'facebook']))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('social_accounts', [
            'user_id' => $userWithPassword->id,
            'provider' => 'facebook',
        ]);

        // Case 2: Passwordless user with 2 social accounts can unlink 1 of them
        $passwordlessUser = User::factory()->create(['password' => null]);
        SocialAccount::create([
            'user_id' => $passwordlessUser->id,
            'provider' => 'google',
            'provider_user_id' => 'g-2',
            'provider_email' => $passwordlessUser->email,
        ]);
        SocialAccount::create([
            'user_id' => $passwordlessUser->id,
            'provider' => 'apple',
            'provider_user_id' => 'a-2',
            'provider_email' => $passwordlessUser->email,
        ]);

        $this->actingAs($passwordlessUser)
            ->delete(route('auth.social.unlink', ['provider' => 'apple']))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('social_accounts', [
            'user_id' => $passwordlessUser->id,
            'provider' => 'apple',
        ]);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $passwordlessUser->id,
            'provider' => 'google',
        ]);
    }

    /**
     * Verify local mock mode works ONLY when `APP_ENV=local` AND `AUTH_DEMO_MOCK=true`,
     * and returns 404 when disabled or running in a non-local environment.
     */
    public function test_local_mock_mode_works_in_local_env_and_404s_when_disabled_or_non_local(): void
    {
        // 1. In PHPUnit (`APP_ENV=testing`), mock route MUST return 404 even if config is true.
        config(['auth_demo.mock_enabled' => true]);
        $this->get('/auth/google/mock')->assertStatus(404);

        // 2. Switch environment to `local` with mock disabled -> still 404.
        $this->app['env'] = 'local';
        config(['auth_demo.mock_enabled' => false]);
        $this->get('/auth/google/mock')->assertStatus(404);

        // 3. `local` env + `AUTH_DEMO_MOCK=true` -> logs in a deterministic demo user.
        config(['auth_demo.mock_enabled' => true]);
        $response = $this->get('/auth/google/mock');

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('social_accounts', [
            'provider' => 'google',
        ]);
    }
}
