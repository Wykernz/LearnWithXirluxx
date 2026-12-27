<?php

declare(strict_types=1);

namespace App\Services\AI;

class AiResponseParser
{
    /**
     * @var list<string>
     */
    private const DEBUG_KEYS = [
        'problem_identified',
        'error_explanation',
        'why_it_happens',
        'hint',
        'suggested_correction',
        'corrected_code',
        'line_by_line_explanation',
        'how_to_avoid',
    ];

    /**
     * Extract text and optional structured debugging payload from raw Gemini API JSON.
     *
     * @param  array<string, mixed>  $rawResponse
     * @return array{
     *     ok: bool,
     *     content: string,
     *     structured_payload: ?array<string, string>,
     *     prompt_tokens: ?int,
     *     completion_tokens: ?int,
     *     error_code: ?string
     * }
     */
    public function parse(array $rawResponse, bool $expectStructuredDebug): array
    {
        $promptTokens = isset($rawResponse['usageMetadata']['promptTokenCount'])
            ? (int) $rawResponse['usageMetadata']['promptTokenCount']
            : null;

        $completionTokens = isset($rawResponse['usageMetadata']['candidatesTokenCount'])
            ? (int) $rawResponse['usageMetadata']['candidatesTokenCount']
            : null;

        $text = data_get($rawResponse, 'candidates.0.content.parts.0.text');

        if (! is_string($text) || trim($text) === '') {
            return [
                'ok' => false,
                'content' => '',
                'structured_payload' => null,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'error_code' => 'empty_response',
            ];
        }

        return $this->parseText($text, $expectStructuredDebug, $promptTokens, $completionTokens);
    }

    /**
     * Parse plain or structured JSON text from any normalized Multi-LLM provider response.
     *
     * @return array{
     *     ok: bool,
     *     content: string,
     *     structured_payload: ?array<string, string>,
     *     prompt_tokens: ?int,
     *     completion_tokens: ?int,
     *     error_code: ?string
     * }
     */
    public function parseText(
        string $text,
        bool $expectStructuredDebug,
        ?int $promptTokens = null,
        ?int $completionTokens = null,
    ): array {
        $trimmed = trim($text);

        if ($trimmed === '') {
            return [
                'ok' => false,
                'content' => '',
                'structured_payload' => null,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'error_code' => 'empty_response',
            ];
        }

        if (! $expectStructuredDebug) {
            return [
                'ok' => true,
                'content' => $trimmed,
                'structured_payload' => null,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'error_code' => null,
            ];
        }

        $cleanedJson = $this->stripCodeFences($trimmed);
        $decoded = json_decode($cleanedJson, true);

        if (! is_array($decoded)) {
            // Gracefully degrade to readable text rather than failing the learner.
            return [
                'ok' => true,
                'content' => $trimmed,
                'structured_payload' => null,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'error_code' => 'malformed_json_fallback',
            ];
        }

        $structured = [];
        foreach (self::DEBUG_KEYS as $key) {
            $value = $decoded[$key] ?? '';
            $structured[$key] = is_string($value) ? trim($value) : '';
        }

        $summary = $structured['problem_identified'] !== ''
            ? $structured['problem_identified']
            : ($structured['hint'] !== '' ? $structured['hint'] : $trimmed);

        return [
            'ok' => true,
            'content' => $summary,
            'structured_payload' => $structured,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'error_code' => null,
        ];
    }

    private function stripCodeFences(string $text): string
    {
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $text, $matches) === 1) {
            return trim($matches[1]);
        }

        return $text;
    }
}
