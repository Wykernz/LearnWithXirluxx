using CodeQuest.GradingApi.Domain;
using Microsoft.EntityFrameworkCore;

namespace CodeQuest.GradingApi.Data;

public sealed class GradingDbContext(DbContextOptions<GradingDbContext> options) : DbContext(options)
{
    public DbSet<SpacedRepetitionCard> SpacedRepetitionCards => Set<SpacedRepetitionCard>();
    public DbSet<ServiceAuditLog> ServiceAuditLogs => Set<ServiceAuditLog>();

    protected override void OnModelCreating(ModelBuilder modelBuilder)
    {
        modelBuilder.Entity<SpacedRepetitionCard>(e =>
        {
            e.ToTable("spaced_repetition_cards");
            e.HasKey(x => x.Id);
            e.Property(x => x.Id).HasColumnName("id");
            e.Property(x => x.UserId).HasColumnName("user_id");
            e.Property(x => x.LessonId).HasColumnName("lesson_id");
            e.Property(x => x.EaseFactor).HasColumnName("ease_factor").HasPrecision(4, 2);
            e.Property(x => x.IntervalDays).HasColumnName("interval_days");
            e.Property(x => x.Repetitions).HasColumnName("repetitions");
            e.Property(x => x.LastQuality).HasColumnName("last_quality");
            e.Property(x => x.NextReviewAt).HasColumnName("next_review_at");
            e.Property(x => x.LastReviewedAt).HasColumnName("last_reviewed_at");
            e.Property(x => x.CreatedAt).HasColumnName("created_at");
            e.Property(x => x.UpdatedAt).HasColumnName("updated_at");
            e.HasIndex(x => new { x.UserId, x.LessonId }).IsUnique();
        });

        modelBuilder.Entity<ServiceAuditLog>(e =>
        {
            e.ToTable("service_audit_logs");
            e.HasKey(x => x.Id);
            e.Property(x => x.Id).HasColumnName("id");
            e.Property(x => x.ActorUserId).HasColumnName("actor_user_id");
            e.Property(x => x.ServiceName).HasColumnName("service_name");
            e.Property(x => x.Action).HasColumnName("action");
            e.Property(x => x.ResourceType).HasColumnName("resource_type");
            e.Property(x => x.ResourceId).HasColumnName("resource_id");
            e.Property(x => x.CorrelationId).HasColumnName("correlation_id");
            e.Property(x => x.MetadataJson).HasColumnName("metadata").HasColumnType("jsonb");
            e.Property(x => x.CreatedAt).HasColumnName("created_at");
        });
    }
}
