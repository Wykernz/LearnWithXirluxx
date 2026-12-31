using CodeQuest.GradingApi.Contracts;

namespace CodeQuest.GradingApi.Services;

public sealed record Sm2Result(decimal EaseFactor, int IntervalDays, int Repetitions, DateTimeOffset NextReviewAt);

public sealed class Sm2SchedulerService
{
    private const decimal MinEaseFactor = 1.30m;

    /// <summary>
    /// Classic SM-2 spaced-repetition calculation with ease-factor floor of 1.30.
    /// Quality: 0 (blackout) to 5 (perfect recall). Below 3 resets repetition interval to 1 day.
    /// </summary>
    public Sm2Result ScheduleNext(
        decimal currentEaseFactor,
        int currentIntervalDays,
        int currentRepetitions,
        int quality,
        DateTimeOffset nowUtc)
    {
        var q = Math.Clamp(quality, 0, 5);
        var ef = currentEaseFactor < MinEaseFactor ? 2.50m : currentEaseFactor;
        int nextReps;
        int nextInterval;

        if (q < 3)
        {
            nextReps = 0;
            nextInterval = 1;
        }
        else
        {
            nextReps = currentRepetitions + 1;
            nextInterval = nextReps switch
            {
                1 => 1,
                2 => 6,
                _ => Math.Max(1, (int)Math.Round(currentIntervalDays * ef, MidpointRounding.AwayFromZero)),
            };
        }

        var delta = 0.1m - (5 - q) * (0.08m + (5 - q) * 0.02m);
        var nextEf = Math.Max(MinEaseFactor, Math.Round(ef + delta, 2));

        return new Sm2Result(nextEf, nextInterval, nextReps, nowUtc.AddDays(nextInterval));
    }

    /// <summary>
    /// Evaluates answers against the Xirluxx 90 / 80 / 70 / &lt;70 mastery rubric and flags weak concepts.
    /// </summary>
    public GradeSubmissionResponse EvaluateMastery(GradeSubmissionRequest request)
    {
        var total = request.Answers.Count;
        var correct = request.Answers.Count(a => a.IsCorrect);
        var score = total > 0 ? (int)Math.Round((correct * 100.0) / total, MidpointRounding.AwayFromZero) : 0;

        var (band, canAdvance, requiresReteach, guidance) = score switch
        {
            >= 90 => ("mastered", true, false, "Excellent understanding! Mastered — advance to the next topic."),
            >= 80 => ("good", true, false, "Good understanding! Minor review recommended, ready to advance."),
            >= 70 => ("partial", false, false, "Partial understanding. Additional focused practice required."),
            _ => ("reteach", false, true, "Below 70%. Re-teach flagged weak concepts before advancing."),
        };

        var weakConcepts = band == "mastered"
            ? Array.Empty<string>()
            : request.Answers
                .Where(a => !a.IsCorrect && !string.IsNullOrWhiteSpace(a.Concept))
                .Select(a => a.Concept.Trim())
                .Distinct(StringComparer.OrdinalIgnoreCase)
                .ToArray();

        return new GradeSubmissionResponse(
            request.LessonId,
            score,
            band,
            canAdvance,
            requiresReteach,
            weakConcepts,
            guidance);
    }
}
