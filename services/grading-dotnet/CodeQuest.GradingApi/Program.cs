using System.Security.Claims;
using System.Text;
using CodeQuest.GradingApi.Contracts;
using CodeQuest.GradingApi.Data;
using CodeQuest.GradingApi.Domain;
using CodeQuest.GradingApi.Services;
using Microsoft.AspNetCore.Authentication.JwtBearer;
using Microsoft.EntityFrameworkCore;
using Microsoft.IdentityModel.Tokens;

var builder = WebApplication.CreateBuilder(args);

var jwtSecret = builder.Configuration["CodeQuest:JwtSecret"] ?? Environment.GetEnvironmentVariable("CODEQUEST_JWT_SECRET") ?? string.Empty;
var jwtIssuer = builder.Configuration["CodeQuest:JwtIssuer"] ?? "codequest-laravel";
var jwtAudience = builder.Configuration["CodeQuest:JwtAudience"] ?? "codequest-services";
var connectionString = builder.Configuration.GetConnectionString("CodeQuestDb")
    ?? Environment.GetEnvironmentVariable("DATABASE_URL")
    ?? "Host=127.0.0.1;Port=5432;Database=codequest;Username=postgres;Password=postgres";

builder.Services.AddProblemDetails();
builder.Services.AddOpenApi();
builder.Services.AddHealthChecks();

// DI Lifetimes: Singleton for pure stateless SM-2 scheduler; Scoped for EF Core DbContext.
builder.Services.AddSingleton<Sm2SchedulerService>();
builder.Services.AddDbContext<GradingDbContext>(options => options.UseNpgsql(connectionString));

if (!string.IsNullOrWhiteSpace(jwtSecret))
{
    builder.Services.AddAuthentication(JwtBearerDefaults.AuthenticationScheme)
        .AddJwtBearer(options =>
        {
            options.TokenValidationParameters = new TokenValidationParameters
            {
                ValidateIssuer = true,
                ValidIssuer = jwtIssuer,
                ValidateAudience = true,
                ValidAudience = jwtAudience,
                ValidateIssuerSigningKey = true,
                IssuerSigningKey = new SymmetricSecurityKey(Encoding.UTF8.GetBytes(jwtSecret)),
                ValidateLifetime = true,
                ClockSkew = TimeSpan.FromMinutes(1),
            };
        });
}
else
{
    builder.Services.AddAuthentication();
}

builder.Services.AddAuthorizationBuilder()
    .AddPolicy("AdminOnly", policy => policy.RequireClaim("role", "admin"));

var app = builder.Build();

app.UseExceptionHandler();
app.UseStatusCodePages();

// Correlation ID middleware
app.Use(async (context, next) =>
{
    var correlationId = context.Request.Headers["X-Correlation-Id"].FirstOrDefault();
    if (string.IsNullOrWhiteSpace(correlationId) || correlationId.Length > 64)
    {
        correlationId = Guid.NewGuid().ToString();
    }

    context.Items["correlation_id"] = correlationId;
    context.Response.Headers["X-Correlation-Id"] = correlationId;
    await next();
});

app.UseAuthentication();
app.UseAuthorization();

app.MapHealthChecks("/health");
app.MapOpenApi("/openapi/v1.json");

var v1 = app.MapGroup("/api/v1");

v1.MapGet("/health", () => Results.Ok(new
{
    status = "ok",
    service = "codequest-grading-dotnet",
    version = "v1",
}));

v1.MapGet("/topics/must-know", (HttpContext ctx) => Results.Ok(new
{
    data = new
    {
        module = "Module 4: ASP.NET Core (C# Backend)",
        items = new[]
        {
            "Minimal APIs vs. Controllers, DI lifetimes (Transient/Scoped/Singleton)",
            "record DTOs, validation, ProblemDetails error responses, auth/policies",
            "EF Core migrations, async I/O (CancellationToken), health checks, OpenAPI docs",
        },
    },
    meta = new { correlation_id = ctx.Items["correlation_id"] },
}));

v1.MapPost("/grading/evaluate", (
    GradeSubmissionRequest request,
    Sm2SchedulerService scheduler,
    HttpContext ctx) =>
{
    if (request.Answers.Count == 0)
    {
        return Results.Problem(
            title: "Validation Failed",
            detail: "At least one answer item is required.",
            statusCode: StatusCodes.Status422UnprocessableEntity);
    }

    var result = scheduler.EvaluateMastery(request);
    return Results.Ok(new
    {
        data = result,
        meta = new { correlation_id = ctx.Items["correlation_id"] },
    });
}).RequireAuthorization();

