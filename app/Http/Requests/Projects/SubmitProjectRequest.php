<?php

declare(strict_types=1);

namespace App\Http\Requests\Projects;

use Illuminate\Foundation\Http\FormRequest;

class SubmitProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'repository_url' => ['required', 'url:http,https', 'max:255'],
            'live_url' => ['nullable', 'url:http,https', 'max:255'],
            'summary_md' => ['required', 'string', 'min:20', 'max:4000'],
            'readme_verified' => ['boolean'],
            'tests_included' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'repository_url' => trim((string) $this->input('repository_url')),
            'live_url' => filled($this->input('live_url')) ? trim((string) $this->input('live_url')) : null,
            'summary_md' => trim((string) $this->input('summary_md')),
            'readme_verified' => $this->boolean('readme_verified'),
            'tests_included' => $this->boolean('tests_included'),
        ]);
    }
}
