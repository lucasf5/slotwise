<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\SlotsRequest;
use App\Http\Resources\ProfessionalResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\TenantResource;
use App\Models\Professional;
use App\Models\Service;
use App\Scheduling\SlotFinder;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

final class StorefrontController extends Controller
{
    public function show(TenantContext $context): JsonResponse
    {
        return response()->json([
            'data' => [
                'tenant' => TenantResource::make($context->tenant()),
                'services' => ServiceResource::collection(
                    Service::query()->where('is_active', true)
                        ->with(['professionals' => fn ($query) => $query->where('is_active', true)->select('professionals.id')])
                        ->orderBy('name')->get(),
                ),
                'professionals' => ProfessionalResource::collection(
                    Professional::query()->where('is_active', true)->orderBy('name')->get(),
                ),
            ],
        ]);
    }

    public function slots(SlotsRequest $request, TenantContext $context, SlotFinder $finder): JsonResponse
    {
        $service = Service::query()->findOrFail($request->integer('service_id'));
        $professional = Professional::query()->findOrFail($request->integer('professional_id'));

        abort_unless($professional->services()->whereKey($service->id)->exists(), 422, 'The professional does not offer this service.');

        $slots = $finder->forDay($professional, $service, CarbonImmutable::parse($request->string('date')), $context->tenant()->timezone);

        return response()->json([
            'data' => $slots->map(fn (CarbonImmutable $start): string => $start->toIso8601String()),
        ]);
    }
}
