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

        // يجب أن يكون الملف مرفقاً بملف مرشح
        if (! $attachment->attachable instanceof CandidateProfile) {
            return false;
        }

        $profile = $attachment->attachable;

        // المرشح يستطيع الوصول إلى ملفه فقط
        if ($user->role === UserRole::CANDIDATE) {
            return $profile->user_id === $user->id;
        }

        // الشركة تستطيع الوصول إلى CV مرشح تقدم لوظيفة لديها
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
