<?php

namespace Tests;

use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function withinTenant(Tenant $tenant): void
    {
        $this->app->make(TenantContext::class)->set($tenant);
    }

    /** @return array{tenant: Tenant, owner: User, service: Service, professional: Professional} */
    protected function createBusiness(string $timezone = 'America/Sao_Paulo'): array
    {
        $tenant = Tenant::factory()->create(['timezone' => $timezone]);
        $owner = User::factory()->for($tenant)->create();

        $this->withinTenant($tenant);

        $service = Service::factory()->create(['duration_minutes' => 60, 'price_cents' => 15000]);
        $professional = Professional::factory()->create();
        $professional->services()->attach($service);

        foreach (range(1, 6) as $weekday) {
            $professional->availabilityRules()->create(['weekday' => $weekday, 'starts_at' => '09:00', 'ends_at' => '18:00']);
        }

        $this->app->make(TenantContext::class)->clear();

        return compact('tenant', 'owner', 'service', 'professional');
    }
}
