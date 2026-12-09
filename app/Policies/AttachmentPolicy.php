<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Attachment;
use App\Models\CandidateProfile;
use App\Models\User;

class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        if ($user->role === UserRole::ADMIN) {
            return true;
        }

        $profile = $attachment->attachable;

        if (! ($profile instanceof CandidateProfile)) {
            return false;
        }

        // Candidate can access their own CV only.
        if ($user->role === UserRole::CANDIDATE) {
            return $profile->user_id === $user->id;
        }

        // Company can access CVs of candidates
        // who applied to jobs belonging to that company.
        if ($user->role === UserRole::COMPANY) {
            if (! $user->company_id) {
                return false;
            }

            return $profile->applications()
                ->whereHas('jobPosting', function ($query) use ($user) {
                    $query->where('company_id', $user->company_id);
                })
                ->exists();
        }

        return false;
    }
}
