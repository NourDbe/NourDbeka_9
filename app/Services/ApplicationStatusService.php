<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use Illuminate\Validation\ValidationException;

class ApplicationStatusService
{
    public function update(
        JobApplication $application,
        ApplicationStatus $newStatus
    ): JobApplication {
        $allowedTransitions = [
            ApplicationStatus::SUBMITTED->value => [
                ApplicationStatus::UNDER_REVIEW,
            ],

            ApplicationStatus::UNDER_REVIEW->value => [
                ApplicationStatus::INTERVIEW,
                ApplicationStatus::REJECTED,
            ],

            ApplicationStatus::INTERVIEW->value => [
                ApplicationStatus::ACCEPTED,
                ApplicationStatus::REJECTED,
            ],
        ];

        $currentStatus = $application->status;

        $allowed = $allowedTransitions[$currentStatus->value] ?? [];

        if (! in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'This status transition is not allowed.',
            ]);
        }

        $application->status = $newStatus;
        $application->save();

        return $application;
    }
}
