<?php

namespace App\Services;

/**
 * Inspects which authentication methods are ready to use in the current environment.
 *
 * Why a dedicated Service class?
 * Instead of duplicating `config('services.google...')` checks in Blade templates
 * and controllers, both `DashboardController` and `SocialAuthController` inject
 * `AuthProviderStatus` via Laravel's service container (automatic dependency injection).
 */
class AuthProviderStatus
{
    /**
     * Local demo mock mode is ONLY allowed when BOTH conditions are true:
     * 1. `APP_ENV=local` (`app()->isLocal()`), AND
     * 2. `AUTH_DEMO_MOCK=true` (`config('auth_demo.mock_enabled')`).
     *
     * Requiring `app()->isLocal()` guarantees that even if someone accidentally
     * sets `AUTH_DEMO_MOCK=true` in production or staging, fake OAuth logins
     * can never be triggered outside local development.
     */
    public function isMockModeAllowed(): bool
    {
        return app()->isLocal() && (bool) config('auth_demo.mock_enabled', false);
    }

    /**
     * Check whether a social provider has its required OAuth credentials set.
     *
     * Every Socialite driver needs both `client_id` and `client_secret` in
     * `config/services.php` (populated from `.env`).
     */
    public function isConfigured(string $provider): bool
    {
        $config = config("services.{$provider}", []);

        return ! empty($config['client_id']) && ! empty($config['client_secret']);
    }

    /**
     * Return the list of `.env` variable names required for a given provider.
     *
     * @return array<int, string>
     */
    public function requiredEnvKeys(string $provider): array
    {
        return match ($provider) {
            'google' => ['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET', 'GOOGLE_REDIRECT_URI'],
            'apple' => ['APPLE_CLIENT_ID', 'APPLE_CLIENT_SECRET', 'APPLE_REDIRECT_URI'],
            'facebook' => ['FACEBOOK_CLIENT_ID', 'FACEBOOK_CLIENT_SECRET', 'FACEBOOK_REDIRECT_URI'],
            default => [],
        };
    }

    /**
     * Build the full status map for all 4 authentication methods, keyed by slug:
     * `'email'`, `'google'`, `'apple'`, `'facebook'`.
     *
     * Each entry has:
     * - `key`: string slug
     * - `label`: human-friendly display name
     * - `status`: 'configured' | 'mock' | 'unconfigured'
     * - `status_label`: 'Ready' | 'Local Demo Mock' | 'Needs .env Keys'
     * - `description`: short beginner-friendly explanation
     * - `required_env`: array of `.env` variable names
     * - `is_social`: bool (false for Email/Password, true for OAuth providers)
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     status: string,
     *     status_label: string,
     *     description: string,
     *     required_env: array<int, string>,
     *     is_social: bool,
     * }>
     */
    public function all(): array
    {
        return [
            'email' => [
                'key' => 'email',
                'label' => 'Email & Password',
                'status' => 'configured',
                'status_label' => 'Ready',
                'description' => 'Classic session-based login, registration, and password reset using SQLite and Laravel Auth.',
                'required_env' => [],
                'is_social' => false,
            ],
            'google' => $this->buildSocialEntry(
                key: 'google',
                label: 'Google',
                description: 'OAuth 2.0 via Laravel Socialite and Google Cloud Console.',
            ),
            'apple' => $this->buildSocialEntry(
                key: 'apple',
                label: 'Apple',
                description: 'Sign in with Apple via socialiteproviders/apple using a cross-site form_post callback.',
            ),
            'facebook' => $this->buildSocialEntry(
                key: 'facebook',
                label: 'Facebook',
                description: 'OAuth 2.0 via Laravel Socialite and Meta for Developers.',
            ),
        ];
    }

    /**
     * Shared helper to compute status metadata for a single OAuth provider.
     *
     * @return array{
     *     key: string,
     *     label: string,
     *     status: string,
     *     status_label: string,
     *     description: string,
     *     required_env: array<int, string>,
     *     is_social: bool,
     * }
     */
    private function buildSocialEntry(string $key, string $label, string $description): array
    {
        if ($this->isConfigured($key)) {
            $status = 'configured';
            $statusLabel = 'Ready';
        } elseif ($this->isMockModeAllowed()) {
            $status = 'mock';
            $statusLabel = 'Local Demo Mock';
        } else {
            $status = 'unconfigured';
            $statusLabel = 'Needs .env Keys';
        }

        return [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'status_label' => $statusLabel,
            'description' => $description,
            'required_env' => $this->requiredEnvKeys($key),
            'is_social' => true,
        ];
    }
}
