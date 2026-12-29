<?php

namespace App\Http\Controllers;

use App\Enums\OpportunityStatus;
use App\Http\Requests\Opportunity\StoreOpportunityRequest;
use App\Http\Requests\Opportunity\UpdateOpportunityRequest;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Services\OpportunityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OpportunityController extends Controller
{
    public function __construct(
        private readonly OpportunityService $opportunityService,
    ) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $workMode = $request->string('work_mode')->trim()->toString();
        $city = $request->string('city')->trim()->toString();
        $type = $request->string('type')->trim()->toString();

        $opportunities = Opportunity::query()
            ->active()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('company', function ($companyQuery) use ($search): void {
                            $companyQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($workMode !== '' && $workMode !== 'all', fn ($query) => $query->where('work_mode', $workMode))
            ->when($city !== '' && $city !== 'all', fn ($query) => $query->where('location', 'like', "%{$city}%"))
            ->when($type !== '' && $type !== 'all', fn ($query) => $query->where('type', $type))
            ->with([
                'company:id,name,slug,location,is_verified',
                'skills:id,name,slug',
            ])
            ->latest()
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Opportunity $opportunity): array => [
                'id' => $opportunity->id,
                'title' => $opportunity->title,
                'slug' => $opportunity->slug,
                'type' => $opportunity->type,
                'work_mode' => $opportunity->work_mode,
                'location' => $opportunity->location,
                'salary_min' => $opportunity->salary_min,
                'salary_max' => $opportunity->salary_max,
                'status' => $opportunity->status->value,
                'deadline_at' => $opportunity->deadline_at?->toDateString(),
                'company' => [
                    'id' => $opportunity->company->id,
                    'name' => $opportunity->company->name,
                    'location' => $opportunity->company->location,
                    'is_verified' => (bool) $opportunity->company->is_verified,
                ],
                'skills' => $opportunity->skills
                    ->map(fn ($skill): array => [
                        'id' => $skill->id,
                        'name' => $skill->name,
                    ])
                    ->values()
                    ->all(),
            ]);

        $cities = Opportunity::query()
            ->active()
            ->whereNotNull('location')
            ->where('location', '!=', '')
            ->distinct()
            ->orderBy('location')
            ->pluck('location')
            ->values()
            ->all();

        return Inertia::render('opportunities/Index', [
            'opportunities' => $opportunities,
            'filters' => [
                'search' => $search,
                'work_mode' => $workMode !== '' ? $workMode : 'all',
                'city' => $city !== '' ? $city : 'all',
                'type' => $type !== '' ? $type : 'all',
            ],
            'cities' => $cities,
        ]);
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

    public function show(Request $request, Opportunity $opportunity): Response
    {
        $opportunity->loadMissing([
            'company:id,owner_id,name,slug,industry,website,location,description,is_verified',
            'skills:id,name,slug',
        ]);
        Gate::authorize('view', $opportunity);

        $user = $request->user();
        $isExpired = $opportunity->deadline_at !== null
            && $opportunity->deadline_at->lt(now()->startOfDay());

        $existingApplication = null;
        if ($user !== null && $user->isCandidate()) {
            $existingApplication = Application::query()
                ->where('opportunity_id', $opportunity->id)
                ->where('candidate_id', $user->id)
                ->first(['id', 'status']);
        }

        $hasApplied = $existingApplication !== null;
        $isClosed = $opportunity->status !== OpportunityStatus::Published || $isExpired;

        return Inertia::render('opportunities/Show', [
            'opportunity' => [
                'id' => $opportunity->id,
                'title' => $opportunity->title,
                'slug' => $opportunity->slug,
                'description' => $opportunity->description,
                'type' => $opportunity->type,
                'work_mode' => $opportunity->work_mode,
                'location' => $opportunity->location,
                'salary_min' => $opportunity->salary_min,
                'salary_max' => $opportunity->salary_max,
                'status' => $opportunity->status->value,
                'deadline_at' => $opportunity->deadline_at?->toDateString(),
                'company' => [
                    'id' => $opportunity->company->id,
                    'name' => $opportunity->company->name,
                    'industry' => $opportunity->company->industry,
                    'website' => $opportunity->company->website,
                    'location' => $opportunity->company->location,
                    'description' => $opportunity->company->description,
                    'is_verified' => (bool) $opportunity->company->is_verified,
                ],
                'skills' => $opportunity->skills
                    ->map(fn ($skill): array => [
                        'id' => $skill->id,
                        'name' => $skill->name,
                        'is_required' => (bool) ($skill->pivot->is_required ?? true),
                    ])
                    ->values()
                    ->all(),
            ],
            'applicationState' => [
                'hasApplied' => $hasApplied,
                'appliedStatus' => $existingApplication?->status->value,
                'isClosed' => $isClosed,
                'isExpired' => $isExpired,
                'canApply' => $user !== null && $user->isCandidate() && ! $hasApplied && ! $isClosed,
                'existingResumeUrl' => $user !== null && $user->isCandidate()
                    ? $user->candidateProfile?->resume_url
                    : null,
            ],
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
