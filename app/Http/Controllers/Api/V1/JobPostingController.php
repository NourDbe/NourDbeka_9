<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\JobPosting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Resources\JobPostingResource;
use App\Http\Requests\JobSearchRequest;
use App\Services\JobSearchService;
use App\Http\Requests\StoreJobPostingRequest;
use App\Http\Requests\UpdateJobPostingRequest;
use App\Models\Company;
use App\Enums\UserRole;

class JobPostingController extends ApiController
{
    public function index(): JsonResponse
{
    $jobs = JobPosting::query()
        ->where('status', 'published')
        ->latest()
        ->paginate(10);

    return $this->success(
        JobPostingResource::collection($jobs),
        'Jobs retrieved successfully'
    );
}
    public function show(JobPosting $jobPosting): JsonResponse
{
    if ($jobPosting->status->value !== 'published') {
        return $this->error('Job not found', 404);
    }

    return $this->success(
        new JobPostingResource($jobPosting),
        'Job retrieved successfully'
    );
}
public function search(
    JobSearchRequest $request,
    JobSearchService $searchService
): JsonResponse {
    $jobs = $searchService->search($request->validated());

    return $this->success(
        JobPostingResource::collection($jobs),
        'Jobs search completed successfully'
    );
}


public function store(StoreJobPostingRequest $request)
{
    $this->authorize('create', JobPosting::class);

    $user = $request->user();
    $data = $request->safe()->except(['skills', 'company_id']);

    if ($user->role === UserRole::ADMIN) {
        $company = Company::findOrFail(
            $request->validated('company_id')
        );
    } else {
        $company = $user->company;

        if (! $company) {
            return $this->error('Company not found', 403);
        }
    }

    $jobPosting = $company->jobPostings()->create($data);

    if ($request->filled('skills')) {
        $jobPosting->skills()->sync($request->validated('skills'));
    }

    return $this->success(
        new JobPostingResource($jobPosting->load(['company', 'skills'])),
        'Job posting created successfully',
        201
    );
}

public function update(
    UpdateJobPostingRequest $request,
    JobPosting $jobPosting
) {
    $this->authorize('update', $jobPosting);

    $jobPosting->update(
        $request->safe()->except('skills')
    );

    if ($request->has('skills')) {
        $jobPosting->skills()->sync(
            $request->validated('skills') ?? []
        );
    }

    return $this->success(
        new JobPostingResource($jobPosting->load(['company', 'skills'])),
        'Job posting updated successfully'
    );
}

public function destroy(JobPosting $jobPosting)
{
    $this->authorize('delete', $jobPosting);

    $jobPosting->delete();

    return $this->success(
        null,
        'Job posting deleted successfully'
    );
}
}
