<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class ResolveTenantFromSlug
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Tenant::query()->where('slug', (string) $request->route('tenantSlug'))->firstOrFail();

        $this->context->set($tenant);
        $request->route()?->forgetParameter('tenantSlug');

        return $next($request);
    }
}
