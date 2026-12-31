<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CandidateProfileResource;
use App\Models\CandidateProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CandidateSearchController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 20), 1), 50);

        $city = trim($request->string('city')->toString());
        $keyword = trim($request->string('keyword')->toString());
        $minExperience = $request->has('min_experience_years')
            ? max($request->integer('min_experience_years'), 0)
            : null;

        $skillsInput = $request->input('skills', []);
        $skills = is_array($skillsInput)
            ? array_values(array_filter(array_map('trim', $skillsInput)))
            : array_values(array_filter(array_map('trim', explode(',', (string) $skillsInput))));

        $skillIds = array_values(array_filter($skills, static fn (string $s): bool => ctype_digit($s)));
        $skillSlugs = array_values(array_filter($skills, static fn (string $s): bool => ! ctype_digit($s)));

        $candidates = CandidateProfile::query()
            ->openToWork()
            ->when($city !== '', fn ($query) => $query->where('location', 'like', "%{$city}%"))
            ->when($minExperience !== null, fn ($query) => $query->where('experience_years', '>=', $minExperience))
            ->when($skills !== [], function ($query) use ($skillIds, $skillSlugs): void {
                $query->whereHas('skills', function ($skillQuery) use ($skillIds, $skillSlugs): void {
                    $skillQuery->where(function ($q) use ($skillIds, $skillSlugs): void {
                        if ($skillIds !== []) {
                            $q->whereIn('skills.id', $skillIds);
                        }
                        if ($skillSlugs !== []) {
                            $q->orWhereIn('skills.slug', $skillSlugs);
                        }
                    });
                });
            })
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where(function ($q) use ($keyword): void {
                    $q->where('headline', 'like', "%{$keyword}%")
                        ->orWhere('bio', 'like', "%{$keyword}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$keyword}%"));
                });
            })
            ->with([
                'user:id,name,role',
                'skills:id,name,slug',
            ])
            ->orderByDesc('experience_years')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return CandidateProfileResource::collection($candidates);
    }
}
