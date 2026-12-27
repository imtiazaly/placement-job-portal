<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApplyOpportunityRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\Opportunity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ApplicationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        abort_unless($user !== null, 401);
        Gate::authorize('viewAny', Application::class);

        $perPage = min(max($request->integer('per_page', 20), 1), 50);

        $query = Application::query()
            ->with([
                'opportunity.company:id,owner_id,name,slug,industry,website,location,description,is_verified',
                'candidate:id,name,email,role,created_at',
            ])
            ->latest();

        if ($user->isCandidate()) {
            $query->where('candidate_id', $user->id);
        } elseif ($user->isEmployer()) {
            $query->whereHas('opportunity.company', fn ($q) => $q->where('owner_id', $user->id));
        }

        return ApplicationResource::collection($query->paginate($perPage));
    }

    public function apply(ApplyOpportunityRequest $request, Opportunity $opportunity): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);
        Gate::authorize('create', Application::class);

        $alreadyApplied = Application::query()
            ->where('opportunity_id', $opportunity->id)
            ->where('candidate_id', $user->id)
            ->exists();

        if ($alreadyApplied) {
            return response()->json([
                'message' => 'You have already applied to this opportunity.',
            ], 409);
        }

        $validated = $request->validated();

        $application = Application::query()->create([
            'opportunity_id' => $opportunity->id,
            'candidate_id' => $user->id,
            'status' => ApplicationStatus::Applied,
            'cover_note' => $validated['cover_note'] ?? null,
            'resume_snapshot_url' => $validated['resume_snapshot_url']
              ?? $user->candidateProfile?->resume_url,
        ]);

        $application->load([
            'opportunity.company:id,owner_id,name,slug,industry,website,location,description,is_verified',
            'candidate:id,name,email,role,created_at',
        ]);

        return (new ApplicationResource($application))
            ->response()
            ->setStatusCode(201);
    }
}
