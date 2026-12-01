<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Feature tests for traditional Email + Password authentication.
 *
 * `RefreshDatabase` runs all migrations in an isolated in-memory SQLite
 * database before each test and rolls back afterward, keeping tests fast
 * and completely independent.
 */
class EmailAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify the public landing page loads and introduces all four sign-in methods.
     */
    public function test_landing_page_returns_200_and_lists_all_four_auth_methods(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Email');
        $response->assertSee('Google');
        $response->assertSee('Apple');
        $response->assertSee('Facebook');
    }

    /**
     * Verify the `auth` middleware protects `/dashboard` from guests.
     */
    public function test_unauthenticated_dashboard_redirects_to_login(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    /**
     * Verify a new user can register with email & password, is immediately
     * authenticated, and lands on `/dashboard`.
     */
    public function test_user_can_register_with_email_and_password(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'SuperSecret123!',
            'password_confirmation' => 'SuperSecret123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'ada@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Ada Lovelace', $user->name);
        $this->assertTrue(Hash::check('SuperSecret123!', $user->password));
        $this->assertTrue($user->hasPassword());
    }

    /**
     * Verify an existing user can log in with valid credentials and log out.
     */
    public function test_user_can_login_with_valid_credentials_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'grace@example.com',
            'password' => Hash::make('CorrectHorseBattery99!'),
        ]);

        // 1. Log in with valid credentials
        $loginResponse = $this->post(route('login.store'), [
            'email' => 'grace@example.com',
            'password' => 'CorrectHorseBattery99!',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        // 2. Log out via POST /logout
        $logoutResponse = $this->post(route('logout'));

        $logoutResponse->assertRedirect(route('home'));
        $this->assertGuest();
    }

    /**
     * Verify logging in with a wrong password fails with a validation error
     * and leaves the user unauthenticated.
     */
    public function test_invalid_password_fails_login_with_validation_error(): void
    {
        User::factory()->create([
            'email' => 'alan@example.com',
            'password' => Hash::make('RealPassword123!'),
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'alan@example.com',
            'password' => 'WrongPassword!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * Verify requesting a password reset link dispatches Laravel's ResetPassword
     * notification and flashes a status message.
     *
     * Locally in Docker, `MAIL_MAILER=log` writes this email to
     * `storage/logs/laravel.log`. In tests, `Notification::fake()` intercepts it.
     */
    public function test_password_reset_link_request_succeeds(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset@example.com',
        ]);

        $response = $this->post(route('password.email'), [
            'email' => 'reset@example.com',
        ]);

        $response->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }
}
