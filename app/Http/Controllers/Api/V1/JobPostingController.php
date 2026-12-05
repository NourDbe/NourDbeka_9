<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\JobPosting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Resources\JobPostingResource;
use App\Http\Requests\JobSearchRequest;
use App\Services\JobSearchService;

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
}
