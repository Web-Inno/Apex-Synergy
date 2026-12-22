<?php

namespace App\Http\Requests\Restaurant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class UpdateMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('restaurant') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['is_available', 'is_featured', 'remove_image'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $parsed = filter_var($this->input($field), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($parsed !== null) {
                    $normalized[$field] = $parsed;
                }
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $imageRules = $this->hasUploadedImage()
            ? ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
            : ['nullable', 'string', 'max:255'];

        return [
            'menu_category_id' => ['sometimes', 'integer'],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => $imageRules,
            'remove_image' => ['sometimes', 'boolean'],
            'base_price' => ['sometimes', 'numeric', 'min:0'],
            'preparation_time' => ['nullable', 'integer', 'min:1', 'max:300'],
            'is_available' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'variants' => ['sometimes', 'array'],
            'variants.*.name' => ['required_with:variants', 'string', 'max:100'],
            'variants.*.price' => ['required_with:variants', 'numeric', 'min:0'],
            'variants.*.is_available' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.image' => 'The menu item photo must be a valid image file.',
            'image.mimes' => 'The menu item photo must be a JPG, JPEG, PNG, or WEBP file.',
            'image.max' => 'The menu item photo must not exceed 2MB.',
        ];
    }

    private function hasUploadedImage(): bool
    {
        return $this->files->has('image') || $this->file('image') instanceof UploadedFile;
    }
}
