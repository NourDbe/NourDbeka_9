<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

class JobApplicationSubmitted
{
    use Dispatchable;

    public function __construct(
        public readonly int $applicationId
    ) {}
}
