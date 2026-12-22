<?php

namespace App\Http\Requests\GrowthHub;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmGrowthAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminStaff() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'agreement_confirmed_at' => ['nullable', 'date'],
            'agreement_reference' => ['nullable', 'string', 'max:120'],
            'agreement_summary' => ['required', 'string', 'max:3000'],
            'agreed_duration' => ['required', 'string', 'max:150'],
            'internal_remarks' => ['nullable', 'string', 'max:2000'],
            'supporting_document' => [
                'nullable',
                'file',
                'mimes:pdf,docx',
                'mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip',
                'max:10240',
            ],
        ];
    }
}
