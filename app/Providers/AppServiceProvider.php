<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Apple\AppleExtendSocialite;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Laravel Socialite ships with built-in drivers for Google and Facebook,
        // but NOT Apple. The `socialiteproviders/apple` package hooks into
        // Socialite via the `SocialiteWasCalled` event so `Socialite::driver('apple')`
        // resolves to Apple's Sign in with Apple driver.
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('apple', AppleExtendSocialite::class);
        });
    }
}
