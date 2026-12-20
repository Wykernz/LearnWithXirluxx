<?php

declare(strict_types=1);

namespace App\Enums;

enum LessonStepType: string
{
    case Concept = 'concept';
    case WhyItExists = 'why_it_exists';
    case Analogy = 'analogy';
    case SimpleExample = 'simple_example';
    case LineByLine = 'line_by_line';
    case ExpectedOutput = 'expected_output';
    case CommonMistakes = 'common_mistakes';
    case GuidedPractice = 'guided_practice';
    case IndependentPractice = 'independent_practice';
    case KnowledgeCheck = 'knowledge_check';
    case PracticalApplication = 'practical_application';
    case Review = 'review';

    public function label(): string
    {
        return match ($this) {
            self::Concept => '1. Concept Explained Simply',
            self::WhyItExists => '2. Why It Exists',
            self::Analogy => '3. Real-World Analogy',
            self::SimpleExample => '4. Simple Example',
            self::LineByLine => '5. Line-by-Line Breakdown',
            self::ExpectedOutput => '6. Expected Output',
            self::CommonMistakes => '7. Common Beginner Mistakes',
            self::GuidedPractice => '8. Guided Practice',
            self::IndependentPractice => '9. Independent Practice',
            self::KnowledgeCheck => '10. Knowledge Verification',
            self::PracticalApplication => '11. Real-World Application',
            self::Review => '12. Summary & Review',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Concept => 'Concept',
            self::WhyItExists => 'Why It Exists',
            self::Analogy => 'Analogy',
            self::SimpleExample => 'Example',
            self::LineByLine => 'Line by Line',
            self::ExpectedOutput => 'Output',
            self::CommonMistakes => 'Common Mistakes',
            self::GuidedPractice => 'Guided Practice',
            self::IndependentPractice => 'Try It Yourself',
            self::KnowledgeCheck => 'Check Understanding',
            self::PracticalApplication => 'In Real Apps',
            self::Review => 'Review',
        };
    }
}
