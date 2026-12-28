<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isCandidate()) {
            return Inertia::render('Dashboard', [
                'role' => 'candidate',
                'candidateStats' => $this->candidateStats($user),
            ]);
        }

        return Inertia::render('Dashboard', [
            'role' => $user->role,
            'employerStats' => $this->employerStats($user),
        ]);
    }

    /**
     * @return array{
     *     profileCompleteness: array{percentage: int, completed: int, total: int, missingFields: list<string>},
     *     statusCounts: array<string, int>,
     *     totalApplications: int,
     *     activeApplications: int,
     *     activeOpportunitiesCount: int,
     *     recentTimeline: list<array{id: int, application_id: int, opportunity_title: string, company_name: string, from_status: string|null, to_status: string, note: string|null, created_at: string|null}>
     * }
     */
    private function candidateStats(User $user): array
    {
        $profile = CandidateProfile::query()
            ->where('user_id', $user->id)
            ->withCount('skills')
            ->first();

        $profileCompleteness = $this->calculateProfileCompleteness($profile);

        /** @var array<string, int> $rawCounts */
        $rawCounts = Application::query()
            ->where('candidate_id', $user->id)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $statusCounts = [];
        foreach (ApplicationStatus::cases() as $case) {
            $statusCounts[$case->value] = $rawCounts[$case->value] ?? 0;
        }

        $totalApplications = array_sum($statusCounts);
        $activeApplications = $statusCounts[ApplicationStatus::Applied->value]
          + $statusCounts[ApplicationStatus::Shortlisted->value]
          + $statusCounts[ApplicationStatus::Interview->value]
          + $statusCounts[ApplicationStatus::Offered->value];

        $histories = ApplicationStatusHistory::query()
            ->whereHas('application', fn ($query) => $query->where('candidate_id', $user->id))
            ->with(['application.opportunity.company'])
            ->latest('created_at')
            ->limit(6)
            ->get();

        $recentTimeline = [];
        foreach ($histories as $history) {
            $recentTimeline[] = [
                'id' => $history->id,
                'application_id' => $history->application_id,
                'opportunity_title' => $history->application->opportunity->title ?? 'Untitled Opportunity',
                'company_name' => $history->application->opportunity->company->name ?? 'Unknown Company',
                'from_status' => $history->from_status,
                'to_status' => $history->to_status,
                'note' => $history->note,
                'created_at' => $history->created_at?->toIso8601String(),
            ];
        }

        return [
            'profileCompleteness' => $profileCompleteness,
            'statusCounts' => $statusCounts,
            'totalApplications' => $totalApplications,
            'activeApplications' => $activeApplications,
            'activeOpportunitiesCount' => Opportunity::query()->active()->count(),
            'recentTimeline' => $recentTimeline,
        ];
    }

    /**
     * @return array{percentage: int, completed: int, total: int, missingFields: list<string>}
     */
    private function calculateProfileCompleteness(?CandidateProfile $profile): array
    {
        $checks = [
            'Headline' => $profile !== null && filled($profile->headline),
            'Bio' => $profile !== null && filled($profile->bio),
            'Location' => $profile !== null && filled($profile->location),
            'Resume URL' => $profile !== null && filled($profile->resume_url),
            'Education' => $profile !== null && ! empty($profile->education),
            'Experience' => $profile !== null && ! empty($profile->experience),
            'Skills' => $profile !== null && (int) ($profile->skills_count ?? 0) > 0,
        ];

        $completed = count(array_filter($checks));
        $total = count($checks);
        $missingFields = array_keys(array_filter($checks, fn (bool $done): bool => ! $done));

        return [
            'percentage' => (int) round(($completed / $total) * 100),
            'completed' => $completed,
            'total' => $total,
            'missingFields' => $missingFields,
        ];
    }

    /**
     * @return array{
     *     jobs: array{total: int, published: int, pending: int, closed: int},
     *     applicants: array{total: int, applied: int, shortlisted: int, interview: int, offered: int, rejected: int, withdrawn: int},
     *     companiesCount: int,
     *     recentOpportunities: list<array{id: int, title: string, company_name: string, status: string, applications_count: int, deadline_at: string|null}>
     * }
     */
    private function employerStats(User $user): array
    {
        $isAdmin = $user->isAdmin();

        $opportunityBase = Opportunity::query()
            ->when(! $isAdmin, function ($query) use ($user): void {
                $query->whereHas('company', fn ($companyQuery) => $companyQuery->where('owner_id', $user->id));
            });

        /** @var array<string, int> $rawJobCounts */
        $rawJobCounts = (clone $opportunityBase)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $published = $rawJobCounts[OpportunityStatus::Published->value] ?? 0;
        $draft = $rawJobCounts[OpportunityStatus::Draft->value] ?? 0;
        $paused = $rawJobCounts[OpportunityStatus::Paused->value] ?? 0;
        $closed = $rawJobCounts[OpportunityStatus::Closed->value] ?? 0;

        /** @var array<string, int> $rawApplicantCounts */
        $rawApplicantCounts = Application::query()
            ->when(! $isAdmin, function ($query) use ($user): void {
                $query->whereHas('opportunity.company', fn ($companyQuery) => $companyQuery->where('owner_id', $user->id));
            })
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $applied = $rawApplicantCounts[ApplicationStatus::Applied->value] ?? 0;
        $shortlisted = $rawApplicantCounts[ApplicationStatus::Shortlisted->value] ?? 0;
        $interview = $rawApplicantCounts[ApplicationStatus::Interview->value] ?? 0;
        $offered = $rawApplicantCounts[ApplicationStatus::Offered->value] ?? 0;
        $rejected = $rawApplicantCounts[ApplicationStatus::Rejected->value] ?? 0;
        $withdrawn = $rawApplicantCounts[ApplicationStatus::Withdrawn->value] ?? 0;

        $companiesCount = Company::query()
            ->when(! $isAdmin, fn ($query) => $query->where('owner_id', $user->id))
            ->count();

        $opportunities = (clone $opportunityBase)
            ->with('company:id,name')
            ->withCount('applications')
            ->latest()
            ->limit(5)
            ->get();

        $recentOpportunities = [];
        foreach ($opportunities as $opportunity) {
            $recentOpportunities[] = [
                'id' => $opportunity->id,
                'title' => $opportunity->title,
                'company_name' => $opportunity->company->name ?? 'Unknown Company',
                'status' => $opportunity->status->value,
                'applications_count' => (int) ($opportunity->applications_count ?? 0),
                'deadline_at' => $opportunity->deadline_at?->toDateString(),
            ];
        }

        return [
            'jobs' => [
                'total' => $published + $draft + $paused + $closed,
                'published' => $published,
                'pending' => $draft + $paused,
                'closed' => $closed,
            ],
            'applicants' => [
                'total' => $applied + $shortlisted + $interview + $offered + $rejected + $withdrawn,
                'applied' => $applied,
                'shortlisted' => $shortlisted,
                'interview' => $interview,
                'offered' => $offered,
                'rejected' => $rejected,
                'withdrawn' => $withdrawn,
            ],
            'companiesCount' => $companiesCount,
            'recentOpportunities' => $recentOpportunities,
        ];
    }
}
