{{--
  Forgot Password Page (resources/views/auth/forgot-password.blade.php)

  Posts the user's email to `route('password.email')` with `@csrf`.
  In local Docker development, `MAIL_MAILER=log` writes the reset link directly
  into `storage/logs/laravel.log` so you can test password resets without an SMTP server.
--}}
@extends('layouts.app')

@section('title', 'Forgot Password — Laravel Multi-Auth Demo')

@section('content')
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8">
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-slate-900">Reset your password</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Enter your account email and we will send you a password reset link.
                </p>
            </div>

            {{-- Helpful local-development tip for learners --}}
            <div class="mb-5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800 leading-relaxed">
                <strong>Local Demo Note:</strong> Reset emails are logged to
                <code class="font-mono bg-sky-100 px-1 py-0.5 rounded">storage/logs/laravel.log</code>
                when running locally with <code class="font-mono bg-sky-100 px-1 py-0.5 rounded">MAIL_MAILER=log</code>.
            </div>

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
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
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-xs transition-colors cursor-pointer"
                >
                    Send Password Reset Link
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Remembered your password?
                <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">
                    Back to Sign In
                </a>
            </p>
        </div>
    </div>
@endsection
