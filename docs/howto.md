# How-To Guide: Running & Configuring the Laravel Multi-Auth Demo

This guide walks you through running the demo from a **fresh Git checkout** (no prior PHP, Composer, or Node setup required when using Docker), testing all four authentication flows immediately, and connecting real **Google**, **Facebook**, and **Apple** OAuth credentials.

---

## 1. Prerequisites

Choose **one** of the following setups:

- **Option A: Docker (Recommended — zero host PHP/Node setup)**
  - [Docker Desktop](https://www.docker.com/products/docker-desktop/) (or Docker Engine + Compose v2)
  - Git
- **Option B: Native PHP (e.g., Laravel Herd)**
  - PHP 8.4+ (with `pdo_sqlite`, `curl`, `mbstring`, `xml`, `zip`, `bcmath`)
  - Composer 2
  - Node.js 22+ & npm
  - Git

---

## 2. Clean Checkout Setup (Docker — Recommended)

### Step 1: Clone the repository
```bash
git clone https://github.com/Surrenda-Soft/laravel-demo.git
cd laravel-demo
```

### Step 2: Create your `.env` file and empty SQLite database
- **Windows (PowerShell):**
  ```powershell
  Copy-Item .env.example .env
  New-Item -ItemType File -Path database\database.sqlite -Force | Out-Null
  ```
- **macOS / Linux / Git Bash:**
  ```bash
  cp .env.example .env
  touch database/database.sqlite
  ```

### Step 3: Build the Docker image and install dependencies
```bash
docker compose build
docker compose run --rm --entrypoint bash app -c "composer install && npm install && php artisan key:generate && php artisan migrate && npm run build"
```

### Step 4: Start the local dev server
```bash
docker compose up
```
*(Or `docker compose up -d` to run in the background.)*

Open **http://localhost:8000** in your browser!
- **Laravel server:** `http://localhost:8000`
- **Vite HMR (live CSS/Blade reload):** `http://localhost:5173`

---

## 3. Clean Checkout Setup (Native PHP / Laravel Herd)

If you already have PHP 8.4+, Composer, and Node 22+ installed on your machine:

```bash
git clone https://github.com/Surrenda-Soft/laravel-demo.git
cd laravel-demo
cp .env.example .env          # PowerShell: Copy-Item .env.example .env
touch database/database.sqlite # PowerShell: New-Item -ItemType File database\database.sqlite -Force
composer install
npm install
php artisan key:generate
php artisan migrate
composer run dev
```

Make sure `APP_URL` in `.env` matches the local URL printed by `composer run dev` (by default `http://localhost:8000`).

---

## 4. Testing Immediately (Local Demo Mock Mode)

Out of the box, `.env.example` sets:
```env
APP_ENV=local
AUTH_DEMO_MOCK=true
MAIL_MAILER=log
```

This lets you test **all four authentication flows** immediately without registering any external OAuth apps:

1. **Email & Password:**
   - Go to `/register` to create an account (stored in `database/database.sqlite` with Bcrypt password hashing).
   - Test `/forgot-password` — because `MAIL_MAILER=log`, Laravel writes the reset email and clickable reset link into `storage/logs/laravel.log`.
2. **Google, Apple, and Facebook (Simulated Local Mock):**
   - Click **Continue with Google**, **Continue with Apple**, or **Continue with Facebook** on `/login` or `/register`.
   - `SocialAuthController::mockLogin()` simulates the OAuth callback using the exact same `handleSocialUser()` pipeline as real OAuth, creating a passwordless user (`users.password = null`) and a `social_accounts` row.
   - Visit `/dashboard` to see your profile, connected providers, **Link Account**, and **Unlink** (including the lockout-protection guard that prevents removing your last sign-in method if you have no password).

> **Note:** Mock mode is strictly locked to `APP_ENV=local` and automatically yields to real Socialite OAuth for any provider whose `CLIENT_ID` and `CLIENT_SECRET` are set in `.env`.

---

## 5. Getting Real OAuth IDs & Keys

Once you add a provider's credentials to `.env`, restart the app container (`docker compose restart app`) and refresh `http://localhost:8000` — the provider's badge flips from **Local Demo Mock** to **Ready**. (Set `AUTH_DEMO_MOCK=false` when you want unconfigured providers to show setup hints instead of mock login.)

### 1. Google OAuth 2.0 (Free, ~3 minutes)
- **Account needed:** Any Google account (no credit card required).
- **Where:** [Google Cloud Console](https://console.cloud.google.com/)
- **Steps:**
  1. Create a new project (e.g., `laravel-demo`).
  2. Go to **APIs & Services → OAuth consent screen** → choose **External**, fill in App Name and your email, and add your own Gmail under **Test users**.
  3. Go to **APIs & Services → Credentials → Create Credentials → OAuth client ID** → choose **Web application**.
  4. Under **Authorized JavaScript origins**, add `http://localhost:8000`.
  5. Under **Authorized redirect URIs**, add:
     `http://localhost:8000/auth/google/callback`
  6. Copy the **Client ID** and **Client Secret** into `.env`:
     ```env
     GOOGLE_CLIENT_ID=your-google-client-id
     GOOGLE_CLIENT_SECRET=your-google-client-secret
     GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
     ```

### 2. Facebook Login (Free, ~5 minutes)
- **Account needed:** A personal Facebook account registered as a Meta Developer.
- **Where:** [Meta for Developers](https://developers.facebook.com/)
- **Steps:**
  1. Click **My Apps → Create App** → choose **Authenticate and request data from users with Facebook Login** (or **Consumer / Other**).
  2. Add the **Facebook Login** product → go to **Facebook Login → Settings**.
  3. Under **Valid OAuth Redirect URIs**, add:
     `http://localhost:8000/auth/facebook/callback`
  4. Go to **App Settings → Basic** and copy **App ID** and **App Secret** into `.env`:
     ```env
     FACEBOOK_CLIENT_ID=your-facebook-app-id
     FACEBOOK_CLIENT_SECRET=your-facebook-app-secret
     FACEBOOK_REDIRECT_URI=http://localhost:8000/auth/facebook/callback
     ```
  5. Leave the app in **Development Mode** — it works immediately for your own Facebook account and any users added under **App Roles → Testers**.

### 3. Sign in with Apple (Paid Apple Developer Account, ~10 minutes)
- **Account needed:** Paid [Apple Developer Program](https://developer.apple.com/programs/) membership (\$99 USD/year).
- **HTTPS requirement:** Apple rejects `http://localhost` redirect URIs. Expose your local server over HTTPS first (e.g., `cloudflared tunnel --url http://localhost:8000` or `ngrok http 8000`).
- **Where:** [Apple Developer Portal — Certificates, Identifiers & Profiles](https://developer.apple.com/account/resources/identifiers/list)
- **Steps:**
  1. **App ID:** Create an App ID (e.g., `com.surrendasoft.laraveldemo`) and enable the **Sign in with Apple** capability.
  2. **Services ID:** Create a Services ID (e.g., `com.surrendasoft.laraveldemo.web` — this is your `APPLE_CLIENT_ID`), enable **Sign in with Apple**, click **Configure**, and add:
     - **Domain:** your HTTPS tunnel domain (e.g., `random-name.trycloudflare.com`)
     - **Return URL:** `https://random-name.trycloudflare.com/auth/apple/callback`
  3. **Private Key (`.p8`):** Go to **Keys → +**, enable **Sign in with Apple**, associate it with your App ID, and download the `.p8` file (note the **Key ID** and your 10-character **Team ID**).
  4. **Generate `APPLE_CLIENT_SECRET`:** Apple requires a signed ES256 JWT (valid up to 6 months) generated from your Team ID, Key ID, Services ID, and `.p8` private key.
  5. Add the values to `.env`:
     ```env
     APP_URL=https://random-name.trycloudflare.com
     APPLE_CLIENT_ID=com.surrendasoft.laraveldemo.web
     APPLE_CLIENT_SECRET=your-signed-es256-jwt
     APPLE_REDIRECT_URI=https://random-name.trycloudflare.com/auth/apple/callback
     ```

---

## 6. Everyday Commands & Troubleshooting

| Task | Command |
| --- | --- |
| Start Laravel + Vite (foreground) | `docker compose up` |
| Start in background | `docker compose up -d` |
| Stop containers | `docker compose down` |
| Restart after editing `.env` | `docker compose restart app` |
| Run automated test suite (16 tests) | `docker compose run --rm app php artisan test` |
| Reset local SQLite database | `docker compose run --rm app php artisan migrate:fresh` |
| Clear cached config | `docker compose run --rm app php artisan config:clear` |
| View password-reset emails | Open `storage/logs/laravel.log` |
