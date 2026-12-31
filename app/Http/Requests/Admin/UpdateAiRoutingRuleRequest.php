<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAiRoutingRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'primary_ai_model_id' => ['nullable', 'integer', 'exists:ai_models,id'],
            'fallback_model_ids' => ['nullable', 'array', 'max:4'],
            'fallback_model_ids.*' => ['nullable', 'integer', 'exists:ai_models,id'],
            'allow_paid_fallback' => ['nullable', 'boolean'],
            'max_retries' => ['nullable', 'integer', 'min:0', 'max:2'],
            'is_enabled' => ['nullable', 'boolean'],
        ];
    }
}
