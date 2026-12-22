<?php

namespace App\Http\Requests\GrowthHub;

use App\Models\GrowthProposal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGrowthProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        if ($user && $user->isAdminStaff()) {
            $this->merge([
                'contact_name' => $this->input('contact_name') ?: $user->name,
                'email' => $this->input('email') ?: $user->email,
                'phone' => $this->input('phone') ?: ($user->phone ?: 'N/A'),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'proposal_type' => ['required', 'string', Rule::in(GrowthProposal::TYPES)],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:1000'],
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
