<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(TenantContext $context): void
    {
        if (Tenant::query()->where('slug', 'studio-aurora')->exists()) {
            return;
        }

        $tenant = Tenant::query()->create([
            'name' => 'Studio Aurora',
            'slug' => 'studio-aurora',
            'timezone' => 'America/Fortaleza',
            'city' => 'Fortaleza',
            'pix_key' => 'financeiro@studioaurora.example',
        ]);

        $context->set($tenant);

        $tenant->users()->create([
            'name' => 'Marina Costa',
            'email' => 'owner@slotwise.test',
            'password' => 'slotwise-demo-2026',
            'role' => Role::Owner,
        ]);

        $tenant->users()->create([
            'name' => 'Rafael Lima',
            'email' => 'staff@slotwise.test',
            'password' => 'slotwise-demo-2026',
            'role' => Role::Staff,
        ]);

        $services = collect([
            ['name' => 'Corte feminino', 'description' => 'Corte com lavagem e finalização.', 'duration_minutes' => 60, 'price_cents' => 12000],
            ['name' => 'Corte masculino', 'description' => 'Corte na tesoura ou máquina.', 'duration_minutes' => 30, 'price_cents' => 6000],
            ['name' => 'Coloração', 'description' => 'Coloração completa com tratamento.', 'duration_minutes' => 120, 'price_cents' => 28000],
            ['name' => 'Manicure', 'description' => 'Cutilagem e esmaltação.', 'duration_minutes' => 45, 'price_cents' => 5000],
        ])->map(fn (array $data): Service => Service::query()->create($data));

        $team = [
            'Ana Ribeiro' => [0, 1, 2],
            'Bruno Alves' => [0, 1],
            'Carla Mendes' => [3],
        ];

        foreach ($team as $name => $serviceIndexes) {
            $professional = Professional::query()->create(['name' => $name]);
            $professional->services()->sync($services->only($serviceIndexes)->pluck('id'));

            foreach (range(1, 6) as $weekday) {
                $professional->availabilityRules()->createMany([
                    ['weekday' => $weekday, 'starts_at' => '09:00', 'ends_at' => '12:00'],
                    ['weekday' => $weekday, 'starts_at' => '13:30', 'ends_at' => $weekday === 6 ? '16:00' : '19:00'],
                ]);
            }
        }

        $context->clear();
    }
}
