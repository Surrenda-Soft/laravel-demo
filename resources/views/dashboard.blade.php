{{--
  Authenticated Dashboard (resources/views/dashboard.blade.php)

  Controller: `DashboardController@index` (protected by `auth` middleware) passes:
  - `$user`: the currently signed-in `App\Models\User` instance
  - `$providers`: provider metadata keyed by 'email', 'google', 'apple', 'facebook'
  - `$connectedProviders`: array of provider keys linked to `$user` (e.g. ['google'])

  Note: HTML forms only support GET and POST natively. To send a DELETE request
  to `route('auth.social.unlink', $key)`, Blade uses `@method('DELETE')` which adds
  a hidden `_method=DELETE` input that Laravel's router automatically understands.
--}}
@extends('layouts.app')

@section('title', 'Dashboard — Laravel Multi-Auth Demo')

@section('content')
    <div class="space-y-6">
        {{-- Page Header --}}
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">Your Account Dashboard</h1>
            <p class="text-sm text-slate-600 mt-1">
                Manage your profile and linked social authentication providers.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Left Column: User Profile Card --}}
            <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500 mb-4">
                    User Profile
                </h2>

                @php
                    // Build a 1-2 character initials fallback when no avatar URL is stored
                    $initials = collect(explode(' ', trim($user->name ?? 'U')))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp

                <div class="flex items-center gap-4 mb-5">
                    @if (!empty($user->avatar))
                        <img
                            src="{{ $user->avatar }}"
                            alt="{{ $user->name }} avatar"
                            class="h-14 w-14 rounded-full object-cover border border-slate-200 shrink-0"
                        >
                    @else
                        <div class="h-14 w-14 rounded-full bg-indigo-100 text-indigo-700 font-bold text-lg flex items-center justify-center border border-indigo-200 shrink-0">
                            {{ $initials ?: 'U' }}
                        </div>
                    @endif

                    <div class="min-w-0">
                        <p class="font-semibold text-slate-900 truncate">{{ $user->name }}</p>
                        <p class="text-sm text-slate-600 truncate">{{ $user->email }}</p>
                    </div>
                </div>

                <dl class="space-y-3 border-t border-slate-100 pt-4 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Local Password</dt>
                        <dd>
                            @if ($user->hasPassword())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Set
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                    Social-Only (No Password)
                                </span>
                            @endif
                        </dd>
                    </div>

                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">User ID</dt>
                        <dd class="font-mono text-xs text-slate-700">#{{ $user->id }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Right Column (2 cols wide on desktop): Connected Social Providers --}}
            <section class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">
                            Connected Providers
                        </h2>
                        <p class="text-sm text-slate-600 mt-1">
                            Link multiple OAuth providers to sign in to this same account from anywhere.
                        </p>
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach (['google', 'apple', 'facebook'] as $key)
                        @php
                            $provider = $providers[$key] ?? ['label' => ucfirst($key), 'status_label' => 'Configured'];
                            $isConnected = in_array($key, $connectedProviders ?? [], true);
                        @endphp

                        <div class="py-4 first:pt-2 last:pb-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <span class="font-semibold text-slate-900">{{ $provider['label'] }}</span>

                                    @if ($isConnected)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Connected
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                            Not linked
                                        </span>
                                    @endif
                                </div>

                                <p class="text-xs text-slate-500 mt-1">
                                    Provider status: {{ $provider['status_label'] ?? 'Unknown' }}
                                </p>
                            </div>

                            <div>
                                @if ($isConnected)
                                    {{--
                                      Unlink uses a DELETE form with `@csrf` and `@method('DELETE')`.
                                      `SocialAuthController@unlink` blocks unlinking if the user has no
                                      local password and only 1 social account left (preventing lockout).
                                    --}}
                                    <form method="POST" action="{{ route('auth.social.unlink', $key) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="px-3.5 py-2 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 transition-colors cursor-pointer"
                                        >
                                            Unlink
                                        </button>
                                    </form>
                                @else
                                    <a
                                        href="{{ route('auth.social.redirect', $key) }}"
                                        class="inline-flex items-center px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition-colors"
                                    >
                                        Link Account
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Educational Card: How This Session Works --}}
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
            <h2 class="text-base font-semibold text-slate-900 mb-2">How This Session Works</h2>
            <p class="text-sm text-slate-600 leading-relaxed mb-3">
                Your browser holds an encrypted Laravel session cookie (<code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">{{ config('session.cookie') }}</code>)
                mapped to your <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">users</code> record in SQLite.
                Whether you signed in with Email, Google, Apple, or Facebook, Laravel's <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">auth</code>
                middleware resolves the exact same <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">Auth::user()</code> object.
            </p>
            <p class="text-xs text-slate-500">
                Lockout protection: if you have no local password set and only one social provider connected, unlinking that last provider is blocked so you can never lock yourself out.
            </p>
        </section>
    </div>
@endsection
