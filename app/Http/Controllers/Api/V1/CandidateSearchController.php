<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CandidateProfileResource;
use App\Models\CandidateProfile;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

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

        $skillIds = array_values(array_map('intval', array_filter($skills, static fn (string $s): bool => ctype_digit($s))));
        $skillSlugs = array_values(array_filter($skills, static fn (string $s): bool => ! ctype_digit($s)));

        if ($skillSlugs !== []) {
            /** @var array<string, int> $skillDictionary */
            $skillDictionary = Cache::remember(
                'skills.dictionary',
                now()->addHour(),
                static fn (): array => Skill::query()->pluck('id', 'slug')->all(),
            );

            $resolvedIds = [];
            foreach ($skillSlugs as $slug) {
                if (isset($skillDictionary[$slug])) {
                    $resolvedIds[] = (int) $skillDictionary[$slug];
                }
            }

            $skillIds = array_values(array_unique([...$skillIds, ...$resolvedIds]));
        }

        $candidates = CandidateProfile::query()
            ->openToWork()
            ->when($city !== '', fn ($query) => $query->where('location', 'like', "{$city}%"))
            ->when($minExperience !== null, fn ($query) => $query->where('experience_years', '>=', $minExperience))
            ->when($skills !== [], function ($query) use ($skillIds): void {
                if ($skillIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->whereHas('skills', function ($skillQuery) use ($skillIds): void {
                    $skillQuery->whereIn('candidate_skill.skill_id', $skillIds);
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
