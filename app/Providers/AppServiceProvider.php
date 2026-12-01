<?php

namespace App\Providers;

use App\Models\EventLink;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        RateLimiter::for('survey-responses', function (Request $request): Limit {
            $link = $request->route('eventLink');
            $linkKey = $link instanceof EventLink ? $link->id : (string) $link;

            return Limit::perMinute(120)->by($linkKey.'|'.$request->ip());
        });
    }
}
