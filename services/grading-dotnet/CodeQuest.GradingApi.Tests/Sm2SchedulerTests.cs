using CodeQuest.GradingApi.Contracts;
using CodeQuest.GradingApi.Services;
using Xunit;

namespace CodeQuest.GradingApi.Tests;

public sealed class Sm2SchedulerTests
{
    private readonly Sm2SchedulerService _sut = new();

    [Fact]
    public void ScheduleNext_FollowsSm2IntervalProgression()
    {
        var now = DateTimeOffset.Parse("2026-12-31T00:00:00Z");

        var first = _sut.ScheduleNext(2.50m, 1, 0, 5, now);
        Assert.Equal(1, first.Repetitions);
        Assert.Equal(1, first.IntervalDays);

        var second = _sut.ScheduleNext(first.EaseFactor, first.IntervalDays, first.Repetitions, 5, now);
        Assert.Equal(2, second.Repetitions);
        Assert.Equal(6, second.IntervalDays);

        var third = _sut.ScheduleNext(second.EaseFactor, second.IntervalDays, second.Repetitions, 4, now);
        Assert.Equal(3, third.Repetitions);
        Assert.True(third.IntervalDays > 6);
    }

    [Fact]
    public void ScheduleNext_ResetsIntervalOnLapseAndEnforcesEaseFloor()
    {
        var now = DateTimeOffset.Parse("2026-12-31T00:00:00Z");

        var lapse = _sut.ScheduleNext(1.30m, 20, 5, 0, now);
        Assert.Equal(0, lapse.Repetitions);
        Assert.Equal(1, lapse.IntervalDays);
        Assert.Equal(1.30m, lapse.EaseFactor);
    }

    [Fact]
    public void EvaluateMastery_Applies90_80_70_RubricAndFlagsWeakConcepts()
    {
        var reteach = _sut.EvaluateMastery(new GradeSubmissionRequest(10,
        [
            new GradeItemInput("Big O", false),
            new GradeItemInput("Recursion", false),
            new GradeItemInput("Variables", true),
        ]));

        Assert.Equal("reteach", reteach.MasteryBand);
        Assert.False(reteach.CanAdvance);
        Assert.True(reteach.RequiresReteach);
        Assert.Equal(["Big O", "Recursion"], reteach.WeakConcepts);

        var mastered = _sut.EvaluateMastery(new GradeSubmissionRequest(10,
        [
            new GradeItemInput("Big O", true),
            new GradeItemInput("Recursion", true),
        ]));

        Assert.Equal("mastered", mastered.MasteryBand);
        Assert.True(mastered.CanAdvance);
        Assert.Empty(mastered.WeakConcepts);
    }
}
