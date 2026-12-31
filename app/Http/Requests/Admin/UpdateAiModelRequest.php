<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAiModelRequest extends FormRequest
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
            'is_paid' => ['nullable', 'boolean'],
            'input_cost_per_million' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'output_cost_per_million' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ];
    }
}
