<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'status' => $this->status?->value,

            'cover_letter' => $this->cover_letter,

            'applied_at' => $this->applied_at?->toISOString(),

            'job' => [
                'id' => $this->jobPosting?->id,
                'title' => $this->jobPosting?->title,
                'slug' => $this->jobPosting?->slug,
                'city' => $this->jobPosting?->city,
                'country' => $this->jobPosting?->country,
            ],

            'candidate' => [
                'id' => $this->candidateProfile?->id,
                'headline' => $this->candidateProfile?->headline,
                'city' => $this->candidateProfile?->city,
                'country' => $this->candidateProfile?->country,
                'user' => [
                    'name' => $this->candidateProfile?->user?->name,
                ],
            ],
        ];
    }
}
