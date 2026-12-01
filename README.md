# Laravel Multi-Auth Demo

A clean, beginner-friendly **Laravel 12** demo application showcasing **four authentication methods** in one cohesive codebase:

1. **Email & Password** (Register, Login, Logout, Password Reset via `MAIL_MAILER=log`)
2. **Google OAuth 2.0** (via `laravel/socialite`)
3. **Sign in with Apple** (via `socialiteproviders/apple` + `form_post` `POST` callback)
4. **Facebook Login** (via `laravel/socialite`)

Every controller, model, migration, route, and Blade view is heavily commented to explain **how** and **why** each piece works.

- **Step-by-Step Setup & OAuth Keys Guide:** [`docs/howto.md`](docs/howto.md) *(clean-checkout Docker/native setup, mock mode, Google/Facebook/Apple keys)*
- **Architecture & Diagrams:** [`docs/Architecture.md`](docs/Architecture.md) *(Mermaid flowcharts, OAuth sequences, ERD, security invariants)*

---

## Quick Start (Clean Checkout with Docker)

You do **not** need PHP, Composer, or Node.js installed on your machine—everything runs inside Docker with zero-config SQLite.

1. **Clone and prepare `.env` + SQLite:**
   ```bash
   git clone https://github.com/Surrenda-Soft/laravel-demo.git
   cd laravel-demo
   cp .env.example .env          # PowerShell: Copy-Item .env.example .env
   touch database/database.sqlite # PowerShell: New-Item -ItemType File database\database.sqlite -Force
   ```

2. **Build, install dependencies, and migrate:**
   ```bash
   docker compose build
   docker compose run --rm --entrypoint bash app -c "composer install && npm install && php artisan key:generate && php artisan migrate && npm run build"
   ```

3. **Start the dev servers:**
   ```bash
   docker compose up
   ```
   This starts:
   - **Laravel app server:** `http://localhost:8000`
   - **Vite HMR asset server:** `http://localhost:5173`

4. **Open `http://localhost:8000` in your browser.**

5. **Test all 4 auth buttons immediately!**
   By default, `.env.example` sets:
   ```env
   AUTH_DEMO_MOCK=true
   ```
   When `APP_ENV=local` and `AUTH_DEMO_MOCK=true`, clicking **Google**, **Apple**, or **Facebook** without real OAuth keys runs a local simulated OAuth login so you can explore:
   - Creating passwordless OAuth users (`users.password = null`)
   - Linking multiple providers to the same email address
   - Unlinking providers from `/dashboard` (including the lockout-protection guard)

   When you are ready to test real OAuth credentials, set `AUTH_DEMO_MOCK=false` in `.env` and follow the provider setup steps below (or in [`docs/howto.md`](docs/howto.md)).

> **Password Resets Locally:** `.env` uses `MAIL_MAILER=log`, so password-reset emails are written to `storage/logs/laravel.log` instead of requiring an SMTP server.

---

## Optional: Native PHP / Laravel Herd Setup

If you already have PHP 8.3+, Composer, and Node.js 22+ installed locally (or use Laravel Herd):

```bash
composer run setup
composer run dev
```

Then open the URL printed by `composer run dev` (and ensure `APP_URL` in `.env` matches it so OAuth redirect URIs align).

---

## Setting Up Real OAuth Providers

Set `AUTH_DEMO_MOCK=false` in `.env`, then configure any combination of the providers below.

### 1. Google OAuth 2.0 (Google Cloud Console)

