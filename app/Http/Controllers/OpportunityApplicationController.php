<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Http\Requests\Opportunity\ApplyToOpportunityRequest;
use App\Models\Application;
use App\Models\Opportunity;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class OpportunityApplicationController extends Controller
{
    public function store(ApplyToOpportunityRequest $request, Opportunity $opportunity): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);
        Gate::authorize('create', Application::class);

        $isExpired = $opportunity->deadline_at !== null
          && $opportunity->deadline_at->lt(now()->startOfDay());

        if ($opportunity->status !== OpportunityStatus::Published || $isExpired) {
            return back()->with('error', 'This opportunity is no longer accepting applications.');
        }

        $alreadyApplied = Application::query()
            ->where('opportunity_id', $opportunity->id)
            ->where('candidate_id', $user->id)
            ->exists();

        if ($alreadyApplied) {
            return back()->with('error', 'You have already applied to this opportunity.');
        }

        $validated = $request->validated();
        $resumeUrl = $user->candidateProfile?->resume_url;

        if ($request->hasFile('resume')) {
            $path = $request->file('resume')->store('resumes', 'public');

            if ($path !== false) {
                /** @var FilesystemAdapter $disk */
                $disk = Storage::disk('public');
                $resumeUrl = $disk->url($path);
            }
        }

        Application::query()->create([
            'opportunity_id' => $opportunity->id,
            'candidate_id' => $user->id,
            'status' => ApplicationStatus::Applied,
            'cover_note' => (string) $validated['cover_letter'],
            'resume_snapshot_url' => $resumeUrl,
        ]);

        return redirect()
            ->route('opportunities.show', $opportunity)
            ->with('success', 'Your application has been submitted successfully.');
    }
}
