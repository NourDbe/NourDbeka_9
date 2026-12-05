<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class JobPostingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'requirements' => $this->requirements,

            'salary' => [
                'min' => $this->salary_min,
                'max' => $this->salary_max,
                'currency' => $this->salary_currency,
            ],

            'location' => [
                'city' => $this->city,
                'country' => $this->country,
            ],

            'employment_type' => $this->employment_type->value,
            'status' => $this->status->value,

            'application_deadline' => $this->application_deadline?->toDateString(),
            'published_at' => $this->published_at?->toISOString(),

            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
