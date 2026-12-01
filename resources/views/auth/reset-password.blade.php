{{--
  Reset Password Page (resources/views/auth/reset-password.blade.php)

  Laravel's password reset link passes a one-time `$token` in the URL and
  `?email=...` in the query string. This form posts `token`, `email`, `password`,
  and `password_confirmation` to `route('password.update')`.
--}}
@extends('layouts.app')

@section('title', 'Choose New Password — Laravel Multi-Auth Demo')

@section('content')
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8">
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-slate-900">Choose a new password</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Enter your email and a new password to complete the reset.
                </p>
            </div>

            <div class="mb-5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800 leading-relaxed">
                <strong>Local Demo Note:</strong> Reset emails are logged to
                <code class="font-mono bg-sky-100 px-1 py-0.5 rounded">storage/logs/laravel.log</code>
                locally.
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf

                {{-- Hidden reset token validated by Laravel's PasswordBroker --}}
                <input type="hidden" name="token" value="{{ $token ?? request()->route('token') }}">

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                        Email address
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $email ?? request()->query('email')) }}"
                        required
                        autocomplete="email"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
                        New password
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autofocus
                        autocomplete="new-password"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        placeholder="Minimum 8 characters"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                        Confirm new password
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        placeholder="Repeat your new password"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-xs transition-colors cursor-pointer"
                >
                    Update Password
                </button>
            </form>
        </div>
    </div>
@endsection
