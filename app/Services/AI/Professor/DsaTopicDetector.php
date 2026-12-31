<?php

declare(strict_types=1);

namespace App\Services\AI\Professor;

use App\Models\Lesson;

class DsaTopicDetector
{
    /**
     * @var list<string>
     */
    private const DSA_KEYWORDS = [
        'algorithm',
        'big o',
        'time complexity',
        'space complexity',
        'linked list',
        'stack',
        'queue',
        'hash map',
        'tree',
        'graph',
        'binary search',
        'sorting',
        'recursion',
        'dynamic programming',
        'two pointer',
        'sliding window',
    ];

    public function isDsaTopic(?Lesson $lesson, string $userPrompt = ''): bool
    {
        if ($lesson !== null) {
            if (str_starts_with($lesson->slug, 'swe-m2-')) {
                return true;
            }

            $moduleSlug = $lesson->relationLoaded('module') ? ($lesson->module?->slug ?? '') : '';
            if (str_contains($moduleSlug, 'data-structures-algorithms')) {
                return true;
            }

            $haystack = strtolower($lesson->title.' '.$lesson->summary.' '.$userPrompt);
        } else {
            $haystack = strtolower($userPrompt);
        }

        foreach (self::DSA_KEYWORDS as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
