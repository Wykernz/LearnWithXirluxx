using System.ComponentModel.DataAnnotations;

namespace CodeQuest.GradingApi.Contracts;

public sealed record GradeItemInput(
    [Required] string Concept,
    bool IsCorrect);

public sealed record GradeSubmissionRequest(
    [Required] long LessonId,
    [Required, MinLength(1)] List<GradeItemInput> Answers);

public sealed record GradeSubmissionResponse(
    long LessonId,
    int ScorePercentage,
    string MasteryBand,
    bool CanAdvance,
    bool RequiresReteach,
    IReadOnlyList<string> WeakConcepts,
    string Guidance);

public sealed record SpacedRepetitionReviewRequest(
    [Required] long LessonId,
    [Range(0, 5)] int Quality);

public sealed record SpacedRepetitionCardDto(
    long Id,
    long UserId,
    long LessonId,
    decimal EaseFactor,
    int IntervalDays,
    int Repetitions,
    short? LastQuality,
    DateTimeOffset NextReviewAt);

public sealed record AuditLogDto(
    long Id,
    long? ActorUserId,
    string ServiceName,
    string Action,
    string ResourceType,
    string? ResourceId,
    string? CorrelationId,
    DateTimeOffset CreatedAt);
