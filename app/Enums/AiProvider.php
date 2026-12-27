<?php

declare(strict_types=1);

namespace App\Enums;

enum AiProvider: string
{
    case Gemini = 'gemini';
    case OpenRouter = 'openrouter';
    case Groq = 'groq';
    case Cloudflare = 'cloudflare';
    case NvidiaNim = 'nvidia_nim';
    case Cerebras = 'cerebras';

    public function label(): string
    {
        return match ($this) {
            self::Gemini => 'Google Gemini',
            self::OpenRouter => 'OpenRouter',
            self::Groq => 'Groq',
            self::Cloudflare => 'Cloudflare Workers AI',
            self::NvidiaNim => 'NVIDIA NIM',
            self::Cerebras => 'Cerebras',
        };
    }
}
