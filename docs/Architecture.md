# Architecture

Living high-level architecture for **Laravel Multi-Auth Demo**. This repository demonstrates a clean, beginner-friendly Laravel application with four authentication methods (**Email + Password**, **Google**, **Apple**, and **Facebook**) running on a local Docker dev server with zero-config SQLite.

---

## Project Layout

| Path | Role |
| --- | --- |
| `Dockerfile`, `compose.yaml` | Local dev stack: PHP 8.4 + Composer + Node 22 (`app` on `:8000`, `vite` HMR on `:5173`) |
| `bootstrap/app.php` | Application bootstrap, middleware configuration, and scoped CSRF exemption for `auth/apple/callback` |
| `routes/web.php` | All web routes (`home`, email auth, password reset, social OAuth redirect/callback/mock/unlink, `dashboard`) |
| `app/Services/AuthProviderStatus.php` | Inspects `.env` / `config/services.php` and `AUTH_DEMO_MOCK` to report provider status (`configured`, `mock`, `unconfigured`) |
| `app/Http/Controllers/Auth/EmailAuthController.php` | Registration, login, logout, forgot-password, and password-reset flows |
| `app/Http/Controllers/Auth/SocialAuthController.php` | Unified OAuth `redirect`, `callback`, local `mockLogin`, `unlink`, and shared `handleSocialUser()` account-linking logic |
| `app/Http/Controllers/DashboardController.php` | Renders landing page (`welcome`) and authenticated `dashboard` |
| `app/Providers/AppServiceProvider.php` | Registers the `SocialiteWasCalled` listener for `socialiteproviders/apple` |
| `app/Models/User.php`, `app/Models/SocialAccount.php` | Eloquent models with `1:N` relationship (`users` hasMany `social_accounts`) and `hasPassword()` / `connectedProviders()` helpers |
| `config/services.php`, `config/auth_demo.php` | OAuth provider credentials (`google`, `facebook`, `apple`) and local demo mock toggle (`AUTH_DEMO_MOCK`) |
| `database/migrations/` | Schema for `users` (nullable `password`, `avatar`) and `social_accounts` (`provider`, `provider_user_id`, unique constraint) |
| `resources/views/` | Heavily commented Blade templates (`layouts/app.blade.php`, `welcome`, `dashboard`, `auth/*`, `partials/social-buttons`) |
| `tests/Feature/Auth/` | PHPUnit feature tests (`EmailAuthTest.php`, `SocialAuthTest.php`) covering all 4 auth flows and security invariants |

---

## System Architecture

```mermaid
flowchart LR
    Browser["Browser (localhost:8000)"]
    Vite["Vite Dev Server (:5173 HMR)"]
    App["Laravel Dev Server (:8000)"]
    Routes["routes/web.php + Middleware"]
    EmailCtrl["EmailAuthController"]
    SocialCtrl["SocialAuthController"]
    StatusSvc["AuthProviderStatus"]
    Socialite["Laravel Socialite + Apple Provider"]
    OAuth["Google / Facebook / Apple"]
    DB["SQLite (database/database.sqlite)"]

    Browser -->|"HTTP Requests"| App
    Browser -.->|"Hot CSS/JS"| Vite
    App --> Routes
    Routes -->|"Email / Password / Reset"| EmailCtrl
    Routes -->|"OAuth / Mock / Unlink"| SocialCtrl
    Routes -->|"Provider Badges"| StatusSvc
    EmailCtrl --> DB
    SocialCtrl --> StatusSvc
    SocialCtrl --> Socialite
    Socialite <-->|"OAuth 2.0 / OIDC"| OAuth
    SocialCtrl --> DB
```

---

## OAuth Callback Flows (GET vs. Apple `form_post`)

Google and Facebook redirect the user back to Laravel via a standard **`GET`** request with `?code=...&state=...` in the query string. Because `GET` requests are safe/read-only in Laravel's CSRF middleware, no CSRF exemption is needed.

**Sign in with Apple** is different: when requesting `name` or `email` scopes, Apple sends the authorization response using `response_mode=form_post` — a **cross-site `POST`** from `appleid.apple.com` directly to `/auth/apple/callback`. Because that `POST` originates from Apple's domain, it does not carry Laravel's `_token` CSRF field. Therefore, `bootstrap/app.php` exempts **only** `auth/apple/callback` from CSRF verification, while Socialite's `state` parameter still protects against OAuth CSRF/login-CSRF attacks.

