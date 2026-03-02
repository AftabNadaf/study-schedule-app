<?php

namespace Tests\Unit;

use App\Models\Activity;
use App\Models\DaySchedule;
use App\Models\ScheduledActivity;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class DayScheduleTest extends TestCase
{
    private function makeScheduledActivity(int $minutes, string $name = 'Test'): ScheduledActivity
    {
        return ScheduledActivity::fromActivity(
            new Activity(1, $name, $minutes, false),
            $minutes
        );
    }

    // ── getTotalMinutes ───────────────────────────────────────────────────────

    public function test_total_minutes_is_zero_for_empty_day(): void
    {
        $day = new DaySchedule(Carbon::parse('2026-03-02'));
        $this->assertSame(0, $day->getTotalMinutes());
    }

    public function test_total_minutes_sums_all_activities(): void
    {
        $day = new DaySchedule(Carbon::parse('2026-03-02'));
        $day->addActivity($this->makeScheduledActivity(60));
        $day->addActivity($this->makeScheduledActivity(45));
        $day->addActivity($this->makeScheduledActivity(15));

        $this->assertSame(120, $day->getTotalMinutes());
    }

    // ── getFormattedStudyTime ─────────────────────────────────────────────────

    public function test_formatted_study_time_hours_and_minutes(): void
    {
        $day = new DaySchedule(Carbon::parse('2026-03-02'));
        $day->addActivity($this->makeScheduledActivity(123));

        $this->assertSame('2h 3m', $day->getFormattedStudyTime());
    }

    public function test_formatted_study_time_exact_hour(): void
    {
        $day = new DaySchedule(Carbon::parse('2026-03-02'));
        $day->addActivity($this->makeScheduledActivity(120));

        $this->assertSame('2h', $day->getFormattedStudyTime());
    }

    public function test_formatted_study_time_minutes_only(): void
    {
        $day = new DaySchedule(Carbon::parse('2026-03-02'));
        $day->addActivity($this->makeScheduledActivity(45));

        $this->assertSame('45m', $day->getFormattedStudyTime());
    }

    // ── getFormattedDate ──────────────────────────────────────────────────────

    public function test_formatted_date_matches_expected_format(): void
    {
        $day = new DaySchedule(Carbon::parse('2026-03-04'));
        $this->assertSame('04-Mar-2026', $day->getFormattedDate());
    }

    // ── getDayOfWeek ──────────────────────────────────────────────────────────

    public function test_day_of_week_returns_correct_name(): void
    {
        $day = new DaySchedule(Carbon::parse('2026-03-02')); // Monday
        $this->assertSame('Monday', $day->getDayOfWeek());
    }

    // ── isHoliday ─────────────────────────────────────────────────────────────

    public function test_holiday_flag_and_name_are_stored(): void
    {
        $day = new DaySchedule(Carbon::parse('2026-12-25'), isHoliday: true, holidayName: 'Christmas Day');

        $this->assertTrue($day->isHoliday);
        $this->assertSame('Christmas Day', $day->holidayName);
    }

    // ── toArray ───────────────────────────────────────────────────────────────

    public function test_to_array_contains_required_keys(): void
    {
        $day = new DaySchedule(Carbon::parse('2026-03-02'));
        $arr = $day->toArray();

        $this->assertArrayHasKey('date',          $arr);
        $this->assertArrayHasKey('dayOfWeek',     $arr);
        $this->assertArrayHasKey('isHoliday',     $arr);
        $this->assertArrayHasKey('holidayName',   $arr);
        $this->assertArrayHasKey('totalMinutes',  $arr);
        $this->assertArrayHasKey('formattedTime', $arr);
        $this->assertArrayHasKey('activities',    $arr);
    }

    // ── formatMinutes static helper ───────────────────────────────────────────

    public function test_static_format_minutes_hours_and_minutes(): void
    {
        $this->assertSame('2h 3m', DaySchedule::formatMinutes(123));
    }

    public function test_static_format_minutes_exact_hour(): void
    {
        $this->assertSame('1h', DaySchedule::formatMinutes(60));
    }

    public function test_static_format_minutes_only(): void
    {
        $this->assertSame('45m', DaySchedule::formatMinutes(45));
    }
}
