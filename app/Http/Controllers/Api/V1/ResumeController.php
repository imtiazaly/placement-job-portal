<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UploadResumeRequest;
use App\Models\CandidateProfile;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumeController extends Controller
{
    public function upload(UploadResumeRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $file = $request->file('resume');
        $detectedExtension = strtolower((string) ($file->extension() ?: $file->guessExtension() ?: 'pdf'));
        $extension = in_array($detectedExtension, ['pdf', 'docx'], true) ? $detectedExtension : 'pdf';

        $filename = Str::uuid()->toString() . '.' . $extension;
        $path = $file->storeAs("resumes/{$user->id}", $filename, 'local');

        $profile = CandidateProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
        );

        $oldPath = $profile->resume_path;

        $profile->update([
            'resume_path' => $path,
            'resume_original_name' => basename($file->getClientOriginalName()),
        ]);

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        return response()->json([
            'message' => 'Resume uploaded successfully.',
            'has_resume' => true,
            'original_name' => $profile->resume_original_name,
        ], 201);
    }

    public function download(Request $request, CandidateProfile $candidateProfile): StreamedResponse
    {
        Gate::authorize('downloadResume', $candidateProfile);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        abort_if(
            ! is_string($candidateProfile->resume_path)
                || $candidateProfile->resume_path === ''
                || ! $disk->exists($candidateProfile->resume_path),
            404,
            'Resume not found.',
        );

        $downloadName = is_string($candidateProfile->resume_original_name) && $candidateProfile->resume_original_name !== ''
            ? basename($candidateProfile->resume_original_name)
            : 'resume.' . pathinfo($candidateProfile->resume_path, PATHINFO_EXTENSION);

        return $disk->download(
            $candidateProfile->resume_path,
            $downloadName,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }
}
