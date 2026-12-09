<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $payload = [
            'email' => 'rate-limit@example.com',
            'password' => 'WrongPassword123!',
        ];

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/login', $payload)
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/login', $payload)
            ->assertTooManyRequests();
    }

    public function test_register_is_rate_limited_after_three_attempts(): void
    {
        $payload = [];

        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/v1/register', $payload)
                ->assertUnprocessable();
        }

        $this->postJson('/api/v1/register', $payload)
            ->assertTooManyRequests();
    }
}
