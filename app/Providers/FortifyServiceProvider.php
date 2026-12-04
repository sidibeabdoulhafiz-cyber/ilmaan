<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));

        // Clients sign in with their email or their +225 phone number (CDC 15).
        Fortify::authenticateUsing(function (Request $request): ?User {
            $login = trim((string) $request->input('login'));
            $column = Phone::looksLikePhone($login) ? 'phone' : 'email';
            $value = $column === 'phone' ? Phone::normalize($login) : mb_strtolower($login);

            $user = User::query()->where($column, $value)->first();

            return $user && Hash::check((string) $request->input('password'), $user->password) ? $user : null;
        });

        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(Str::lower((string) $request->input('login')).'|'.$request->ip());

            return [Limit::perMinute(5)->by($key), Limit::perMinute(20)->by($request->ip())];
        });
    }
}
