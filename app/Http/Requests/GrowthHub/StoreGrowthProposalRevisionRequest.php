<?php

namespace App\Http\Requests\GrowthHub;

use Illuminate\Foundation\Http\FormRequest;

class StoreGrowthProposalRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'revision_remarks' => ['nullable', 'string', 'max:1000'],
            'document' => [
                'required',
                'file',
                'mimes:pdf,docx',
                'mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip',
                'max:10240',
            ],
        ];
    }
}