```mermaid
sequenceDiagram
    autonumber
    actor User
    participant App as "Laravel (SocialAuthController)"
    participant GF as "Google / Facebook"
    participant Apple as "Apple (appleid.apple.com)"
    participant DB as "SQLite (users + social_accounts)"

    Note over User,GF: Standard OAuth 2.0 GET Callback Flow
    User->>App: GET /auth/google/redirect
    App-->>User: 302 Redirect to Google (with state)
    User->>GF: Authenticate & consent
    GF-->>User: 302 Redirect to /auth/google/callback?code=...&state=...
    User->>App: GET /auth/google/callback (passes CSRF as GET)
    App->>GF: Exchange code for token & profile
    App->>DB: Find or link User + SocialAccount
    App-->>User: Login + session()->regenerate() -> /dashboard

    Note over User,Apple: Apple OAuth POST form_post Callback Flow
    User->>App: GET /auth/apple/redirect
    App-->>User: 302 Redirect to Apple (response_mode=form_post, state)
    User->>Apple: Authenticate with Apple ID
    Apple-->>User: Auto-submitting HTML form to /auth/apple/callback
    User->>App: POST /auth/apple/callback (no Laravel _token -> CSRF-exempt)
    App->>Apple: Verify state & exchange code for ID token
    App->>DB: Find or link User + SocialAccount (fallback name if repeat login)
    App-->>User: Login + session()->regenerate() -> /dashboard
```

---

## Data Model

- **Store type:** SQLite (`database/database.sqlite` in local dev, `:memory:` in PHPUnit).
- `users.password` is **nullable** so OAuth-only users can sign up without ever choosing a password.
- `social_accounts` enforces a composite unique index on `(provider, provider_user_id)` so one external account can never be attached to two local users.
- Deleting a `User` cascades to `social_accounts`.

```mermaid
erDiagram
    users ||--o{ social_accounts : "has many"
    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password "nullable for OAuth-only users"
        string avatar "nullable"
        string remember_token "nullable"
        timestamps created_at_updated_at
    }
    social_accounts {
        bigint id PK
        bigint user_id FK "cascadeOnDelete"
        string provider "google | facebook | apple"
        string provider_user_id
        string provider_email "nullable"
        string avatar "nullable"
        timestamps created_at_updated_at
    }
```

---

## Hard Rules & Security Invariants

1. **Scoped CSRF Exemption Only:** `bootstrap/app.php` calls `$middleware->validateCsrfTokens(except: ['auth/apple/callback'])`. No other route is exempted from CSRF protection; `google` and `facebook` callbacks use `GET`, and all state-changing forms (`login`, `register`, `logout`, `unlink`, password reset) require `@csrf`.
2. **Session Fixation Protection:** Every login and registration path (`EmailAuthController::login`, `EmailAuthController::register`, `SocialAuthController::handleSocialUser`) calls `$request->session()->regenerate()`, and `EmailAuthController::logout` calls `invalidate()` + `regenerateToken()`.
3. **Unlink Lockout Guard:** `SocialAuthController::unlink()` refuses to unlink a social provider if `!$user->hasPassword() && $user->socialAccounts()->count() <= 1`, preventing users from locking themselves out of their account.
4. **Local-Only Mock Mode:** `AuthProviderStatus::isMockModeAllowed()` strictly requires `app()->isLocal() && config('auth_demo.mock_enabled')`. In `production` or `testing` (unless explicitly in `local` env), `/auth/{provider}/mock` returns `404`.
5. **Verified Email Account Linking:** When an OAuth callback returns an email matching an existing `User`, `SocialAuthController::handleSocialUser()` links the new `SocialAccount` to that existing `User` instead of creating a duplicate user record.

---

## Modules, Routes & Local Services

| Service / Route | Purpose |
| --- | --- |
| `http://localhost:8000` (`app` container) | Laravel 12 dev server (`php artisan serve --host=0.0.0.0 --port=8000`) |
| `http://localhost:5173` (`vite` container) | Vite dev server for Tailwind CSS + JS HMR |
| `GET /` (`home`) | Landing page showing all 4 auth methods and live provider status badges |
| `GET/POST /login`, `/register`, `POST /logout` | Email & password authentication (`EmailAuthController`) |
| `GET/POST /forgot-password`, `/reset-password/{token}` | Password reset flow (`MAIL_MAILER=log` writes reset links to `storage/logs/laravel.log`) |
| `GET /auth/{provider}/redirect` (`auth.social.redirect`) | Starts OAuth flow (or redirects to mock flow when `AUTH_DEMO_MOCK=true` locally) |
| `GET|POST /auth/{provider}/callback` (`auth.social.callback`) | Handles Google/Facebook `GET` and Apple `POST` callbacks |
| `GET /auth/{provider}/mock` (`auth.social.mock`) | Local-only simulated OAuth login (`404` when disabled or non-local) |
| `DELETE /auth/{provider}/unlink` (`auth.social.unlink`) | Unlinks a connected provider (guarded against account lockout) |
| `GET /dashboard` (`dashboard`) | Authenticated user profile, active sign-in details, and linked provider management |
