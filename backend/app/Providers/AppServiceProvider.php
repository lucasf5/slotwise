<?php

namespace App\Providers;

use App\Messaging\LogMessagingGateway;
use App\Messaging\MessagingGateway;
use App\Models\User;
use App\Payments\FakePixGateway;
use App\Payments\PaymentGateway;
use App\Scheduling\SlotFinder;
use App\Tenancy\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);

        $this->app->singleton(PaymentGateway::class, function (): PaymentGateway {
            $config = config('slotwise.payments');

            return match ($config['driver']) {
                'fake' => new FakePixGateway(
                    webhookSecret: (string) $config['webhook_secret'],
                    expiresInMinutes: $config['expires_in_minutes'],
                ),
                default => throw new InvalidArgumentException("Unsupported payments driver [{$config['driver']}]."),
            };
        });

        $this->app->singleton(MessagingGateway::class, LogMessagingGateway::class);

        $this->app->singleton(SlotFinder::class, fn (): SlotFinder => new SlotFinder(
            stepMinutes: config('slotwise.scheduling.step_minutes'),
            minimumLeadMinutes: config('slotwise.scheduling.minimum_lead_minutes'),
        ));
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Gate::define('manage-catalog', fn (User $user): bool => $user->isOwner());

        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('public-booking', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));
    }
}
