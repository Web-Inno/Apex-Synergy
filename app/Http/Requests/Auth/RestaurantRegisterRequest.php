<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RestaurantRegisterRequest extends FormRequest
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
            'restaurant_name' => ['required', 'string', 'max:150'],
            'restaurant_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'restaurant_email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'nrc_number' => ['required', 'string', 'max:100', 'regex:/^\d{1,2}\/[A-Za-z]+\([A-Za-z]+\)\d{6}$/', 'unique:restaurant_profiles,nrc_number'],
            'nrc_front_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'nrc_back_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'business_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a valid phone number (7–20 digits).',
            'restaurant_phone.regex' => 'Please enter a valid restaurant phone number (7–20 digits).',
            'nrc_number.regex' => 'NRC number must follow the format 12/KaMaYa(N)123456.',
            'nrc_front_image.image' => 'NRC front must be a valid image file.',
            'nrc_front_image.mimes' => 'NRC front image must be a JPG, JPEG, PNG, or WEBP file.',
            'nrc_front_image.max' => 'NRC front image must not be larger than 4 MB.',
            'nrc_back_image.image' => 'NRC back must be a valid image file.',
            'nrc_back_image.mimes' => 'NRC back image must be a JPG, JPEG, PNG, or WEBP file.',
            'nrc_back_image.max' => 'NRC back image must not be larger than 4 MB.',
            'business_document.mimes' => 'Business document must be a JPG, JPEG, PNG, WEBP, or PDF file.',
            'business_document.max' => 'Business document must not be larger than 4 MB.',
        ];
    }
}
