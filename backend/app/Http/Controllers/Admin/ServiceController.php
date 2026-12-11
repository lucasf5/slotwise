<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class ServiceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ServiceResource::collection(Service::query()->with('professionals:id')->orderBy('name')->get());
    }

    public function store(ServiceRequest $request): JsonResponse
    {
        $service = Service::query()->create($request->validated());

        return ServiceResource::make($service)->response()->setStatusCode(201);
    }

    public function update(ServiceRequest $request, Service $service): ServiceResource
    {
        $service->update($request->validated());

        return ServiceResource::make($service);
    }

    public function destroy(Service $service): Response
    {
        Gate::authorize('manage-catalog');

        if ($service->bookings()->exists()) {
            $service->update(['is_active' => false]);
        } else {
            $service->delete();
        }

        return response()->noContent();
    }
}
