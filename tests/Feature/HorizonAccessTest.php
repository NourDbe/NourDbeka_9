<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class HorizonAccessTest extends TestCase
{
    public function test_user_not_in_allowlist_cannot_view_horizon(): void
    {
        $user = new User();
        $user->email = 'user@example.com';

        $this->assertFalse(
            Gate::forUser($user)->allows('viewHorizon')
        );
    }

    public function test_guest_cannot_view_horizon(): void
    {
        $this->assertFalse(
            Gate::forUser(null)->allows('viewHorizon')
        );
    }
}
