<?php

namespace App\Http\Requests\GrowthHub;

use App\Models\GrowthPublicDisplay;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGrowthDisplayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->slug === 'admin';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'proposal_id' => ['required', 'integer', 'exists:growth_proposals,id'],
            'display_type' => ['required', 'string', Rule::in(GrowthPublicDisplay::TYPES)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1500'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'destination_url' => ['nullable', 'url:http,https', 'max:500'],
            'placement' => ['required', 'string', Rule::in(GrowthPublicDisplay::PLACEMENTS)],
            'priority' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
