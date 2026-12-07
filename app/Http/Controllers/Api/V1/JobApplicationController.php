<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Http\Resources\JobApplicationResource;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Services\ApplicationStatusService;
use Illuminate\Http\Request;

class JobApplicationController extends ApiController
{
    /**
     * Display applications according to the authenticated user's role.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = JobApplication::withDetails();

        if ($user->role === UserRole::CANDIDATE) {
            $profileId = $user->candidateProfile?->id;

            if (! $profileId) {
                return $this->error('Candidate profile not found', 404);
            }

            $query->forCandidate($profileId);
        } elseif ($user->role === UserRole::COMPANY) {
            if (! $user->company_id) {
                return $this->error('Company not found', 403);
            }

            $query->forCompany($user->company_id);
        } elseif ($user->role !== UserRole::ADMIN) {
            return $this->error('Unauthorized', 403);
        }

        $applications = $query
            ->latest()
            ->paginate(10);

        return $this->success(
            JobApplicationResource::collection($applications)
        );
    }

    /**
     * Submit a job application.
     */
    public function store(
        StoreJobApplicationRequest $request,
        JobPosting $jobPosting
    ) {
        $this->authorize('create', [
            JobApplication::class,
            $jobPosting,
        ]);

        if (
            $jobPosting->application_deadline &&
            $jobPosting->application_deadline->lt(today())
        ) {
            return $this->error(
                'Application deadline has passed',
                422
            );
        }

        $candidateProfile = $request->user()->candidateProfile;

        if (! $candidateProfile) {
            return $this->error('Candidate profile not found', 404);
        }

        $alreadyApplied = $candidateProfile->applications()
            ->where('job_posting_id', $jobPosting->id)
            ->exists();

        if ($alreadyApplied) {
            return $this->error(
                'You have already applied for this job',
                409
            );
        }

        $application = new JobApplication();

        $application->job_posting_id = $jobPosting->id;
        $application->cover_letter = $request->validated('cover_letter');
        $application->status = ApplicationStatus::SUBMITTED;
        $application->applied_at = now();

        $candidateProfile->applications()->save($application);

        $application->load([
            'jobPosting:id,company_id,title,slug,city,country',
            'candidateProfile:id,user_id,headline,city,country',
            'candidateProfile.user:id,name',
        ]);

        return $this->success(
            new JobApplicationResource($application),
            'Application submitted successfully',
            201
        );
    }

    /**
     * Display a specific application.
     */
    public function show(JobApplication $jobApplication)
    {
        $this->authorize('view', $jobApplication);

        $jobApplication->load([
            'jobPosting:id,company_id,title,slug,city,country',
            'candidateProfile:id,user_id,headline,city,country',
            'candidateProfile.user:id,name',
        ]);

        return $this->success(
            new JobApplicationResource($jobApplication)
        );
    }

    /**
     * Update application status.
     */
    public function updateStatus(
        UpdateApplicationStatusRequest $request,
        JobApplication $jobApplication,
        ApplicationStatusService $statusService
    ) {
        $this->authorize('updateStatus', $jobApplication);

        $newStatus = ApplicationStatus::from(
            $request->validated('status')
        );

        $application = $statusService->update(
            $jobApplication,
            $newStatus
        );

        $application->load([
            'jobPosting:id,company_id,title,slug,city,country',
            'candidateProfile:id,user_id,headline,city,country',
            'candidateProfile.user:id,name',
        ]);

        return $this->success(
            new JobApplicationResource($application),
            'Application status updated successfully'
        );
    }

    /**
     * Withdraw an application.
     */
    public function withdraw(JobApplication $jobApplication)
    {
        $this->authorize('withdraw', $jobApplication);

        if (in_array($jobApplication->status, [
            ApplicationStatus::ACCEPTED,
            ApplicationStatus::REJECTED,
            ApplicationStatus::WITHDRAWN,
        ], true)) {
            return $this->error(
                'This application can no longer be withdrawn',
                422
            );
        }

        $jobApplication->update([
            'status' => ApplicationStatus::WITHDRAWN,
        ]);

        $jobApplication->load([
            'jobPosting:id,company_id,title,slug,city,country',
            'candidateProfile:id,user_id,headline,city,country',
            'candidateProfile.user:id,name',
        ]);

        return $this->success(
            new JobApplicationResource($jobApplication),
            'Application withdrawn successfully'
        );
    }
}
