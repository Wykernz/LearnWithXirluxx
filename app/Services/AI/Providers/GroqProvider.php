<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Enums\AiProvider;

class GroqProvider extends AbstractOpenAiCompatibleProvider
{
    public function provider(): AiProvider
    {
        return AiProvider::Groq;
    }
}
