<?php

namespace App\Models;

class Activity
{
    public function __construct(
        public readonly int    $activityId,
        public readonly string $name,
        public readonly int    $durationMinutes,
        public readonly bool   $isComplete = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            activityId:      (int)    $data['activityId'],
            name:            (string) $data['name'],
            durationMinutes: (int)    $data['durationMinutes'],
            isComplete:      (bool)  ($data['isComplete'] ?? false),
        );
    }

    public function toArray(): array
    {
        return [
            'activityId'      => $this->activityId,
            'name'            => $this->name,
            'durationMinutes' => $this->durationMinutes,
            'isComplete'      => $this->isComplete,
        ];
    }
}
