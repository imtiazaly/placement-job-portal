<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Opportunity\StoreOpportunityRequest;
use App\Http\Requests\Opportunity\UpdateOpportunityRequest;
use App\Http\Resources\OpportunityResource;
use App\Models\Company;
use App\Models\Opportunity;
use App\Services\OpportunityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OpportunityController extends Controller
{
    public function __construct(
        private readonly OpportunityService $opportunityService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 20), 1), 50);

        $search = trim($request->string('search')->toString());
        $city = trim($request->string('city')->toString());
        $type = trim($request->string('type')->toString());
        $workMode = trim($request->string('work_mode')->toString());

        $opportunities = Opportunity::query()
            ->active()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($city !== '', fn ($query) => $query->where('location', 'like', "%{$city}%"))
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->when($workMode !== '', fn ($query) => $query->where('work_mode', $workMode))
            ->with([
                'company:id,owner_id,name,slug,industry,website,location,description,is_verified',
                'skills:id,name,slug',
            ])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return OpportunityResource::collection($opportunities);
    }

    public function store(StoreOpportunityRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $company = Company::query()->findOrFail((int) $validated['company_id']);

        Gate::authorize('update', $company);

        $opportunity = $this->opportunityService->create($company, $validated);

        return (new OpportunityResource($opportunity))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Opportunity $opportunity): OpportunityResource
    {
        $opportunity->loadMissing([
            'company:id,owner_id,name,slug,industry,website,location,description,is_verified',
            'skills:id,name,slug',
        ]);

        Gate::authorize('view', $opportunity);

        return new OpportunityResource($opportunity);
    }

    public function update(UpdateOpportunityRequest $request, Opportunity $opportunity): OpportunityResource
    {
        $updated = $this->opportunityService->update(
            $opportunity,
            $request->validated(),
        );

        return new OpportunityResource($updated);
    }

    public function destroy(Opportunity $opportunity): JsonResponse
    {
        $opportunity->loadMissing('company');
        Gate::authorize('delete', $opportunity);

        $this->opportunityService->delete($opportunity);

        return response()->json(null, 204);
    }
}
