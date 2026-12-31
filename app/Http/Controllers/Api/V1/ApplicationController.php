<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApplyOpportunityRequest;
use App\Http\Requests\Api\V1\UpdateApplicationStatusRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Opportunity;
use App\Notifications\ApplicationStatusChangedNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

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

    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application): ApplicationResource
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $application->loadMissing(['opportunity.company', 'candidate']);
        Gate::authorize('update', $application);

        $validated = $request->validated();
        $fromStatus = $application->status->value;
        $toStatus = ApplicationStatus::from((string) $validated['status']);

        DB::transaction(function () use ($application, $user, $fromStatus, $toStatus, $validated): void {
            $application->update([
                'status' => $toStatus,
            ]);

            ApplicationStatusHistory::query()->create([
                'application_id' => $application->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus->value,
                'changed_by' => $user->id,
                'note' => $validated['note'] ?? null,
                'created_at' => now(),
            ]);

            $this->activityLogger->log(
                $user,
                'application.status_changed',
                $application,
                [
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus->value,
                    'note' => $validated['note'] ?? null,
                    'moderated_by_admin' => $user->isAdmin(),
                ],
            );

            $application->candidate?->notify(
                (new ApplicationStatusChangedNotification(
                    $application,
                    $fromStatus,
                    $toStatus->value,
                    $validated['note'] ?? null,
                ))->afterCommit(),
            );
        });

        $application->refresh()->load([
            'opportunity.company:id,owner_id,name,slug,industry,website,location,description,is_verified',
            'candidate:id,name,email,role,created_at',
        ]);

        return new ApplicationResource($application);
    }
}
