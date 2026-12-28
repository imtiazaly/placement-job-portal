<?php

namespace App\Http\Controllers;

use App\Http\Requests\Opportunity\StoreOpportunityRequest;
use App\Http\Requests\Opportunity\UpdateOpportunityRequest;
use App\Models\Company;
use App\Models\Opportunity;
use App\Services\OpportunityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class OpportunityController extends Controller
{
    public function __construct(
        private readonly OpportunityService $opportunityService,
    ) {}

    public function index(): JsonResponse
    {
        $opportunities = Opportunity::query()
            ->active()
            ->with([
                'company:id,owner_id,name,slug,is_verified',
                'skills:id,name,slug',
            ])
            ->latest()
            ->paginate(20);

        return response()->json($opportunities);
    }

    public function store(StoreOpportunityRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $company = Company::query()->findOrFail((int) $validated['company_id']);

        Gate::authorize('update', $company);

        $opportunity = $this->opportunityService->create($company, $validated);

        return response()->json([
            'opportunity' => $opportunity,
        ], 201);
    }

    public function show(Opportunity $opportunity): JsonResponse
    {
        $opportunity->loadMissing([
            'company:id,owner_id,name,slug,is_verified',
            'skills:id,name,slug',
        ]);
        Gate::authorize('view', $opportunity);

        return response()->json([
            'opportunity' => $opportunity,
        ]);
    }

    public function update(UpdateOpportunityRequest $request, Opportunity $opportunity): JsonResponse
    {
        $updated = $this->opportunityService->update(
            $opportunity,
            $request->validated(),
        );

        return response()->json([
            'opportunity' => $updated,
        ]);
    }

    public function destroy(Opportunity $opportunity): JsonResponse
    {
        $opportunity->loadMissing('company');
        Gate::authorize('delete', $opportunity);

        $this->opportunityService->delete($opportunity);

        return response()->json(null, 204);
    }
}
