<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobPostingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'requirements' => ['nullable', 'string'],

            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => [
                'nullable',
                'numeric',
                'min:0',
                'gte:salary_min',
            ],

            'salary_currency' => ['required', 'string', 'size:3'],

            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],

            'employment_type' => [
                'required',
                'in:full_time,part_time,remote',
            ],

            'application_deadline' => [
                'nullable',
                'date',
                'after:today',
            ],

            'skills' => ['nullable', 'array'],
            'skills.*' => ['integer', 'exists:skills,id'],
        ];
    }
}
