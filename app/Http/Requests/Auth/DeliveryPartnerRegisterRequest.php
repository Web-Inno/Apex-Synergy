<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class DeliveryPartnerRegisterRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
            'vehicle_type' => ['required', 'string', Rule::in(['bicycle', 'motorcycle', 'car', 'van'])],
            'vehicle_number' => ['nullable', 'string', 'max:50'],
            'nrc_number' => ['required', 'string', 'max:100', 'regex:/^\d{1,2}\/[A-Za-z]+\([A-Za-z]+\)\d{6}$/', 'unique:delivery_partner_profiles,nrc_number'],
            'nrc_front_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'nrc_back_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'identity_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'license_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a valid phone number (7–20 digits).',
            'nrc_number.regex' => 'NRC number must follow the format 12/KaMaYa(N)123456.',
            'nrc_front_image.image' => 'NRC front must be a valid image file.',
            'nrc_front_image.mimes' => 'NRC front image must be a JPG, JPEG, PNG, or WEBP file.',
            'nrc_front_image.max' => 'NRC front image must not be larger than 4 MB.',
            'nrc_back_image.image' => 'NRC back must be a valid image file.',
            'nrc_back_image.mimes' => 'NRC back image must be a JPG, JPEG, PNG, or WEBP file.',
            'nrc_back_image.max' => 'NRC back image must not be larger than 4 MB.',
            'identity_document.mimes' => 'Identity document must be a JPG, JPEG, PNG, WEBP, or PDF file.',
            'identity_document.max' => 'Identity document must not be larger than 4 MB.',
            'license_document.mimes' => 'License document must be a JPG, JPEG, PNG, WEBP, or PDF file.',
            'license_document.max' => 'License document must not be larger than 4 MB.',
        ];
    }
}
