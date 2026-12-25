<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CandidateProfile\UpsertCandidateProfileRequest;
use App\Http\Resources\CandidateProfileResource;
use App\Services\CandidateProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CandidateProfileController extends Controller
{
    public function __construct(
        private readonly CandidateProfileService $profileService,
    ) {}

    public function show(Request $request): CandidateProfileResource|JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isCandidate(), 403);

        $profile = $user->candidateProfile()->with('skills')->first();

        if (! $profile) {
            return response()->json([
                'message' => 'Candidate profile not found.',
            ], 404);
        }

        return new CandidateProfileResource($profile);
    }

    public function upsert(UpsertCandidateProfileRequest $request): CandidateProfileResource
    {
        $user = $request->user();
        abort_unless($user && $user->isCandidate(), 403);

        $profile = $this->profileService->upsert(
            $user,
            $request->validated(),
        );

        return new CandidateProfileResource($profile);
    }
}
