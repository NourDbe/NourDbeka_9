<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJobPostingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'requirements' => ['sometimes', 'nullable', 'string'],

            'salary_min' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'salary_max' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
                'gte:salary_min',
            ],

            'salary_currency' => ['sometimes', 'required', 'string', 'size:3'],

            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country' => ['sometimes', 'required', 'string', 'max:100'],

            'employment_type' => [
                'sometimes',
                'required',
                'in:full_time,part_time,remote',
            ],

            'application_deadline' => [
                'sometimes',
                'nullable',
                'date',
                'after:today',
            ],

            'skills' => ['sometimes', 'nullable', 'array'],
            'skills.*' => ['integer', 'exists:skills,id'],
        ];
    }
}
