<?php

namespace App\Models;

/**
 * An activity placed inside a day slot.
 * $isSplit / $splitPart carry metadata when an activity is divided across two days:
 *   splitPart = 'start'     → first portion (today)
 *   splitPart = 'continued' → remaining portion (next available day)
 */
class ScheduledActivity
{
    public function __construct(
        public readonly int     $activityId,
        public readonly string  $name,
        public readonly int     $durationMinutes,
        public readonly bool    $isComplete,
        public readonly bool    $isSplit   = false,
        public readonly ?string $splitPart = null,
    ) {}

    public static function fromActivity(
        Activity $activity,
        int      $duration,
        bool     $isSplit   = false,
        ?string  $splitPart = null,
    ): self {
        return new self(
            activityId:      $activity->activityId,
            name:            $activity->name,
            durationMinutes: $duration,
            isComplete:      $activity->isComplete,
            isSplit:         $isSplit,
            splitPart:       $splitPart,
        );
    }

    public function getFormattedDuration(): string
    {
        $h = intdiv($this->durationMinutes, 60);
        $m = $this->durationMinutes % 60;

        if ($h > 0 && $m > 0) {
            return "{$h}h {$m}m";
        }

        return $h > 0 ? "{$h}h" : "{$m}m";
    }

    public function toArray(): array
    {
        return [
            'activityId'        => $this->activityId,
            'name'              => $this->name,
            'durationMinutes'   => $this->durationMinutes,
            'formattedDuration' => $this->getFormattedDuration(),
            'isComplete'        => $this->isComplete,
            'isSplit'           => $this->isSplit,
            'splitPart'         => $this->splitPart,
        ];
    }
}
