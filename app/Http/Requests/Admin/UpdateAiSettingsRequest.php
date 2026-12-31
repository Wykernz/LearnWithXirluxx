<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAiSettingsRequest extends FormRequest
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
            'is_enabled' => ['nullable', 'boolean'],
            'daily_user_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'requests_per_minute' => ['required', 'integer', 'min:1', 'max:60'],
            'unlimited_mode' => ['nullable', 'boolean'],
            'parallel_enabled' => ['nullable', 'boolean'],
            'max_parallel_models' => ['nullable', 'integer', 'min:2', 'max:6'],
            'parallel_timeout_seconds' => ['nullable', 'integer', 'min:5', 'max:30'],
            'allow_paid_fallback' => ['nullable', 'boolean'],
        ];
    }
}
