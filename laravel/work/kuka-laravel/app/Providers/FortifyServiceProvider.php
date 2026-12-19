<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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

        Fortify::authenticateUsing(function (Request $request): ?User {
            // ログインはメールアドレスではなくログインID（username）で行う
            $username = Str::lower((string) $request->input('username'));
            $user = User::query()->whereRaw('LOWER(username) = ?', [$username])->first();

            if (! $user || ! $user->is_active || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            $username = Str::transliterate(Str::lower((string) $request->input(Fortify::username())));
            $ip = (string) $request->ip();

            // ID+IP の組だけだと、IP を変えて同じIDを狙う攻撃や、1つの IP から多くの ID を試す攻撃が止まらない。
            // ID 単位の上限は、正規の管理者が締め出されにくいよう1時間60回にしてある。
            return [
                Limit::perMinute(5)->by('pair:'.$username.'|'.$ip),
                Limit::perMinute(20)->by('ip:'.$ip),
                Limit::perHour(60)->by('user:'.$username),
            ];
        });

    }
}
