<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\JobApplication;
use App\Models\User;
use App\Models\JobPosting;

class JobApplicationPolicy
{
    public function view(User $user, JobApplication $application): bool
    {
        // الأدمن يستطيع مشاهدة جميع الطلبات
        if ($user->role === UserRole::ADMIN) {
            return true;
        }

        // المرشح يستطيع مشاهدة طلبه فقط
        if ($user->role === UserRole::CANDIDATE) {
            return $application->candidateProfile?->user_id === $user->id;
        }

        // الشركة تستطيع مشاهدة الطلبات على وظائفها فقط
        if ($user->role === UserRole::COMPANY) {
            return $application->jobPosting?->company_id === $user->company_id;
        }

        return false;
    }

    public function updateStatus(User $user, JobApplication $application): bool
    {
        return $user->role === UserRole::ADMIN
            || (
                $user->role === UserRole::COMPANY
                && $user->company_id !== null
                && $application->jobPosting?->company_id === $user->company_id
            );
    }

    public function withdraw(User $user, JobApplication $application): bool
    {
        return $user->role === UserRole::CANDIDATE
            && $application->candidateProfile?->user_id === $user->id;
    }
    public function create(User $user, JobPosting $jobPosting): bool
{
    return $user->role === UserRole::CANDIDATE
        && $user->candidateProfile()->exists()
        && $jobPosting->status === \App\Enums\JobStatus::PUBLISHED;
}
}
