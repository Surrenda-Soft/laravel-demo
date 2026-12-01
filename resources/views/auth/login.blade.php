{{--
  Sign In Page (resources/views/auth/login.blade.php)

  Demonstrates:
  - `@extends('layouts.app')` to wrap the form in our shared page shell
  - `@csrf` to protect the POST form against Cross-Site Request Forgery
  - `old('email')` so the user doesn't have to retype their email on validation errors
  - `@error('email') ... @enderror` to display field-specific validation feedback
--}}
@extends('layouts.app')

@section('title', 'Sign In — Laravel Multi-Auth Demo')

@section('content')
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-slate-900">Sign in to your account</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Use your email and password or a connected social provider.
                </p>
            </div>

            {{-- Social Login Buttons Partial --}}
            @include('auth.partials.social-buttons')

            {{-- Visual Divider between OAuth and Email/Password --}}
            <div class="relative my-6">
                <div class="absolute inset-0 flex items-center" aria-hidden="true">
                    <div class="w-full border-t border-slate-200"></div>
                </div>
                <div class="relative flex justify-center text-xs uppercase">
                    <span class="bg-white px-3 text-slate-500 font-medium">Or continue with email</span>
                </div>
            </div>

            {{-- Email & Password Login Form --}}
            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                {{-- Required by Laravel's VerifyCsrfToken middleware on every state-changing POST --}}
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                        Email address
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        placeholder="you@example.com"
                    >
                    {{-- `@error('field')` renders only when validation fails for this field --}}
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="password" class="block text-sm font-medium text-slate-700">
                            Password
                        </label>
                        <a href="{{ route('password.request') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                            Forgot password?
                        </a>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        placeholder="••••••••"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between">
                    <label for="remember" class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                        <input
                            id="remember"
                            name="remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        >
                        <span>Remember me</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-xs transition-colors cursor-pointer"
                >
                    Sign In
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Don't have an account?
                <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">
                    Create one
                </a>
            </p>
        </div>
    </div>
@endsection
