<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfessionalRequest;
use App\Http\Resources\ProfessionalResource;
use App\Models\Professional;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ProfessionalController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ProfessionalResource::collection(
            Professional::query()->with(['services:id', 'availabilityRules'])->orderBy('name')->get(),
        );
    }

    public function store(ProfessionalRequest $request): JsonResponse
    {
        $professional = $this->save(new Professional, $request);

        return ProfessionalResource::make($professional)->response()->setStatusCode(201);
    }

    public function update(ProfessionalRequest $request, Professional $professional): ProfessionalResource
    {
        return ProfessionalResource::make($this->save($professional, $request));
    }

    public function destroy(Professional $professional): Response
    {
        Gate::authorize('manage-catalog');

        if ($professional->bookings()->exists()) {
            $professional->update(['is_active' => false]);
        } else {
            $professional->delete();
        }

        return response()->noContent();
    }

    private function save(Professional $professional, ProfessionalRequest $request): Professional
    {
        return DB::transaction(function () use ($professional, $request): Professional {
            $professional->fill($request->safe()->only(['name', 'is_active']))->save();
            $professional->services()->sync($request->validated('service_ids'));
            $professional->availabilityRules()->delete();
            $professional->availabilityRules()->createMany($request->validated('availability'));

            return $professional->load(['services:id', 'availabilityRules']);
        });
    }
}