v1.MapPost("/reviews/schedule", async (
    SpacedRepetitionReviewRequest request,
    ClaimsPrincipal user,
    GradingDbContext db,
    Sm2SchedulerService scheduler,
    HttpContext ctx,
    CancellationToken ct) =>
{
    if (!long.TryParse(user.FindFirstValue(ClaimTypes.NameIdentifier) ?? user.FindFirstValue("sub"), out var userId))
    {
        return Results.Problem(title: "Unauthenticated", statusCode: StatusCodes.Status401Unauthorized);
    }

    var now = DateTimeOffset.UtcNow;
    var card = await db.SpacedRepetitionCards
        .FirstOrDefaultAsync(c => c.UserId == userId && c.LessonId == request.LessonId, ct);

    var next = scheduler.ScheduleNext(
        card?.EaseFactor ?? 2.50m,
        card?.IntervalDays ?? 1,
        card?.Repetitions ?? 0,
        request.Quality,
        now);

    if (card is null)
    {
        card = new SpacedRepetitionCard
        {
            UserId = userId,
            LessonId = request.LessonId,
            CreatedAt = now,
        };
        db.SpacedRepetitionCards.Add(card);
    }

    card.EaseFactor = next.EaseFactor;
    card.IntervalDays = next.IntervalDays;
    card.Repetitions = next.Repetitions;
    card.LastQuality = (short)Math.Clamp(request.Quality, 0, 5);
    card.LastReviewedAt = now;
    card.NextReviewAt = next.NextReviewAt;
    card.UpdatedAt = now;

    db.ServiceAuditLogs.Add(new ServiceAuditLog
    {
        ActorUserId = userId,
        ServiceName = "dotnet",
        Action = "sm2.review.scheduled",
        ResourceType = "spaced_repetition_card",
        ResourceId = request.LessonId.ToString(),
        CorrelationId = ctx.Items["correlation_id"]?.ToString(),
        CreatedAt = now,
    });

    await db.SaveChangesAsync(ct);

    return Results.Ok(new
    {
        data = new SpacedRepetitionCardDto(
            card.Id,
            card.UserId,
            card.LessonId,
            card.EaseFactor,
            card.IntervalDays,
            card.Repetitions,
            card.LastQuality,
            card.NextReviewAt),
        meta = new { correlation_id = ctx.Items["correlation_id"] },
    });
}).RequireAuthorization();

v1.MapGet("/reviews/due", async (
    ClaimsPrincipal user,
    GradingDbContext db,
    HttpContext ctx,
    CancellationToken ct) =>
{
    if (!long.TryParse(user.FindFirstValue(ClaimTypes.NameIdentifier) ?? user.FindFirstValue("sub"), out var userId))
    {
        return Results.Problem(title: "Unauthenticated", statusCode: StatusCodes.Status401Unauthorized);
    }

    var now = DateTimeOffset.UtcNow;
    var due = await db.SpacedRepetitionCards
        .AsNoTracking()
        .Where(c => c.UserId == userId && c.NextReviewAt <= now)
        .OrderBy(c => c.NextReviewAt)
        .Take(50)
        .Select(c => new SpacedRepetitionCardDto(
            c.Id, c.UserId, c.LessonId, c.EaseFactor, c.IntervalDays, c.Repetitions, c.LastQuality, c.NextReviewAt))
        .ToListAsync(ct);

    return Results.Ok(new
    {
        data = due,
        meta = new { correlation_id = ctx.Items["correlation_id"] },
    });
}).RequireAuthorization();

v1.MapGet("/admin/audit-logs", async (
    GradingDbContext db,
    HttpContext ctx,
    CancellationToken ct) =>
{
    var logs = await db.ServiceAuditLogs
        .AsNoTracking()
        .OrderByDescending(l => l.CreatedAt)
        .Take(50)
        .Select(l => new AuditLogDto(
            l.Id, l.ActorUserId, l.ServiceName, l.Action, l.ResourceType, l.ResourceId, l.CorrelationId, l.CreatedAt))
        .ToListAsync(ct);

    return Results.Ok(new
    {
        data = logs,
        meta = new { correlation_id = ctx.Items["correlation_id"] },
    });
}).RequireAuthorization("AdminOnly");

app.Run("http://127.0.0.1:5050");
