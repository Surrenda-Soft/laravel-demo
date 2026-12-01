<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // =========================================================================
        // CSRF Exemption for Apple Sign In (`form_post` cross-site POST callback)
        // =========================================================================
        // Why is this needed?
        // - Google and Facebook redirect the user's browser back to our app via a
        //   GET request (`/auth/google/callback?code=...`), which does not require a
        //   Laravel CSRF token.
        // - Apple Sign In, when requesting `name` or `email` scopes, requires
        //   `response_mode=form_post`. That means Apple's server instructs the
        //   browser to submit a cross-site POST form from `appleid.apple.com`
        //   directly to our `/auth/apple/callback` route!
        // - Because that POST originates on Apple's domain, it does NOT include
        //   our `_token` CSRF field. Without this exemption, Laravel's
        //   VerifyCsrfToken middleware would reject Apple's callback with a
        //   419 Page Expired error.
        // - Security note: Keep this exemption tightly scoped to ONLY
        //   `auth/apple/callback` (never wildcard `auth/*`), and let Socialite
        //   verify the OAuth `state` parameter and Apple's `id_token` signature.
        $middleware->validateCsrfTokens(except: [
            'auth/apple/callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
