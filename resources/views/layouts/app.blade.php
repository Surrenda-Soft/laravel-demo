{{--
  Base Application Layout (resources/views/layouts/app.blade.php)

  Why a layout file?
  In Laravel Blade, child views use `@extends('layouts.app')` and `@section('content')`
  so every page shares the same HTML `<head>`, Vite assets, navigation bar, flash
  message banners, and footer without duplicating markup.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Child views can customize the page title with @section('title', '...') --}}
    <title>@yield('title', 'Laravel Multi-Auth Demo')</title>

    {{--
      `@vite(...)` reads `public/build/manifest.json` in production/built mode,
      or connects to the Vite dev server on :5173 when `npm run dev` is running.
    --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 font-sans">

    {{-- Top Navigation Bar: sticky header with responsive flex layout --}}
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            {{-- Brand link using Laravel's named route helper `route('home')` --}}
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold text-slate-900 hover:text-indigo-600 transition-colors">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white text-sm font-bold shadow-xs">
                    LA
                </span>
                <span class="text-base sm:text-lg tracking-tight">Laravel Multi-Auth Demo</span>
            </a>

            {{-- Navigation actions change based on authentication state --}}
            <nav class="flex items-center gap-2 sm:gap-3 text-sm font-medium">
                {{-- `@auth` renders only when a user is currently logged in --}}
                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="px-3 py-2 rounded-lg text-slate-700 hover:text-indigo-600 hover:bg-slate-100 transition-colors"
                    >
                        Dashboard
                    </a>

                    {{--
                      Sign Out MUST be a POST form (never a GET link) so other websites
                      cannot log a user out via an `<img>` or link click (CSRF protection).
                      `@csrf` injects a hidden `_token` input verified by Laravel middleware.
                    --}}
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button
                            type="submit"
                            class="px-3.5 py-2 rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition-colors cursor-pointer"
                        >
                            Sign Out
                        </button>
                    </form>
                @endauth

                {{-- `@guest` renders only when the visitor is NOT signed in --}}
                @guest
                    <a
                        href="{{ route('login') }}"
                        class="px-3 py-2 rounded-lg text-slate-700 hover:text-indigo-600 hover:bg-slate-100 transition-colors"
                    >
                        Sign In
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 shadow-xs transition-colors"
                    >
                        Create Account
                    </a>
                @endguest
            </nav>
        </div>
    </header>

    {{-- Main Page Container: `flex-1` pushes the footer to the bottom on short pages --}}
    <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">

        {{--
          Session Flash Banners:
          Controllers flash one-time messages via `->with('status', '...')` or `->with('error', '...')`.
          Laravel automatically clears them after the next request.
        --}}
        @if (session('status'))
            <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-start gap-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-start gap-3">
                <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Child view content is injected here --}}
        @yield('content')
    </main>

    {{-- Clean Footer --}}
    <footer class="border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-500">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
            <p>Laravel Multi-Auth Demo &middot; Email + Google + Apple + Facebook via Laravel Socialite</p>
            <p>Built with Laravel 13, SQLite, Tailwind CSS v4 &amp; Docker</p>
        </div>
    </footer>

</body>
</html>
