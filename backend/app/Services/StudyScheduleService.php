<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\DaySchedule;
use App\Models\ScheduledActivity;
use Carbon\Carbon;
use RuntimeException;

/**
 * Builds a recommended weekly study schedule from a flat activity list.
 *
 * Rules:
 *  - Max 120 min/day, Mon–Fri only.
 *  - remaining + THRESHOLD >= next activity duration → fit the activity in full.
 *  - Otherwise → split: remaining minutes go today, the rest carry to the next day.
 *  - Weekends and holidays are skipped.
 */
class StudyScheduleService
{
    public const DAILY_LIMIT_MINUTES = 120;
    public const THRESHOLD_MINUTES   = 10;

    /**
     * Accepts an optional file path so unit tests can supply the JSON directly
     * without booting the full Laravel application (needed for storage_path()).
     */
    public function __construct(
        private readonly string $activitiesFilePath = '',
    ) {}

    /** @return Activity[] */
    public function getActivities(): array
    {
        $path = $this->activitiesFilePath ?: storage_path('app/activities.json');

        if (!file_exists($path)) {
            throw new RuntimeException("Activities data file not found at: {$path}");
        }

        $json = json_decode(file_get_contents($path), true);

        if (json_last_error() !== JSON_ERROR_NONE || !isset($json['activities'])) {
            throw new RuntimeException('Invalid activities JSON format.');
        }

        return array_map(fn(array $row) => Activity::fromArray($row), $json['activities']);
    }

    /** @return array<string, string>  e.g. ['2026-12-25' => 'Christmas Day'] */
    public function getHolidays(): array
    {
        return [
            '2026-01-01' => "New Year's Day",
            '2026-01-19' => 'Martin Luther King Jr. Day',
            '2026-02-16' => "Presidents' Day",
            '2026-03-10' => 'Commonwealth Day (observed)',
            '2026-03-20' => 'Spring Equinox (study break)',
            '2026-04-03' => 'Good Friday',
            '2026-04-06' => 'Easter Monday',
            '2026-05-25' => 'Memorial Day',
            '2026-07-04' => 'Independence Day',
            '2026-09-07' => 'Labor Day',
            '2026-11-11' => 'Veterans Day',
            '2026-11-26' => 'Thanksgiving Day',
            '2026-12-25' => 'Christmas Day',
        ];
    }

    /** @return DaySchedule[] */
    public function buildSchedule(?Carbon $startDate = null): array
    {
        $startDate   = ($startDate ?? Carbon::today())->copy()->startOfDay();
        $holidays    = $this->getHolidays();
        $activities  = $this->getActivities();
        $schedule    = [];
        $activityIdx = 0;
        $remainder   = 0;
        $currentDate = $this->nextAvailableDate($startDate, $holidays);

        while ($activityIdx < count($activities)) {
            $activity  = $activities[$activityIdx];
            $day       = new DaySchedule($currentDate->copy());
            $remaining = self::DAILY_LIMIT_MINUTES;

            if ($remainder > 0) {
                $day->addActivity(ScheduledActivity::fromActivity(
                    activity:  $activity,
                    duration:  $remainder,
                    isSplit:   true,
                    splitPart: 'continued',
                ));
                $remaining   -= $remainder;
                $remainder    = 0;
                $activityIdx++;
                $activity = $activities[$activityIdx] ?? null;
            }

            while ($activity !== null && $activityIdx < count($activities)) {
                $duration = $activity->durationMinutes;

                if ($duration <= $remaining) {
                    $day->addActivity(ScheduledActivity::fromActivity($activity, $duration));
                    $remaining  -= $duration;
                    $activityIdx++;
                    $activity = $activities[$activityIdx] ?? null;

                } elseif ($remaining + self::THRESHOLD_MINUTES >= $duration) {
                    // Minor overflow within threshold — accept the activity in full
                    $day->addActivity(ScheduledActivity::fromActivity($activity, $duration));
                    $remaining = 0;
                    $activityIdx++;
                    break;

                } else {
                    // Activity must be split across days
                    if ($remaining > 0) {
                        $day->addActivity(ScheduledActivity::fromActivity(
                            activity:  $activity,
                            duration:  $remaining,
                            isSplit:   true,
                            splitPart: 'start',
                        ));
                        $remainder = $duration - $remaining;
                    }
                    $remaining = 0;
                    break;
                }

                if ($remaining === 0) {
                    break;
                }
            }

            if (count($day->getActivities()) > 0) {
                $schedule[] = $day;
            }

            $currentDate = $this->nextAvailableDate(
                $currentDate->copy()->addDay(),
                $holidays
            );
        }

        return $schedule;
    }

    /**
     * Groups the schedule by ISO calendar week and returns a weekly study-time summary.
     *
     * @param  DaySchedule[] $schedule
     * @return array[]
     */
    public function calculateWeeklyStudyTime(array $schedule): array
    {
        $weeks = [];

        foreach ($schedule as $day) {
            $key  = $day->date->format('o-W');
            $week = (int) $day->date->format('W');
            $year = (int) $day->date->format('o');

            if (!isset($weeks[$key])) {
                $weeks[$key] = [
                    'week'         => $week,
                    'year'         => $year,
                    'startDate'    => $day->getFormattedDate(),
                    'endDate'      => $day->getFormattedDate(),
                    'totalMinutes' => 0,
                    'days'         => 0,
                ];
            }

            $weeks[$key]['totalMinutes'] += $day->getTotalMinutes();
            $weeks[$key]['endDate']       = $day->getFormattedDate();
            $weeks[$key]['days']++;
        }

        return array_map(function (array $w) {
            $w['formattedTime'] = DaySchedule::formatMinutes($w['totalMinutes']);
            return $w;
        }, array_values($weeks));
    }

    /**
     * Advances $date until it lands on a weekday that is not a holiday.
     *
     * @param array<string, string> $holidays
     */
    public function nextAvailableDate(Carbon $date, array $holidays = []): Carbon
    {
        while ($date->isWeekend() || isset($holidays[$date->format('Y-m-d')])) {
            $date->addDay();
        }

        return $date;
    }

    public static function formatMinutes(int $totalMinutes): string
    {
        return DaySchedule::formatMinutes($totalMinutes);
    }
}
