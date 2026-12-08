<?php

namespace App\Providers;

use App\Contracts\PushSender;
use App\Contracts\SmsSender;
use App\Filament\Components\SmartFields;
use App\Models\ActivityLog;
use App\Models\Brief;
use App\Models\LegalPage;
use App\Models\LegalPageVersion;
use App\Models\Role;
use App\Models\User;
use App\Policies\RolePolicy;
use App\Services\Push\LogPushSender;
use App\Services\Push\WebPushSender;
use App\Services\Sms\LogSmsSender;
use App\Support\UiTextLoader;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Interface texts reworded in the admin override the language files.
        $this->app->extend('translation.loader', fn (Loader $loader): Loader => new UiTextLoader($loader));

        // CDC 13: SMS adapter; only the log until a provider is chosen (Q11).
        $this->app->singleton(SmsSender::class, fn (): SmsSender => new LogSmsSender);

        // CDC 13.2: real web push once the VAPID keys are set, the log otherwise.
        $this->app->singleton(PushSender::class, function (): PushSender {
            $keys = (array) config('services.webpush');

            return filled($keys['public_key'] ?? null) && filled($keys['private_key'] ?? null)
                ? new WebPushSender((string) $keys['public_key'], (string) $keys['private_key'], (string) ($keys['subject'] ?: config('app.url')))
                : new LogPushSender;
        });
    }

    public function boot(): void
    {
        Gate::policy(Role::class, RolePolicy::class);

        // D064: example placeholders, format rules and instant checks on back-office fields.
        SmartFields::register();

        // CDC 6: every change made by the team is logged (D058).
        foreach (array_keys(ActivityLog::TRACKED) as $model) {
            foreach (['created', 'updated', 'deleted'] as $event) {
                $model::{$event}(fn (Model $record) => ActivityLog::record($record, $event));
            }
        }

        // Administrator bypasses permission checks, but never the explicit guard-rails (protected role, self delete).
        Gate::before(function (User $user, string $ability, array $arguments) {
            $target = $arguments[0] ?? null;
            // Paying, accepting or deciding on a project stage is reserved to the client who owns the document, even for the administrator.
            if (in_array($ability, ['pay', 'accept', 'decide'], true) || ($target instanceof Brief && $ability === 'update')) {
                return null;
            }
            if ($target instanceof Role && $target->isProtected() && in_array($ability, ['update', 'delete'], true)) {
                return null;
            }
            if ($target instanceof User && $ability === 'delete' && $user->is($target)) {
                return null;
            }
            // CDC 6.1: published legal versions are frozen and group legal pages are never deleted, whoever asks.
            if (($target instanceof LegalPageVersion || $target instanceof LegalPage) && in_array($ability, ['update', 'delete'], true)) {
                return null;
            }

            return $user->isAdmin() ? true : null;
        });

        // CDC 15: 10 characters minimum, breached passwords refused (network check outside tests).
        Password::defaults(function () {
            $rule = Password::min(10);

            return $this->app->runningUnitTests() ? $rule : $rule->uncompromised();
        });
    }
}
