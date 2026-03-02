<?php

namespace Tests\Unit;

use App\Models\Activity;
use App\Services\StudyScheduleService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class StudyScheduleServiceTest extends TestCase
{
    private StudyScheduleService $service;

    protected function setUp(): void
    {
        parent::setUp();
        // Pass the absolute path so tests work without booting the full Laravel app
        $this->service = new StudyScheduleService(
            activitiesFilePath: dirname(__DIR__, 2) . '/storage/app/activities.json'
        );
    }

    // ── nextAvailableDate ────────────────────────────────────────────────────

    public function test_next_available_date_skips_saturday(): void
    {
        $saturday = Carbon::parse('2026-03-07'); // Saturday
        $result   = $this->service->nextAvailableDate($saturday);
        $this->assertSame('Monday', $result->format('l'));
    }

    public function test_next_available_date_skips_sunday(): void
    {
        $sunday = Carbon::parse('2026-03-08'); // Sunday
        $result = $this->service->nextAvailableDate($sunday);
        $this->assertSame('Monday', $result->format('l'));
    }

    public function test_next_available_date_keeps_weekday(): void
    {
        $monday = Carbon::parse('2026-03-02'); // Monday
        $result = $this->service->nextAvailableDate($monday);
        $this->assertSame('2026-03-02', $result->format('Y-m-d'));
    }

    public function test_next_available_date_skips_holiday(): void
    {
        $holiday  = Carbon::parse('2026-12-25'); // Christmas (Friday)
        $holidays = ['2026-12-25' => 'Christmas Day'];
        $result   = $this->service->nextAvailableDate($holiday, $holidays);
        // Next weekday after Christmas 2026 is Monday 28 Dec
        $this->assertSame('2026-12-28', $result->format('Y-m-d'));
    }

    public function test_next_available_date_skips_holiday_followed_by_weekend(): void
    {
        // If a holiday falls on Friday, the next available day is Monday
        $friday   = Carbon::parse('2026-05-22'); // Friday
        $holidays = ['2026-05-22' => 'Mock Holiday'];
        $result   = $this->service->nextAvailableDate($friday, $holidays);
        $this->assertSame('Monday', $result->format('l'));
    }

    // ── getActivities ────────────────────────────────────────────────────────

    public function test_get_activities_returns_activity_instances(): void
    {
        $activities = $this->service->getActivities();

        $this->assertNotEmpty($activities);
        $this->assertInstanceOf(Activity::class, $activities[0]);
    }

    public function test_get_activities_first_entry_matches_sample_data(): void
    {
        $activities = $this->service->getActivities();

        $this->assertSame(6421, $activities[0]->activityId);
        $this->assertSame('Getting Started', $activities[0]->name);
        $this->assertSame(3, $activities[0]->durationMinutes);
    }

    // ── buildSchedule: no weekends or holidays ───────────────────────────────

    public function test_schedule_contains_no_weekend_days(): void
    {
        $schedule = $this->service->buildSchedule(Carbon::parse('2026-03-02'));

        foreach ($schedule as $day) {
            $this->assertNotContains($day->getDayOfWeek(), ['Saturday', 'Sunday']);
        }
    }

    public function test_schedule_skips_holiday_dates(): void
    {
        // Build a schedule that would naturally pass through 2026-03-10 (Commonwealth Day)
        $schedule  = $this->service->buildSchedule(Carbon::parse('2026-03-09'));
        $holidays  = $this->service->getHolidays();
        $scheduledDates = array_map(fn($d) => $d->date->format('Y-m-d'), $schedule);

        foreach (array_keys($holidays) as $holiday) {
            $this->assertNotContains($holiday, $scheduledDates, "Holiday {$holiday} should not appear in schedule");
        }
    }

    // ── buildSchedule: daily limit ───────────────────────────────────────────

    public function test_each_day_does_not_exceed_daily_limit_plus_threshold(): void
    {
        $schedule   = $this->service->buildSchedule(Carbon::parse('2026-03-02'));
        $maxAllowed = StudyScheduleService::DAILY_LIMIT_MINUTES + StudyScheduleService::THRESHOLD_MINUTES;

        foreach ($schedule as $day) {
            $this->assertLessThanOrEqual(
                $maxAllowed,
                $day->getTotalMinutes(),
                "Day {$day->getFormattedDate()} exceeded {$maxAllowed} minutes"
            );
        }
    }

    // ── buildSchedule: threshold scenario (fits via threshold) ───────────────
    //
    // Inject 3 small activities: A(118m total after two), C(5m).
    // remaining=2, 2+10=12 >= 5 → C fits today.

    public function test_threshold_fits_activity_within_tolerance(): void
    {
        $activities = [
            new Activity(1, 'A', 60, false),
            new Activity(2, 'B', 58, false),
            new Activity(3, 'C', 5,  false),
        ];

        $schedule = $this->buildFromActivities($activities, Carbon::parse('2026-03-02'));

        $this->assertCount(1, $schedule);
        $this->assertSame(123, $schedule[0]->getTotalMinutes()); // 60+58+5
        $this->assertCount(3, $schedule[0]->getActivities());
    }

    // ── buildSchedule: split scenario ────────────────────────────────────────
    //
    // remaining=2, C=15m, 2+10=12 < 15 → split: 2m today, 13m tomorrow.

    public function test_activity_is_split_when_it_exceeds_threshold(): void
    {
        $activities = [
            new Activity(1, 'A', 60,  false),
            new Activity(2, 'B', 58,  false),
            new Activity(3, 'C', 15,  false),
        ];

        $schedule = $this->buildFromActivities($activities, Carbon::parse('2026-03-02'));

        $this->assertCount(2, $schedule);

        // Day 1: A(60) + B(58) + C_start(2) = 120
        $this->assertSame(120, $schedule[0]->getTotalMinutes());
        $day1Acts = $schedule[0]->getActivities();
        $lastAct  = end($day1Acts);
        $this->assertSame(2,       $lastAct->durationMinutes);
        $this->assertTrue($lastAct->isSplit);
        $this->assertSame('start', $lastAct->splitPart);

        // Day 2: C_continued(13)
        $this->assertSame(13, $schedule[1]->getTotalMinutes());
        $firstAct = $schedule[1]->getActivities()[0];
        $this->assertSame(13,          $firstAct->durationMinutes);
        $this->assertSame('continued', $firstAct->splitPart);
    }

    // ── buildSchedule: sequence ───────────────────────────────────────────────

    public function test_activity_sequence_is_preserved(): void
    {
        $activities = $this->service->getActivities();
        $schedule   = $this->service->buildSchedule(Carbon::parse('2026-03-02'));

        $seenIds = [];
        foreach ($schedule as $day) {
            foreach ($day->getActivities() as $act) {
                if ($act->splitPart !== 'continued') {
                    $seenIds[] = $act->activityId;
                }
            }
        }

        $expectedIds = array_map(fn($a) => $a->activityId, $activities);
        $this->assertSame($expectedIds, $seenIds);
    }

    // ── calculateWeeklyStudyTime ──────────────────────────────────────────────

    public function test_weekly_summary_groups_by_calendar_week(): void
    {
        $schedule = $this->service->buildSchedule(Carbon::parse('2026-03-02'));
        $weekly   = $this->service->calculateWeeklyStudyTime($schedule);

        $this->assertNotEmpty($weekly);

        foreach ($weekly as $week) {
            $this->assertArrayHasKey('week',          $week);
            $this->assertArrayHasKey('totalMinutes',  $week);
            $this->assertArrayHasKey('formattedTime', $week);
            $this->assertArrayHasKey('startDate',     $week);
            $this->assertArrayHasKey('endDate',       $week);
            $this->assertArrayHasKey('days',          $week);
        }
    }

    public function test_weekly_total_does_not_exceed_10_hours_for_five_day_weeks(): void
    {
        $schedule = $this->service->buildSchedule(Carbon::parse('2026-03-02'));
        $weekly   = $this->service->calculateWeeklyStudyTime($schedule);

        $maxWeeklyMinutes = StudyScheduleService::DAILY_LIMIT_MINUTES * 5
                          + StudyScheduleService::THRESHOLD_MINUTES   * 5; // allow threshold per day

        foreach ($weekly as $week) {
            if ($week['days'] === 5) {
                $this->assertLessThanOrEqual(
                    $maxWeeklyMinutes,
                    $week['totalMinutes'],
                    "Week {$week['week']} exceeded the weekly cap"
                );
            }
        }
    }

    // ── helper ───────────────────────────────────────────────────────────────

    /**
     * Builds a schedule from an injected activity list (no JSON loading).
     *
     * @param  Activity[] $activities
     * @return \App\Models\DaySchedule[]
     */
    private function buildFromActivities(array $activities, Carbon $startDate): array
    {
        $mock = $this->getMockBuilder(StudyScheduleService::class)
            ->setConstructorArgs([dirname(__DIR__, 2) . '/storage/app/activities.json'])
            ->onlyMethods(['getActivities'])
            ->getMock();

        $mock->method('getActivities')->willReturn($activities);

        return $mock->buildSchedule($startDate);
    }
}
