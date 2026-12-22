<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AiChatRequest extends FormRequest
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
        $maxLength = max(100, (int) config('ai.max_message_length', 1000));

        return [
            'message' => ['required', 'string', 'min:1', 'max:'.$maxLength],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxLength = max(100, (int) config('ai.max_message_length', 1000));

        return [
            'message.required' => 'Please enter a message for HuHu AI Assistant.',
            'message.max' => "Messages must be {$maxLength} characters or fewer.",
        ];
    }
}
