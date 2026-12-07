<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\JobPosting;
use App\Models\User;

class JobPostingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, JobPosting $jobPosting): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::ADMIN
            || (
                $user->role === UserRole::COMPANY
                && $user->company_id !== null
            );
    }

    public function update(User $user, JobPosting $jobPosting): bool
    {
        return $user->role === UserRole::ADMIN
            || (
                $user->role === UserRole::COMPANY
                && $user->company_id === $jobPosting->company_id
            );
    }

    public function delete(User $user, JobPosting $jobPosting): bool
    {
        return $this->update($user, $jobPosting);
    }
}
