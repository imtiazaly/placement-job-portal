<?php

namespace App\Http\Controllers;

use App\Http\Requests\Company\StoreCompanyRequest;
use App\Http\Requests\Company\UpdateCompanyRequest;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyService $companyService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $companies = Company::query()
            ->where('owner_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'companies' => $companies,
        ]);
    }

    public function store(StoreCompanyRequest $request): JsonResponse
    {
        $company = $this->companyService->create(
            $request->user(),
            $request->validated(),
        );

        return response()->json([
            'company' => $company,
        ], 201);
    }

    public function show(Company $company): JsonResponse
    {
        Gate::authorize('view', $company);

        return response()->json([
            'company' => $company,
        ]);
    }

    public function update(UpdateCompanyRequest $request, Company $company): JsonResponse
    {
        $updated = $this->companyService->update(
            $company,
            $request->validated(),
        );

        return response()->json([
            'company' => $updated,
        ]);
    }

    public function destroy(Company $company): JsonResponse
    {
        Gate::authorize('delete', $company);

        $company->delete();

        return response()->json(null, 204);
    }
}
