{{--
  Landing Page (resources/views/welcome.blade.php)

  `@extends('layouts.app')` inherits the navbar, Vite CSS/JS, and flash banners
  from `resources/views/layouts/app.blade.php`.
  Controller: `DashboardController@welcome` passes `$providers` (keyed by
  'email', 'google', 'apple', 'facebook') from `AuthProviderStatus::all()`.
--}}
@extends('layouts.app')

@section('title', 'Laravel Multi-Auth Demo — Email, Google, Apple & Facebook')

@section('content')
    {{-- Hero Section: introduces the stack and primary call-to-action buttons --}}
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-10 mb-8">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200 mb-4">
                Laravel 13 + Socialite + SQLite + Docker
            </span>

            <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 mb-4">
                Multi-Provider Authentication, Explained Clearly.
            </h1>

            <p class="text-base sm:text-lg text-slate-600 leading-relaxed mb-6">
                Sign in with classic <strong>Email &amp; Password</strong> or link <strong>Google</strong>,
                <strong>Apple</strong>, and <strong>Facebook</strong> accounts into one unified user profile.
                Every controller, route, migration, and Blade view is heavily commented for learning.
            </p>

            {{-- Primary CTAs adapt automatically based on whether the visitor is signed in --}}
            <div class="flex flex-wrap items-center gap-3">
                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-xs transition-colors"
                    >
                        Go to Dashboard
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-xs transition-colors"
                    >
                        Sign In
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-white text-slate-800 border border-slate-300 text-sm font-semibold hover:bg-slate-50 transition-colors"
                    >
                        Create Account
                    </a>
                @endauth
            </div>
        </div>
    </section>

    {{--
      4-Card Provider Status Grid:
      Tailwind `grid-cols-1 sm:grid-cols-2 lg:grid-cols-4` creates a responsive
      1-column mobile -> 2-column tablet -> 4-column desktop layout.
    --}}
    <section class="mb-10">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-semibold text-slate-900">Authentication Providers</h2>
            <span class="text-xs text-slate-500">Live status from <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">config/services.php</code></span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($providers ?? [] as $key => $provider)
                @php
                    // Map provider status to Tailwind badge colors:
                    // configured -> green Ready, mock -> amber Local Demo Mock, unconfigured -> slate Needs .env Keys
                    $badgeClasses = match ($provider['status'] ?? 'unconfigured') {
                        'configured' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'mock' => 'bg-amber-50 text-amber-700 border-amber-200',
                        default => 'bg-slate-100 text-slate-600 border-slate-200',
                    };
                @endphp

                <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col justify-between shadow-2xs hover:border-slate-300 transition-colors">
                    <div>
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <h3 class="font-semibold text-slate-900">{{ $provider['label'] }}</h3>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $badgeClasses }}">
                                {{ $provider['status_label'] }}
                            </span>
                        </div>

                        <p class="text-sm text-slate-600 leading-relaxed mb-4">
                            {{ $provider['description'] }}
                        </p>

                        @if (!empty($provider['required_env']) && ($provider['status'] ?? '') === 'unconfigured')
                            <p class="text-xs text-slate-500 font-mono bg-slate-50 border border-slate-200 rounded-lg p-2 mb-4 break-all">
                                {{ implode(', ', $provider['required_env']) }}
                            </p>
                        @endif
                    </div>

                    {{-- Quick-test link for each provider --}}
                    <div class="pt-3 border-t border-slate-100">
                        @if ($provider['is_social'] ?? false)
                            <a
                                href="{{ route('auth.social.redirect', $provider['key']) }}"
                                class="inline-flex items-center text-sm font-medium text-indigo-600 hover:text-indigo-700"
                            >
                                Test {{ $provider['label'] }} &rarr;
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center text-sm font-medium text-indigo-600 hover:text-indigo-700"
                            >
                                Sign in with Email &rarr;
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Short "How It Works" Visual Walkthrough --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-2xs">
        <h2 class="text-xl font-semibold text-slate-900 mb-5">How Multi-Auth Works Under the Hood</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="flex gap-3.5">
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-700 font-bold text-sm border border-indigo-200">
                    1
                </span>
                <div>
                    <h3 class="font-semibold text-slate-900 text-sm mb-1">Redirect or Mock</h3>
                    <p class="text-sm text-slate-600">
                        Clicking Google, Apple, or Facebook routes to <code class="font-mono text-xs bg-slate-100 px-1 py-0.5 rounded">SocialAuthController@redirect</code>, sending you to the provider (or local mock mode when <code class="font-mono text-xs bg-slate-100 px-1 py-0.5 rounded">AUTH_DEMO_MOCK=true</code>).
                    </p>
                </div>
            </div>

            <div class="flex gap-3.5">
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-700 font-bold text-sm border border-indigo-200">
                    2
                </span>
                <div>
                    <h3 class="font-semibold text-slate-900 text-sm mb-1">Match or Link User</h3>
                    <p class="text-sm text-slate-600">
                        On callback, Laravel checks <code class="font-mono text-xs bg-slate-100 px-1 py-0.5 rounded">social_accounts</code> first, then matches by email to avoid duplicate accounts, and links the provider.
                    </p>
                </div>
            </div>

            <div class="flex gap-3.5">
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-700 font-bold text-sm border border-indigo-200">
                    3
                </span>
                <div>
                    <h3 class="font-semibold text-slate-900 text-sm mb-1">Regenerate Session</h3>
                    <p class="text-sm text-slate-600">
                        <code class="font-mono text-xs bg-slate-100 px-1 py-0.5 rounded">Auth::login()</code> and <code class="font-mono text-xs bg-slate-100 px-1 py-0.5 rounded">session()->regenerate()</code> issue a fresh session cookie to prevent session fixation.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
