<?php

namespace App\Tenancy;

use App\Models\Tenant;
use LogicException;

final class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function clear(): void
    {
        $this->tenant = null;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function tenant(): Tenant
    {
        return $this->tenant ?? throw new LogicException('No tenant is bound to the current context.');
    }
}
