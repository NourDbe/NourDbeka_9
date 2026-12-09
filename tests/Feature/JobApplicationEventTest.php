<?php

namespace Tests\Feature;

use App\Events\JobApplicationSubmitted;
use App\Listeners\SendJobApplicationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class JobApplicationEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_application_event_queues_notification_listener(): void
    {
        Queue::fake();

        event(new JobApplicationSubmitted(123));

        $jobs = Queue::pushed(CallQueuedListener::class);

        $this->assertNotEmpty(
            $jobs,
            'No queued listener was captured.'
        );

        $this->assertTrue(
            $jobs->contains(function ($job): bool {
                return $job->class === SendJobApplicationNotification::class
                    && $job->method === 'handle';
            }),
            'The expected notification listener was not queued.'
        );
    }

    public function test_event_contains_application_id(): void
    {
        $event = new JobApplicationSubmitted(123);

        $this->assertSame(123, $event->applicationId);
    }
}
