<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicationStatusService
{
    private array $allowedTransitions = [
        'submitted' => [
            'under_review',
        ],
        'under_review' => [
            'interview',
            'rejected',
        ],
        'interview' => [
            'accepted',
            'rejected',
        ],
    ];

    public function update(
        JobApplication $application,
        ApplicationStatus $newStatus
    ): JobApplication {
        return DB::transaction(function () use (
            $application,
            $newStatus
        ) {
            $application = JobApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            $oldStatus = $application->status;

            if (! $oldStatus) {
                throw ValidationException::withMessages([
                    'status' => ['Current application status is invalid.'],
                ]);
            }

            if (
                ! in_array(
                    $newStatus->value,
                    $this->allowedTransitions[$oldStatus->value] ?? [],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'status' => [
                        "Cannot change application status from {$oldStatus->value} to {$newStatus->value}.",
                    ],
                ]);
            }

            $application->status = $newStatus;
            $application->save();

            $application->auditLogs()->create([
                'user_id' => Auth::id(),
                'action' => 'application_status_updated',
                'old_values' => [
                    'status' => $oldStatus->value,
                ],
                'new_values' => [
                    'status' => $newStatus->value,
                ],
                'ip_address' => request()->ip(),
            ]);

            return $application->fresh([
                'jobPosting',
                'candidateProfile',
            ]);
        });
    }
}
