namespace CodeQuest.GradingApi.Domain;

public sealed class SpacedRepetitionCard
{
    public long Id { get; set; }
    public long UserId { get; set; }
    public long LessonId { get; set; }
    public decimal EaseFactor { get; set; } = 2.50m;
    public int IntervalDays { get; set; } = 1;
    public int Repetitions { get; set; }
    public short? LastQuality { get; set; }
    public DateTimeOffset NextReviewAt { get; set; }
    public DateTimeOffset? LastReviewedAt { get; set; }
    public DateTimeOffset CreatedAt { get; set; }
    public DateTimeOffset UpdatedAt { get; set; }
}

public sealed class ServiceAuditLog
{
    public long Id { get; set; }
    public long? ActorUserId { get; set; }
    public string ServiceName { get; set; } = "dotnet";
    public string Action { get; set; } = string.Empty;
    public string ResourceType { get; set; } = string.Empty;
    public string? ResourceId { get; set; }
    public string? CorrelationId { get; set; }
    public string? MetadataJson { get; set; }
    public DateTimeOffset CreatedAt { get; set; }
}
