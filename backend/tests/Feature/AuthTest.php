<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Referer', 'http://localhost');
    }

    #[Test]
    public function registering_creates_a_tenant_with_an_owner_and_starts_a_session(): void
    {
        $this->postJson('/api/auth/register', [
            'business_name' => 'Barbearia Central',
            'slug' => 'barbearia-central',
            'city' => 'Fortaleza',
            'pix_key' => 'pix@central.example',
            'name' => 'João Souza',
            'email' => 'Joao@Central.example',
            'password' => 'supersecret123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'owner')
            ->assertJsonPath('data.email', 'joao@central.example')
            ->assertJsonPath('data.tenant.slug', 'barbearia-central')
            ->assertJsonMissingPath('data.tenant.pix_key');

        $this->assertAuthenticated();
        $this->assertSame(Role::Owner, User::query()->sole()->role);
        $this->assertSame('barbearia-central', Tenant::query()->sole()->slug);
    }

    #[Test]
    public function slugs_must_be_unique_and_url_safe(): void
    {
        Tenant::factory()->create(['slug' => 'taken']);

        $this->postJson('/api/auth/register', ['slug' => 'taken'])->assertJsonValidationErrors('slug');
        $this->postJson('/api/auth/register', ['slug' => 'Not Valid!'])->assertJsonValidationErrors('slug');
    }

    #[Test]
    public function login_rejects_invalid_credentials(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function login_returns_the_user_with_its_tenant(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->postJson('/api/auth/login', ['email' => 'OWNER@example.com', 'password' => 'password123'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.tenant.slug', $user->tenant->slug);
    }

    #[Test]
    public function protected_routes_require_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/dashboard')->assertUnauthorized();
    }
}
