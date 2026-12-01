# Plan: Laravel 12 Multi-Provider Auth Demo

**Status:** In Progress  
**Created:** 2026-12-01  
**Target Repo:** `https://github.com/surrenda-soft/laravel-demo` (public)

## User Story

> **As a** developer evaluating Laravel authentication,  
> **I want** a clean, self-contained Laravel demo hosted on a local dev server with Email, Google, Apple, and Facebook sign-in,  
> **so that** I can run it locally in minutes and clearly see how all four auth flows work end-to-end.

## Acceptance Criteria

- **AC-1 (Local Dev Server):** App runs locally via `docker compose up` (or native `composer run dev`) and serves the demo landing page on `http://localhost:8000` (with Vite on `:5173`).
- **AC-2 (Email Auth):** Users can register, log in, log out, and reset passwords with email + password (`MAIL_MAILER=log` locally so no SMTP server is required).
- **AC-3 (OAuth — Google, Facebook, Apple):** Users can sign in via Google, Facebook, and Apple using a unified `SocialAuthController` backed by `laravel/socialite` and `socialiteproviders/apple`.
- **AC-4 (Account Linking):** Signing in with a social provider whose verified email matches an existing user links the provider in `social_accounts` instead of failing or creating duplicate users.
- **AC-5 (Demo Dashboard & Provider Status):** Authenticated users land on `/dashboard` showing their profile, avatar, active sign-in method, and connected providers; unconfigured OAuth providers display a clear setup hint (or local-only mock login when `AUTH_DEMO_MOCK=true`).
- **AC-6 (Automated Tests):** Feature tests verify email auth, all 3 OAuth callbacks (mocking Socialite), Apple `POST` callback without CSRF, duplicate-email account linking, and unlink lockout protection.

## Data Model

1. **`users`**: standard Laravel `users` table with `password` nullable (for OAuth-only users) and `avatar` (nullable string).
2. **`social_accounts`**: `id`, `user_id` (FK -> `users.id` cascade delete), `provider` (`google` | `facebook` | `apple`), `provider_user_id`, `provider_email` (nullable), `avatar` (nullable), `timestamps`, unique `(provider, provider_user_id)`.

## Swarm Execution

- **Coordinator:** Docker dev server + Laravel 12 scaffold + SQLite + Git/GitHub public repo (`surrenda-soft/laravel-demo`) + final integration & verification.
- **`auth-backend`:** Migrations, Models, Socialite/Apple provider wiring, CSRF exemption, `AuthProviderStatus`, `EmailAuthController`, `SocialAuthController`, `DashboardController`, `routes/web.php`.
- **`ui-frontend`:** Heavily commented Blade layouts, landing page, login/register/password-reset views, social buttons partial, dashboard view, Vite/Tailwind setup.
- **`docs-and-qa`:** `docs/Architecture.md` (with Mermaid diagrams), `README.md` walkthrough + OAuth setup guides, `tests/Feature/Auth/EmailAuthTest.php`, `tests/Feature/Auth/SocialAuthTest.php`.
