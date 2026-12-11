<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function queries_return_nothing_when_no_tenant_is_bound(): void
    {
        $this->createBusiness();

        $this->assertSame(0, Service::query()->count());
        $this->assertSame(1, Service::acrossTenants()->count());
    }

    #[Test]
    public function a_user_only_sees_their_own_catalog(): void
    {
        $mine = $this->createBusiness();
        $theirs = $this->createBusiness();

        $this->actingAs($mine['owner'])
            ->getJson('/api/services')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine['service']->id);

        $this->actingAs($mine['owner'])
            ->getJson('/api/professionals')
            ->assertJsonMissing(['id' => $theirs['professional']->id]);
    }

    #[Test]
    public function a_user_cannot_touch_another_tenants_records(): void
    {
        $mine = $this->createBusiness();
        $theirs = $this->createBusiness();

        $this->actingAs($mine['owner'])
            ->putJson("/api/services/{$theirs['service']->id}", ['name' => 'Hijacked', 'duration_minutes' => 30, 'price_cents' => 100])
            ->assertNotFound();

        $this->actingAs($mine['owner'])
            ->deleteJson("/api/professionals/{$theirs['professional']->id}")
            ->assertNotFound();

        $this->assertSame($theirs['service']->name, Service::acrossTenants()->find($theirs['service']->id)?->name);
    }

    #[Test]
    public function services_from_another_tenant_cannot_be_assigned_to_a_professional(): void
    {
        $mine = $this->createBusiness();
        $theirs = $this->createBusiness();

        $this->actingAs($mine['owner'])
            ->postJson('/api/professionals', [
                'name' => 'Intruder',
                'service_ids' => [$theirs['service']->id],
                'availability' => [],
            ])
            ->assertJsonValidationErrors('service_ids.0');
    }

    #[Test]
    public function records_cannot_be_created_without_a_tenant(): void
    {
        $this->app->make(TenantContext::class)->clear();

        $this->expectException(QueryException::class);

        Service::factory()->create();
    }
}
