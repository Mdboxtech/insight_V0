<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAiProviderRequest extends FormRequest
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
            'display_name' => ['sometimes', 'string', 'max:255'],
            'api_base_url' => ['nullable', 'string', 'max:2048'],
            'model_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
            'max_tokens' => ['sometimes', 'integer', 'min:64', 'max:32000'],
            'temperature' => ['sometimes', 'numeric', 'min:0', 'max:2'],
            'api_key' => ['nullable', 'string', 'max:8192'],
        ];
    }
}
