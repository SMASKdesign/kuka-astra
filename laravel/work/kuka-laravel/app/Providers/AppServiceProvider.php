<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        // 公開APIはIP単位で絞る。閲覧系は緩め、投稿系は厳しめ。
        RateLimiter::for('public-read', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('public-inquiries', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasPermission($ability) ? true : null;
        });

        Event::listen(Login::class, function (Login $event): void {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            app(AuditLogger::class)->record('auth.login', $event->user, $event->user);
        });

        Event::listen(Logout::class, function (Logout $event): void {
            app(AuditLogger::class)->record('auth.logout', $event->user, $event->user);
        });

    }
}
