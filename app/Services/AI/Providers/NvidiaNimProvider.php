<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Enums\AiProvider;

class NvidiaNimProvider extends AbstractOpenAiCompatibleProvider
{
    public function provider(): AiProvider
    {
        return AiProvider::NvidiaNim;
    }
}
