<?php

namespace App\Http\Requests\GrowthHub;

use App\Models\GrowthPublicDisplay;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGrowthDisplayRequest extends FormRequest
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
            'display_type' => ['sometimes', 'string', Rule::in(GrowthPublicDisplay::TYPES)],
            'title' => ['sometimes', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1500'],
            'business_name' => ['sometimes', 'string', 'max:150'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'destination_url' => ['nullable', 'url:http,https', 'max:500'],
            'placement' => ['sometimes', 'string', Rule::in(GrowthPublicDisplay::PLACEMENTS)],
            'priority' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
            'is_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
