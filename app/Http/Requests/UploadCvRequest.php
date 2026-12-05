<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadCvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cv' => [
                'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'cv.required' => 'يجب إرفاق السيرة الذاتية.',
            'cv.file' => 'الملف المرفق غير صالح.',
            'cv.mimes' => 'يجب أن يكون الملف بصيغة PDF.',
            'cv.mimetypes' => 'نوع الملف غير مسموح.',
            'cv.max' => 'حجم الملف يجب ألا يتجاوز 5MB.',
        ];
    }
}
