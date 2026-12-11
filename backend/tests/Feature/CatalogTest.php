<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class CatalogTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function owners_manage_services(): void
    {
        ['owner' => $owner] = $this->createBusiness();

        $id = $this->actingAs($owner)
            ->postJson('/api/services', ['name' => 'Escova', 'duration_minutes' => 40, 'price_cents' => 7000])
            ->assertCreated()
            ->assertJsonPath('data.is_active', true)
            ->json('data.id');

        $this->actingAs($owner)
            ->putJson("/api/services/{$id}", ['name' => 'Escova modelada', 'duration_minutes' => 45, 'price_cents' => 8000])
            ->assertOk()
            ->assertJsonPath('data.price_cents', 8000);

        $this->actingAs($owner)->deleteJson("/api/services/{$id}")->assertNoContent();
        $this->actingAs($owner)->getJson('/api/services')->assertJsonCount(1, 'data');
    }

    #[Test]
    public function staff_can_read_but_not_change_the_catalog(): void
    {
        ['tenant' => $tenant, 'service' => $service] = $this->createBusiness();
        $staff = User::factory()->for($tenant)->staff()->create();

        $this->actingAs($staff)->getJson('/api/services')->assertOk();
        $this->actingAs($staff)->postJson('/api/services', ['name' => 'X', 'duration_minutes' => 30, 'price_cents' => 1000])->assertForbidden();
        $this->actingAs($staff)->deleteJson("/api/services/{$service->id}")->assertForbidden();
    }

    #[Test]
    public function service_names_are_unique_per_tenant_only(): void
    {
        $mine = $this->createBusiness();
        $theirs = $this->createBusiness();

        $this->actingAs($mine['owner'])
            ->postJson('/api/services', ['name' => $theirs['service']->name, 'duration_minutes' => 30, 'price_cents' => 1000])
            ->assertCreated();

        $this->actingAs($mine['owner'])
            ->postJson('/api/services', ['name' => $mine['service']->name, 'duration_minutes' => 30, 'price_cents' => 1000])
            ->assertJsonValidationErrors('name');
    }

    #[Test]
    public function professionals_are_saved_with_services_and_availability(): void
    {
        ['owner' => $owner, 'service' => $service] = $this->createBusiness();

        $this->actingAs($owner)
            ->postJson('/api/professionals', [
                'name' => 'Ana',
                'service_ids' => [$service->id],
                'availability' => [
                    ['weekday' => 2, 'starts_at' => '13:00', 'ends_at' => '18:00'],
                    ['weekday' => 2, 'starts_at' => '08:00', 'ends_at' => '12:00'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.service_ids', [$service->id])
            ->assertJsonPath('data.availability.0.starts_at', '08:00')
            ->assertJsonPath('data.availability.1.ends_at', '18:00');
    }

    #[Test]
    public function overlapping_or_inverted_availability_is_rejected(): void
    {
        ['owner' => $owner] = $this->createBusiness();

        $this->actingAs($owner)
            ->postJson('/api/professionals', [
                'name' => 'Ana',
                'service_ids' => [],
                'availability' => [
                    ['weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '12:00'],
                    ['weekday' => 1, 'starts_at' => '11:00', 'ends_at' => '15:00'],
                ],
            ])
            ->assertJsonValidationErrors('availability');

        $this->actingAs($owner)
            ->postJson('/api/professionals', [
                'name' => 'Ana',
                'service_ids' => [],
                'availability' => [['weekday' => 1, 'starts_at' => '12:00', 'ends_at' => '08:00']],
            ])
            ->assertJsonValidationErrors('availability.0.ends_at');
    }
}
