<?php

namespace App\Http\Controllers;

use App\Http\Requests\CandidateProfile\UpsertCandidateProfileRequest;
use App\Services\CandidateProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CandidateProfileController extends Controller
{
    public function __construct(
        private readonly CandidateProfileService $profileService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isCandidate(), 403);

        $profile = $user->candidateProfile()->with('skills')->first();

        return response()->json([
            'profile' => $profile,
        ]);
    }

    public function upsert(UpsertCandidateProfileRequest $request): JsonResponse
    {
        $profile = $this->profileService->upsert(
            $request->user(),
            $request->validated(),
        );

        return response()->json([
            'profile' => $profile,
        ]);
    }
}
