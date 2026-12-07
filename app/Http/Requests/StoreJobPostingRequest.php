<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreJobPostingRequest extends FormRequest
{
    public function authorize(): bool
{
    return $this->user()?->can('create', \App\Models\JobPosting::class) ?? false;
}

    public function rules(): array
    {
        $rules = [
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
            'skills.*' => [
                'integer',
                'distinct',
                'exists:skills,id',
            ],
        ];

        // المدير يستطيع تحديد الشركة التي ستُنشر الوظيفة باسمها.
        if ($this->user()?->role === UserRole::ADMIN) {
            $rules['company_id'] = [
                'required',
                'integer',
                'exists:companies,id',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'title.required' => 'عنوان الوظيفة مطلوب.',
            'description.required' => 'وصف الوظيفة مطلوب.',
            'salary_max.gte' => 'الراتب الأعلى يجب ألا يقل عن الراتب الأدنى.',
            'salary_currency.size' => 'رمز العملة يجب أن يتكون من 3 أحرف.',
            'employment_type.in' => 'نوع التوظيف غير صالح.',
            'application_deadline.after' => 'موعد التقديم يجب أن يكون في المستقبل.',
            'skills.*.exists' => 'إحدى المهارات المحددة غير موجودة.',
            'skills.*.distinct' => 'لا يمكن تكرار المهارة نفسها.',
            'company_id.required' => 'يجب تحديد الشركة.',
            'company_id.exists' => 'الشركة المحددة غير موجودة.',
        ];
    }
}
