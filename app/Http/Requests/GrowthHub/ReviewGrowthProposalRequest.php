<?php

namespace App\Http\Requests\GrowthHub;

use App\Models\GrowthProposal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewGrowthProposalRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::in(GrowthProposal::STATUSES)],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'applicant_feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
