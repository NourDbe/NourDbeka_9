<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function verify(User $user, Company $company): bool
    {
        return $user->role === UserRole::ADMIN;
    }
}