1. Go to [Google Cloud Console](https://console.cloud.google.com/) and create or select a project.
2. Navigate to **APIs & Services → OAuth consent screen**, configure **External** (or Internal), and add your test user email if in Testing mode.
3. Navigate to **APIs & Services → Credentials → Create Credentials → OAuth client ID**.
4. Choose **Web application**.
5. Add Authorized JavaScript origin:
   - `http://localhost:8000`
6. Add Authorized redirect URI:
   - `http://localhost:8000/auth/google/callback`
7. Copy the **Client ID** and **Client Secret** into `.env`:
   ```env
   GOOGLE_CLIENT_ID=your-google-client-id
   GOOGLE_CLIENT_SECRET=your-google-client-secret
   GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
   ```

### 2. Facebook Login (Meta for Developers)

1. Go to [Meta for Developers](https://developers.facebook.com/) and create a new App (**Authenticate and request data from users with Facebook Login**).
2. Under **Facebook Login → Settings**, add the **Valid OAuth Redirect URI**:
   - `http://localhost:8000/auth/facebook/callback`
3. Under **App Settings → Basic**, copy the **App ID** and **App Secret** into `.env`:
   ```env
   FACEBOOK_CLIENT_ID=your-facebook-app-id
   FACEBOOK_CLIENT_SECRET=your-facebook-app-secret
   FACEBOOK_REDIRECT_URI="${APP_URL}/auth/facebook/callback"
   ```

### 3. Sign in with Apple (Apple Developer Portal)

Apple **requires an HTTPS callback URL** (plain `http://localhost:8000` is rejected by Apple) and sends the callback as a cross-site **`POST`** (`response_mode=form_post`).

1. **Start an HTTPS tunnel** to your local port `8000` using `cloudflared` or `ngrok`:
   ```bash
   # Option A: Cloudflare Tunnel (no account needed for quick tunnels)
   cloudflared tunnel --url http://localhost:8000

   # Option B: ngrok
   ngrok http 8000
   ```
   Copy the generated `https://...` URL (e.g., `https://example.trycloudflare.com`).

2. **In the [Apple Developer Portal](https://developer.apple.com/account/resources/identifiers/list):**
   - Create an **App ID** with **Sign in with Apple** enabled.
   - Create a **Services ID** (this is your `APPLE_CLIENT_ID`), enable **Sign in with Apple**, and configure:
     - **Domains and Subdomains:** `example.trycloudflare.com`
     - **Return URLs:** `https://example.trycloudflare.com/auth/apple/callback`
   - Under **Keys**, create a new key with **Sign in with Apple** enabled and download the `.p8` private key.
   - Generate a signed `ES256` JWT client secret (`APPLE_CLIENT_SECRET`) from your Team ID, Services ID, Key ID, and `.p8` key.

3. **Update `.env`:**
   ```env
   APP_URL=https://example.trycloudflare.com
   APPLE_CLIENT_ID=com.yourcompany.laraveldemo.service
   APPLE_CLIENT_SECRET=your-generated-es256-jwt
   APPLE_REDIRECT_URI="https://example.trycloudflare.com/auth/apple/callback"
   ```

> **Why is `auth/apple/callback` exempt from CSRF?**  
> Apple submits the callback as a cross-site `POST` form from `appleid.apple.com`, which cannot include Laravel's `_token` cookie-bound CSRF input. `bootstrap/app.php` exempts **only** `auth/apple/callback` while Socialite's `state` parameter protects the OAuth handshake.

---

## Running Automated Tests

Run the full PHPUnit test suite inside Docker (uses an isolated SQLite `:memory:` database and mocks Socialite—no real OAuth keys required):

```bash
docker compose run --rm app php artisan test
```

Or run only the auth feature tests:

```bash
docker compose run --rm app php artisan test tests/Feature/Auth
```

---

## Code Tour

Start with these heavily-commented files to see how everything fits together:

| File | What You'll Learn |
| --- | --- |
| [`docs/Architecture.md`](docs/Architecture.md) | System diagrams, OAuth `GET` vs. Apple `POST` sequence diagram, ERD, and security invariants |
| [`routes/web.php`](routes/web.php) | All named routes for email auth, password reset, social OAuth, mock login, and dashboard |
| [`bootstrap/app.php`](bootstrap/app.php) | Scoped CSRF exemption for `auth/apple/callback` |
| [`app/Services/AuthProviderStatus.php`](app/Services/AuthProviderStatus.php) | How the app detects configured keys vs. local mock mode |
| [`app/Http/Controllers/Auth/EmailAuthController.php`](app/Http/Controllers/Auth/EmailAuthController.php) | Validation, `Hash::make`, `session()->regenerate()`, and `Password::sendResetLink` |
| [`app/Http/Controllers/Auth/SocialAuthController.php`](app/Http/Controllers/Auth/SocialAuthController.php) | Unified OAuth `redirect`/`callback`, email-based account linking, mock mode, and unlink lockout guard |
| [`app/Models/User.php`](app/Models/User.php) & [`app/Models/SocialAccount.php`](app/Models/SocialAccount.php) | `1:N` Eloquent relationship and `hasPassword()` / `connectedProviders()` helpers |
| [`resources/views/dashboard.blade.php`](resources/views/dashboard.blade.php) | Profile display, connected-provider badges, and link/unlink forms |
| [`tests/Feature/Auth/EmailAuthTest.php`](tests/Feature/Auth/EmailAuthTest.php) & [`tests/Feature/Auth/SocialAuthTest.php`](tests/Feature/Auth/SocialAuthTest.php) | PHPUnit feature tests with `RefreshDatabase` and `Socialite` mocking |
