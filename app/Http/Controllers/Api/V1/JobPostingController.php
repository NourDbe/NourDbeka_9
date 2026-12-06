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

    $jobPosting = $user->company->jobPostings()->create(
        $request->safe()->except('skills')
    );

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
