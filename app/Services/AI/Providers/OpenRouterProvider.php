<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Enums\AiProvider;

class OpenRouterProvider extends AbstractOpenAiCompatibleProvider
{
    public function provider(): AiProvider
    {
        return AiProvider::OpenRouter;
    }

    /**
     * @return array<string, string>
     */
    protected function extraHeaders(): array
    {
        return [
            'HTTP-Referer' => (string) config('ai.providers.openrouter.site_url', config('app.url', 'http://localhost')),
            'X-Title' => (string) config('ai.providers.openrouter.site_name', config('app.name', 'Xirluxxkodo')),
        ];
    }
}
