<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Http\Requests\UpdateApplicationStatusRequest;
use Illuminate\Http\Request;
use App\Services\ApplicationStatusService;

class JobApplicationController extends ApiController
{
    // عرض الطلبات حسب صلاحية المستخدم
    public function index(Request $request)
    {
        $user = $request->user();

        $query = JobApplication::with([
            'jobPosting',
            'candidateProfile.user',
        ]);

        if ($user->role === UserRole::CANDIDATE) {
            $query->where('candidate_profile_id',
                $user->candidateProfile?->id ?? 0
            );
        } elseif ($user->role === UserRole::COMPANY) {
            $query->whereHas('jobPosting', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        } elseif ($user->role !== UserRole::ADMIN) {
            return $this->error('Unauthorized', 403);
        }

        $applications = $query->latest()->paginate(10);

        return $this->success($applications);
    }

    // تقديم طلب توظيف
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
            $jobPosting->application_deadline->isPast()
        ) {
            return $this->error('Application deadline has passed', 422);
        }

        $candidateProfile = $request->user()->candidateProfile;

        $alreadyApplied = $candidateProfile->applications()
            ->where('job_posting_id', $jobPosting->id)
            ->exists();

        if ($alreadyApplied) {
            return $this->error('You have already applied for this job', 409);
        }

        $application = new JobApplication();

        $application->job_posting_id = $jobPosting->id;
        $application->cover_letter = $request->validated('cover_letter');

        $candidateProfile->applications()->save($application);

        return $this->success(
            $application->load('jobPosting'),
            'Application submitted successfully',
            201
        );
    }

    // عرض طلب محدد
    public function show(JobApplication $jobApplication)
    {
        $this->authorize('view', $jobApplication);

        return $this->success(
            $jobApplication->load([
                'jobPosting',
                'candidateProfile.user',
            ])
        );
    }

    // تحديث حالة الطلب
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

    return $this->success(
        $application,
        'Application status updated successfully'
    );
}

    // سحب طلب التوظيف
    public function withdraw(JobApplication $jobApplication)
    {
        $this->authorize('withdraw', $jobApplication);

        if (in_array($jobApplication->status, [
            ApplicationStatus::ACCEPTED,
            ApplicationStatus::REJECTED,
        ], true)) {
            return $this->error(
                'This application can no longer be withdrawn',
                422
            );
        }

        $jobApplication->status = ApplicationStatus::WITHDRAWN;
        $jobApplication->save();

        return $this->success(
            $jobApplication->fresh(),
            'Application withdrawn successfully'
        );
    }
}
