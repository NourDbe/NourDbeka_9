<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],

            'employment_type' => [
                'nullable',
                Rule::in(['full_time', 'part_time', 'remote']),
            ],

            'salary_min' => ['nullable', 'numeric', 'min:0'],

            'skill' => ['nullable', 'string', 'max:100'],

            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
