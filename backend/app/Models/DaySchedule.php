<?php

namespace App\Models;

use Carbon\Carbon;

class DaySchedule
{
    /** @var ScheduledActivity[] */
    private array $activities = [];

    public function __construct(
        public readonly Carbon  $date,
        public readonly bool    $isHoliday   = false,
        public readonly ?string $holidayName = null,
    ) {}

    public function addActivity(ScheduledActivity $activity): void
    {
        $this->activities[] = $activity;
    }

    /** @return ScheduledActivity[] */
    public function getActivities(): array
    {
        return $this->activities;
    }

    public function getTotalMinutes(): int
    {
        return array_sum(
            array_map(fn(ScheduledActivity $a) => $a->durationMinutes, $this->activities)
        );
    }

    public function getFormattedStudyTime(): string
    {
        return self::formatMinutes($this->getTotalMinutes());
    }

    public function getFormattedDate(): string
    {
        return $this->date->format('d-M-Y');
    }

    public function getDayOfWeek(): string
    {
        return $this->date->format('l');
    }

    public function toArray(): array
    {
        return [
            'date'          => $this->getFormattedDate(),
            'dayOfWeek'     => $this->getDayOfWeek(),
            'isHoliday'     => $this->isHoliday,
            'holidayName'   => $this->holidayName,
            'totalMinutes'  => $this->getTotalMinutes(),
            'formattedTime' => $this->getFormattedStudyTime(),
            'activities'    => array_map(fn(ScheduledActivity $a) => $a->toArray(), $this->activities),
        ];
    }

    public static function formatMinutes(int $totalMinutes): string
    {
        $h = intdiv($totalMinutes, 60);
        $m = $totalMinutes % 60;

        if ($h > 0 && $m > 0) {
            return "{$h}h {$m}m";
        }

        return $h > 0 ? "{$h}h" : "{$m}m";
    }
}
